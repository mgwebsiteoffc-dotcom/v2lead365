<?php

namespace App\Http\Controllers;

use App\Models\MessageTemplate;
use App\Models\WhatsappAccount;
use App\Models\WhatsappFlow;
use App\Services\WhatsappApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MessageTemplateController extends Controller
{
    public const FREE_PLAN_FOOTER = 'Sent from Whatify';

    public function __construct(
        protected WhatsappApiService $whatsappApi
    ) {}

    /**
     * Free plan users can't remove Whatify's branding from their template footer.
     */
    protected function mustBrandFooter($user): bool
    {
        return ($user->getActiveSubscription()?->plan?->slug ?? 'free') === 'free';
    }

    public function index(Request $request)
    {
        $user = auth()->user();

        $accounts = $user->whatsappAccounts()->where('status', 'connected')->get();

        $templates = MessageTemplate::where('user_id', $user->id)
            ->whereIn('whatsapp_account_id', $accounts->pluck('id'))
            ->with('whatsappAccount')
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->when($request->category, fn($q, $c) => $q->where('category', $c))
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->account_id, fn($q, $id) => $q->where('whatsapp_account_id', $id))
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('whatsapp.templates.index', compact('templates', 'accounts'));
    }

    public function sync(Request $request)
    {
        $user = auth()->user();

        $accounts = $user->whatsappAccounts()->where('status', 'connected')
            ->when($request->account_id, fn($q, $id) => $q->where('id', $id))
            ->get();

        if ($accounts->isEmpty()) {
            return back()->with('error', 'No connected WhatsApp account to sync.');
        }

        $synced = 0;
        $failed = [];

        foreach ($accounts as $account) {
            try {
                (new \App\Jobs\SyncTemplates($account))->handle($this->whatsappApi);
                $synced++;
            } catch (\Exception $e) {
                Log::channel('whatsapp')->error('Manual template sync failed', [
                    'account_id' => $account->id,
                    'error' => $e->getMessage(),
                ]);
                $failed[] = $account->display_name ?? $account->phone_number;
            }
        }

        if ($failed) {
            return back()->with('error', "Synced {$synced} account(s). Failed: " . implode(', ', $failed));
        }

        return back()->with('success', "Templates synced for {$synced} account(s).");
    }

    public function create(Request $request)
    {
        $user = auth()->user();

        $accounts = $user->whatsappAccounts()
            ->where('status', 'connected')->get();

        if ($accounts->isEmpty()) {
            return redirect()->route('whatsapp.accounts.index')
                ->with('error', 'Please connect a WhatsApp account first.');
        }

        $flowsForJs = WhatsappFlow::where('user_id', $user->id)
            ->where('status', 'published')
            ->orderBy('name')
            ->get(['id', 'whatsapp_account_id', 'name'])
            ->map(fn($f) => [
                'id' => $f->id,
                'whatsapp_account_id' => $f->whatsapp_account_id,
                'name' => $f->name,
            ]);

        $duplicateFrom = null;
        if ($request->filled('duplicate')) {
            $duplicateFrom = MessageTemplate::where('id', $request->input('duplicate'))
                ->where('user_id', $user->id)
                ->first();
        }

        $forceWhatifyFooter = $this->mustBrandFooter($user);

        return view('whatsapp.templates.create', compact('accounts', 'flowsForJs', 'duplicateFrom', 'forceWhatifyFooter'));
    }

    public function store(Request $request)
    {
        if ($request->input('template_type', 'regular') === 'carousel') {
            return $this->storeCarousel($request);
        }

        $isMediaHeader = in_array($request->input('header_type'), ['image', 'video', 'document']);

        $validated = $request->validate([
            'whatsapp_account_id' => 'required|exists:whatsapp_accounts,id',
            'name' => ['required', 'string', 'max:512', 'regex:/^[a-z0-9_]+$/'],
            'category' => 'required|in:marketing,utility,authentication',
            'language' => 'required|string|max:10',
            'header_type' => 'nullable|in:none,text,image,video,document',
            'header_text' => 'nullable|string|max:60',
            'header_handle' => $isMediaHeader ? 'required|string' : 'nullable|string',
            'header_media_url' => 'nullable|url',
            'body' => 'required|string|max:1024',
            'footer' => 'nullable|string|max:60',
            'buttons' => 'nullable|array|max:3',
            'buttons.*.type' => 'required_with:buttons|in:QUICK_REPLY,URL,PHONE_NUMBER,FLOW',
            'buttons.*.text' => 'required_with:buttons|string|max:25',
            'buttons.*.url' => 'nullable|url',
            'buttons.*.phone_number' => 'nullable|string',
            'buttons.*.flow_id' => 'nullable|integer|exists:whatsapp_flows,id',
            'sample_body_vars' => 'nullable|array',
            'sample_header_vars' => 'nullable|array',
        ]);

        // Free plan templates always carry Whatify's branding in the footer —
        // ignore whatever the client sent so it can't be stripped client-side.
        if ($this->mustBrandFooter(auth()->user())) {
            $validated['footer'] = self::FREE_PLAN_FOOTER;
        }

        // Enforce numeric-only variables — Meta rejects named params like {{name}}
        if (preg_match('/\{\{[^0-9}][^}]*\}\}/', $validated['body'])) {
            return back()
                ->withErrors(['body' => 'Variables must use numeric format only: {{1}}, {{2}}, etc. Named variables like {{name}} are not supported by Meta.'])
                ->withInput();
        }

        // Normalise body text: strip \r, trim trailing whitespace per line
        $validated['body'] = implode(
            "\n",
            array_map('rtrim', explode("\n", str_replace("\r\n", "\n", str_replace("\r", "\n", trim($validated['body'])))))
        );

        // Meta rejects 3+ consecutive newlines — collapse runs of blank lines down to one
        $validated['body'] = preg_replace('/\n{3,}/', "\n\n", $validated['body']);

        // Meta rejects bodies with more than 10 emojis
        preg_match_all('/[\x{1F1E6}-\x{1F1FF}\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $validated['body'], $emojiMatches);
        if (count($emojiMatches[0]) > 10) {
            return back()
                ->withErrors(['body' => 'The body has ' . count($emojiMatches[0]) . ' emojis — Meta allows a maximum of 10 per template.'])
                ->withInput();
        }

        // Meta rule: variables cannot be at the very start or end of the body
        if (preg_match('/^\{\{\d+\}\}/', $validated['body'])) {
            return back()
                ->withErrors(['body' => 'A variable like {{1}} cannot be the very first thing in the body. Add some text before it (e.g. "Hi {{1}}, ..." instead of "{{1}}, ...").'])
                ->withInput();
        }
        if (preg_match('/\{\{\d+\}\}$/', $validated['body'])) {
            return back()
                ->withErrors(['body' => 'A variable like {{2}} cannot be at the very end of the body. Add some text after the last variable (e.g. "... Order id is: {{2}}." with a period, or any trailing word).'])
                ->withInput();
        }

        // Validate that sample values are provided for every variable used in the body
        preg_match_all('/\{\{(\d+)\}\}/', $validated['body'], $varMatches);
        $usedVarNums = array_unique(array_map('intval', $varMatches[1]));
        if (!empty($usedVarNums)) {
            $maxVar      = max($usedVarNums);
            $sampleVars  = array_values($validated['sample_body_vars'] ?? []);

            if (count($sampleVars) < $maxVar) {
                return back()
                    ->withErrors(['sample_body_vars' => "Please provide a sample value for each variable. Your body uses {{1}}–{{{$maxVar}}}, so {$maxVar} sample value(s) are required."])
                    ->withInput();
            }

            foreach ($sampleVars as $idx => $val) {
                if (!isset($val) || trim((string) $val) === '') {
                    $num = $idx + 1;
                    return back()
                        ->withErrors(['sample_body_vars' => "Sample value for variable {{{$num}}} cannot be empty."])
                        ->withInput();
                }
            }

            // Re-index to guarantee a sequential JSON array (not an object)
            $validated['sample_body_vars'] = array_values(array_slice($sampleVars, 0, $maxVar));
        } else {
            // No variables in body — strip any stray sample values so we don't confuse Meta
            $validated['sample_body_vars'] = [];
        }

        $account = WhatsappAccount::findOrFail($validated['whatsapp_account_id']);

        // Verify account belongs to user
        if ($account->user_id !== auth()->id()) {
            abort(403);
        }

        // Resolve and validate the Flow button, if any (Meta allows at most one per template)
        $flowButtons = array_filter($validated['buttons'] ?? [], fn($btn) => $btn['type'] === 'FLOW');
        if (count($flowButtons) > 1) {
            return back()
                ->withErrors(['buttons' => 'Only one Flow button is allowed per template.'])
                ->withInput();
        }

        $flow = null;
        if ($flowButtons) {
            $flowButton = reset($flowButtons);
            if (empty($flowButton['flow_id'])) {
                return back()
                    ->withErrors(['buttons' => 'Please select a Flow for the Flow button.'])
                    ->withInput();
            }

            $flow = WhatsappFlow::where('id', $flowButton['flow_id'])
                ->where('user_id', auth()->id())
                ->where('whatsapp_account_id', $account->id)
                ->where('status', 'published')
                ->first();

            if (!$flow || empty($flow->flow_id_meta)) {
                return back()
                    ->withErrors(['buttons' => 'The selected Flow is not an approved, published Flow for this WhatsApp account.'])
                    ->withInput();
            }
        }

        // Build Meta template payload
        $components = [];

        // Header component
        if ($validated['header_type'] && $validated['header_type'] !== 'none') {
            $header = ['type' => 'HEADER'];

            if ($validated['header_type'] === 'text') {
                $header['format'] = 'TEXT';
                $header['text'] = $validated['header_text'];

                if (!empty($validated['sample_header_vars'])) {
                    $header['example'] = [
                        'header_text' => $validated['sample_header_vars'],
                    ];
                }
            } else {
                $header['format'] = strtoupper($validated['header_type']);
                // Use the handle from Meta's Resumable Upload API (not a URL)
                if (!empty($validated['header_handle'])) {
                    $header['example'] = [
                        'header_handle' => [$validated['header_handle']],
                    ];
                }
            }

            $components[] = $header;
        }

        // Body component
        $bodyComponent = [
            'type' => 'BODY',
            'text' => $validated['body'],
        ];

        if (!empty($validated['sample_body_vars'])) {
            $bodyComponent['example'] = [
                'body_text' => [array_values($validated['sample_body_vars'])],
            ];
        }

        $components[] = $bodyComponent;

        // Footer component
        if (!empty($validated['footer'])) {
            $components[] = [
                'type' => 'FOOTER',
                'text' => $validated['footer'],
            ];
        }

        // Buttons component
        if (!empty($validated['buttons'])) {
            $buttonsList = [];
            foreach ($validated['buttons'] as $btn) {
                $buttonData = [
                    'type' => $btn['type'],
                    'text' => $btn['text'],
                ];

                if ($btn['type'] === 'URL' && !empty($btn['url'])) {
                    $buttonData['url'] = $btn['url'];
                }
                if ($btn['type'] === 'PHONE_NUMBER' && !empty($btn['phone_number'])) {
                    $buttonData['phone_number'] = $btn['phone_number'];
                }
                if ($btn['type'] === 'FLOW' && $flow) {
                    $buttonData['flow_id'] = $flow->flow_id_meta;
                    $buttonData['flow_action'] = 'navigate';
                    $buttonData['navigate_screen'] = $flow->screens[0]['id'] ?? 'FIRST_ENTRY_SCREEN';
                }

                $buttonsList[] = $buttonData;
            }

            $components[] = [
                'type' => 'BUTTONS',
                'buttons' => $buttonsList,
            ];
        }

        // Submit to Meta
        $metaPayload = [
            'name' => $validated['name'],
            'category' => strtoupper($validated['category']),
            'language' => $validated['language'],
            'components' => $components,
        ];

        $result = $this->whatsappApi->createTemplate($account, $metaPayload);
        $errorMessage = $this->formatMetaError($result);

        // Save to database
        $template = MessageTemplate::create([
            'user_id' => auth()->id(),
            'whatsapp_account_id' => $account->id,
            'name' => $validated['name'],
            'template_id_meta' => $result['data']['id'] ?? null,
            'category' => $validated['category'],
            'language' => $validated['language'],
            'status' => $result['success'] ? 'pending' : 'rejected',
            'header' => $validated['header_type'] !== 'none' ? [
                'type' => $validated['header_type'],
                'text' => $validated['header_text'] ?? null,
                'media_url' => $validated['header_media_url'] ?? null,
            ] : null,
            'body' => $validated['body'],
            'footer' => $validated['footer'] ?? null,
            'buttons' => $validated['buttons'] ?? null,
            'variables' => $validated['sample_body_vars'] ?? null,
            'rejection_reason' => !$result['success'] ? $errorMessage : null,
        ]);

        if ($result['success']) {
            return redirect()->route('whatsapp.templates.index')
                ->with('success', "Template '{$validated['name']}' submitted for approval.");
        }

        // Stay on the form (instead of redirecting to the index) so the user can
        // fix the rejected fields and resubmit without retyping everything.
        return back()
            ->withInput()
            ->with('error', 'Template submission failed: ' . $errorMessage);
    }

    protected function storeCarousel(Request $request)
    {
        $validated = $request->validate([
            'whatsapp_account_id' => 'required|exists:whatsapp_accounts,id',
            'name' => ['required', 'string', 'max:512', 'regex:/^[a-z0-9_]+$/'],
            'category' => 'required|in:marketing,utility,authentication',
            'language' => 'required|string|max:10',
            'body' => 'required|string|max:1024',
            'sample_body_vars' => 'nullable|array',
            'cards' => 'required|array|min:2|max:10',
            'cards.*.header_format' => 'required|in:IMAGE,VIDEO',
            'cards.*.header_handle' => 'required|string',
            'cards.*.header_media_url' => 'nullable|url',
            'cards.*.body' => 'required|string|max:1024',
            'cards.*.sample_body_vars' => 'nullable|array',
            'cards.*.buttons' => 'nullable|array|max:2',
            'cards.*.buttons.*.type' => 'required_with:cards.*.buttons|in:QUICK_REPLY,URL,PHONE_NUMBER',
            'cards.*.buttons.*.text' => 'required_with:cards.*.buttons|string|max:25',
            'cards.*.buttons.*.url' => 'nullable|url',
            'cards.*.buttons.*.phone_number' => 'nullable|string',
        ], [
            'cards.min' => 'A carousel needs at least 2 cards.',
            'cards.max' => 'A carousel can have at most 10 cards.',
        ]);

        $account = WhatsappAccount::findOrFail($validated['whatsapp_account_id']);

        if ($account->user_id !== auth()->id()) {
            abort(403);
        }

        // Top-level body: same numeric-variable / emoji / sample-value rules as regular templates.
        $bodyResult = $this->validateBodyText($validated['body'], $validated['sample_body_vars'] ?? []);
        if ($bodyResult['error']) {
            return back()->withErrors(['body' => $bodyResult['error']])->withInput();
        }
        $validated['body'] = $bodyResult['body'];
        $validated['sample_body_vars'] = $bodyResult['sample_vars'];

        // Each card body goes through the same rules, plus Meta's carousel-only
        // rule that a card body must be a single line — unlike the top-level
        // body, it allows zero line breaks (Meta rejects with "exceeds the max
        // limit 0" otherwise), so newlines are collapsed to spaces here.
        foreach ($validated['cards'] as $i => &$card) {
            $cardResult = $this->validateBodyText($card['body'], $card['sample_body_vars'] ?? []);
            if ($cardResult['error']) {
                return back()
                    ->withErrors(['cards' => 'Card ' . ($i + 1) . ': ' . $cardResult['error']])
                    ->withInput();
            }
            $card['body'] = trim(preg_replace('/\s*\n+\s*/', ' ', $cardResult['body']));
            $card['sample_body_vars'] = $cardResult['sample_vars'];
        }
        unset($card);

        // Meta requires every card to share the same button layout (count, types, order).
        $firstButtonTypes = array_map(fn($b) => $b['type'], $validated['cards'][0]['buttons'] ?? []);
        foreach ($validated['cards'] as $i => $card) {
            $types = array_map(fn($b) => $b['type'], $card['buttons'] ?? []);
            if ($types !== $firstButtonTypes) {
                return back()
                    ->withErrors(['cards' => 'Card ' . ($i + 1) . ' has a different button layout than card 1. All cards must use the same button types, count, and order.'])
                    ->withInput();
            }
        }

        // Build Meta's create-template payload
        $components = [[
            'type' => 'BODY',
            'text' => $validated['body'],
        ]];
        if (!empty($validated['sample_body_vars'])) {
            $components[0]['example'] = ['body_text' => [array_values($validated['sample_body_vars'])]];
        }

        $cardsForMeta = [];
        $cardsToStore = [];

        foreach ($validated['cards'] as $card) {
            $cardComponents = [[
                'type' => 'HEADER',
                'format' => $card['header_format'],
                'example' => ['header_handle' => [$card['header_handle']]],
            ]];

            $cardBody = ['type' => 'BODY', 'text' => $card['body']];
            if (!empty($card['sample_body_vars'])) {
                $cardBody['example'] = ['body_text' => [array_values($card['sample_body_vars'])]];
            }
            $cardComponents[] = $cardBody;

            if (!empty($card['buttons'])) {
                $buttonsList = [];
                foreach ($card['buttons'] as $btn) {
                    $buttonData = ['type' => $btn['type'], 'text' => $btn['text']];
                    if ($btn['type'] === 'URL' && !empty($btn['url'])) {
                        $buttonData['url'] = $btn['url'];
                    }
                    if ($btn['type'] === 'PHONE_NUMBER' && !empty($btn['phone_number'])) {
                        $buttonData['phone_number'] = $btn['phone_number'];
                    }
                    $buttonsList[] = $buttonData;
                }
                $cardComponents[] = ['type' => 'BUTTONS', 'buttons' => $buttonsList];
            }

            $cardsForMeta[] = ['components' => $cardComponents];

            $cardsToStore[] = [
                'header' => [
                    'format' => $card['header_format'],
                    'handle' => $card['header_handle'],
                    'media_url' => $card['header_media_url'] ?? null,
                ],
                'body' => $card['body'],
                'body_sample_vars' => $card['sample_body_vars'] ?? [],
                'buttons' => $card['buttons'] ?? [],
            ];
        }

        $components[] = [
            'type' => 'CAROUSEL',
            'cards' => $cardsForMeta,
        ];

        $metaPayload = [
            'name' => $validated['name'],
            'category' => strtoupper($validated['category']),
            'language' => $validated['language'],
            'components' => $components,
        ];

        $result = $this->whatsappApi->createTemplate($account, $metaPayload);
        $errorMessage = $this->formatMetaError($result);

        MessageTemplate::create([
            'user_id' => auth()->id(),
            'whatsapp_account_id' => $account->id,
            'name' => $validated['name'],
            'template_id_meta' => $result['data']['id'] ?? null,
            'category' => $validated['category'],
            'language' => $validated['language'],
            'status' => $result['success'] ? 'pending' : 'rejected',
            'template_type' => 'carousel',
            'header' => null,
            'body' => $validated['body'],
            'footer' => null,
            'buttons' => null,
            'variables' => $validated['sample_body_vars'] ?: null,
            'cards' => $cardsToStore,
            'rejection_reason' => !$result['success'] ? $errorMessage : null,
        ]);

        if ($result['success']) {
            return redirect()->route('whatsapp.templates.index')
                ->with('success', "Carousel template '{$validated['name']}' submitted for approval.");
        }

        return back()
            ->withInput()
            ->with('error', 'Template submission failed: ' . $errorMessage);
    }

    /**
     * Same body-text rules the regular template form applies (numeric-only variables,
     * newline/emoji limits, variable can't open/close the text, sample value required
     * per variable) — shared between the top-level carousel body and each card's body.
     */
    protected function validateBodyText(string $body, array $sampleVars): array
    {
        if (preg_match('/\{\{[^0-9}][^}]*\}\}/', $body)) {
            return ['error' => 'Variables must use numeric format only: {{1}}, {{2}}, etc. Named variables like {{name}} are not supported by Meta.'];
        }

        $body = implode(
            "\n",
            array_map('rtrim', explode("\n", str_replace("\r\n", "\n", str_replace("\r", "\n", trim($body)))))
        );
        $body = preg_replace('/\n{3,}/', "\n\n", $body);

        preg_match_all('/[\x{1F1E6}-\x{1F1FF}\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $body, $emojiMatches);
        if (count($emojiMatches[0]) > 10) {
            return ['error' => 'The text has ' . count($emojiMatches[0]) . ' emojis — Meta allows a maximum of 10 per template.'];
        }

        if (preg_match('/^\{\{\d+\}\}/', $body)) {
            return ['error' => 'A variable like {{1}} cannot be the very first thing in the text. Add some text before it (e.g. "Hi {{1}}, ..." instead of "{{1}}, ...").'];
        }
        if (preg_match('/\{\{\d+\}\}$/', $body)) {
            return ['error' => 'A variable like {{2}} cannot be at the very end of the text. Add some text after the last variable (e.g. "... Order id is: {{2}}." with a period, or any trailing word).'];
        }

        preg_match_all('/\{\{(\d+)\}\}/', $body, $varMatches);
        $usedVarNums = array_unique(array_map('intval', $varMatches[1]));

        if (!empty($usedVarNums)) {
            $maxVar = max($usedVarNums);
            $sampleVars = array_values($sampleVars);

            if (count($sampleVars) < $maxVar) {
                return ['error' => "Please provide a sample value for each variable. This text uses {{1}}–{{{$maxVar}}}, so {$maxVar} sample value(s) are required."];
            }

            foreach ($sampleVars as $idx => $val) {
                if (!isset($val) || trim((string) $val) === '') {
                    $num = $idx + 1;
                    return ['error' => "Sample value for variable {{{$num}}} cannot be empty."];
                }
            }

            $sampleVars = array_values(array_slice($sampleVars, 0, $maxVar));
        } else {
            $sampleVars = [];
        }

        return ['error' => null, 'body' => $body, 'sample_vars' => $sampleVars];
    }

    /**
     * Meta's top-level error.message is often a generic phrase like "Invalid parameter";
     * the actionable reason lives in error_data.details / error_user_msg.
     */
    protected function formatMetaError(array $result): string
    {
        $error = $result['data']['error'] ?? null;

        if (!$error) {
            return 'Unknown error';
        }

        $parts = array_filter([
            $error['message'] ?? null,
            $error['error_data']['details'] ?? null,
            $error['error_user_msg'] ?? null,
        ]);

        return $parts ? implode(' — ', array_unique($parts)) : 'Unknown error';
    }

    public function uploadMedia(Request $request)
    {
        // PHP fatal errors (memory exhaustion, execution timeout) bypass try/catch
        // entirely and kill the process with no HTTP response, which the browser
        // reports as a generic "Failed to fetch". Register a shutdown handler so
        // that scenario still leaves a trace in the logs.
        register_shutdown_function(function () {
            $error = error_get_last();
            if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                Log::channel('whatsapp')->error('uploadMedia: fatal error killed the request', [
                    'error'        => $error,
                    'memory_used'  => memory_get_usage(true),
                    'memory_peak'  => memory_get_peak_usage(true),
                    'memory_limit' => ini_get('memory_limit'),
                ]);
            }
        });

        Log::channel('whatsapp')->info('uploadMedia: request received', [
            'content_length'  => $request->server('CONTENT_LENGTH'),
            'account_id'      => $request->input('whatsapp_account_id'),
            'memory_limit'    => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'post_max_size'   => ini_get('post_max_size'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
        ]);

        $request->validate([
            'media' => [
                'required',
                'file',
                'max:102400',
                'mimes:jpeg,jpg,png,gif,webp,mp4,pdf,doc,docx,ppt,pptx,xls,xlsx',
            ],
            'whatsapp_account_id' => 'required|exists:whatsapp_accounts,id',
        ]);

        $account = WhatsappAccount::findOrFail($request->input('whatsapp_account_id'));

        if ($account->user_id !== auth()->id()) {
            abort(403);
        }

        $file     = $request->file('media');
        $path     = $file->store('template-media', 'public');
        $url      = Storage::disk('public')->url($path);
        $filePath = Storage::disk('public')->path($path);

        Log::channel('whatsapp')->info('uploadMedia: file stored locally, starting Meta upload', [
            'file_size'   => $file->getSize(),
            'mime_type'   => $file->getMimeType(),
            'memory_used' => memory_get_usage(true),
        ]);

        // Upload to Meta Resumable Upload API to get the header_handle
        $uploadResult = $this->whatsappApi->resumableUploadForTemplate(
            $account,
            $filePath,
            $file->getMimeType(),
            $file->getClientOriginalName()
        );

        Log::channel('whatsapp')->info('uploadMedia: Meta upload finished', [
            'success'     => $uploadResult['success'],
            'memory_used' => memory_get_usage(true),
            'memory_peak' => memory_get_peak_usage(true),
        ]);

        if (!$uploadResult['success']) {
            return response()->json([
                'message' => 'File saved but Meta upload failed: ' . ($uploadResult['error'] ?? 'Unknown error'),
            ], 422);
        }

        return response()->json([
            'url'    => $url,
            'handle' => $uploadResult['handle'],
        ]);
    }

    public function show(MessageTemplate $template)
    {
        abort_if($template->user_id !== auth()->id(), 403);

        return view('whatsapp.templates.show', compact('template'));
    }

    public function destroy(MessageTemplate $template)
    {
        abort_if($template->user_id !== auth()->id(), 403);

        $account = $template->whatsappAccount;

        // Delete from Meta
        if ($account && $template->name) {
            $this->whatsappApi->deleteTemplate($account, $template->name);
        }

        $template->delete();

        return redirect()->route('whatsapp.templates.index')
            ->with('success', 'Template deleted.');
    }
}