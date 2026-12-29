<?php

namespace App\Http\Controllers;

use App\Models\WhatsappAccount;
use App\Models\WhatsappFlow;
use App\Models\WhatsappFlowTemplate;
use App\Models\WhatsappFlowResponse;
use App\Services\WhatsappApiService;
use App\Services\WhatsappFlowCompiler;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WhatsappFlowController extends Controller
{
   public function __construct(
    protected WhatsappApiService $whatsappApi,
    protected WhatsappFlowCompiler $compiler,
    protected \App\Services\WhatsappFlowSyncService $flowSyncService
) {}
    public function index(Request $request)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();

        $accounts = WhatsappAccount::where('user_id', $owner->id)
            ->where('status', 'connected')
            ->get();

        $flows = WhatsappFlow::where('user_id', $owner->id)
            ->whereIn('whatsapp_account_id', $accounts->pluck('id'))
            ->with('whatsappAccount:id,display_name,phone_number')
            ->withCount('responses')
            ->when($request->account_id, fn($q, $id) => $q->where('whatsapp_account_id', $id))
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        $templates = WhatsappFlowTemplate::query()->orderBy('name')->get();

        // Prototype V3 "Flow Completion (30 days)" — Meta does not report flow
        // starts, so we show completed responses per flow for the last 30 days.
        $flowIds = $flows->getCollection()->pluck('id');
        $responses30 = WhatsappFlowResponse::query()
            ->whereIn('whatsapp_flow_id', $flowIds)
            ->where('created_at', '>=', now()->subDays(30))
            ->count();
        $responsesByFlow = WhatsappFlowResponse::query()
            ->whereIn('whatsapp_flow_id', $flowIds)
            ->selectRaw('whatsapp_flow_id, count(*) as total')
            ->groupBy('whatsapp_flow_id')
            ->pluck('total', 'whatsapp_flow_id');

        return view('whatsapp.flows.index', compact('flows', 'accounts', 'templates', 'responses30', 'responsesByFlow'));
    }

    /**
     * Flow Builder plan flag. Plans are admin-managed; when the flag is not
     * configured on the plan (null) access is allowed — only an explicit
     * `false` on the plan blocks the builder.
     */
    protected function checkPlanAccess($owner): void
    {
        $hasAccess = $owner->getActiveSubscription()?->plan?->flow_builder ?? true;

        if (!$hasAccess) {
            abort(403, 'WhatsApp Flow Builder is not available on your plan. Please upgrade.');
        }
    }

    public function create()
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        $this->checkPlanAccess($owner);

        $accounts = WhatsappAccount::where('user_id', $owner->id)
            ->where('status', 'connected')
            ->get();

        $industry = $owner->business?->industry ?? 'other';

        $templates = WhatsappFlowTemplate::query()
            ->where(function ($q) use ($industry) {
                $q->where('industry', $industry)
                    ->orWhereNull('industry');
            })
            ->orderBy('name')
            ->get();

        return view('whatsapp.flows.create', compact('accounts', 'templates'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'whatsapp_account_id' => 'required|exists:whatsapp_accounts,id',
            'name' => 'required|string|max:255',
            'categories' => 'nullable|array',
            'builder_data' => 'required|string',
        ]);

        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        $this->checkPlanAccess($owner);

        $account = WhatsappAccount::where('id', $validated['whatsapp_account_id'])
            ->where('user_id', $owner->id)
            ->firstOrFail();

        $builderData = json_decode($validated['builder_data'], true);

        if (!$builderData || !is_array($builderData)) {
            return back()->with('error', 'Invalid builder data.')->withInput();
        }

        $compiledScreens = $this->resolveCompiledScreens($builderData);

        $validationErrors = $this->compiler->validateForSubmission($compiledScreens);
        if (!empty($validationErrors)) {
            return back()->with('error', 'Flow JSON validation failed: ' . implode(' ', $validationErrors))->withInput();
        }

        $payload = [
            'name' => Str::slug($validated['name'], '_'),
            'categories' => $validated['categories'] ?? ['OTHER'],
            'flow_json' => [
               'version' => $this->flowJsonVersion(),
                'screens' => $compiledScreens,
            ],
        ];

        $result = $this->whatsappApi->createFlow($account, $payload);

        if (!$result['success']) {
            return back()->with('error', 'Failed to create flow: ' . $this->formatGraphError($result))->withInput();
        }

        $flow = WhatsappFlow::create([
            'user_id' => $owner->id,
            'whatsapp_account_id' => $account->id,
            'name' => $validated['name'],
            'flow_id_meta' => $result['data']['id'] ?? null,
            'flow_token' => 'flow_' . Str::random(24),
            'screens' => $compiledScreens,
            'builder_data' => $builderData,
            'status' => 'draft',
        ]);

        return redirect()->route('whatsapp.flows.show', $flow)
            ->with('success', 'WhatsApp Flow created successfully.');
    }

public function edit(WhatsappFlow $flow)
{
    $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
    abort_if($flow->user_id !== $owner->id, 403);

    $accounts = WhatsappAccount::where('user_id', $owner->id)
        ->where('status', 'connected')
        ->get();

    if (!$flow->builder_data || !isset($flow->builder_data['screens'])) {
        $mapped = app(\App\Services\WhatsappFlowBuilderMapper::class)->mapScreensToBuilder($flow->screens ?? []);
        $flow->update([
            'builder_data' => $mapped['builder_data'],
            'is_editable_in_builder' => $mapped['editable'],
            'builder_warning' => $mapped['warning'],
        ]);
        $flow->refresh();
    }

    if (!$flow->is_editable_in_builder) {
        return redirect()->route('whatsapp.flows.show', $flow)
            ->with('error', 'This Meta-created flow contains unsupported components for the visual builder. Duplicate it into a new editable flow first.');
    }

    $builderData = $flow->builder_data;

    return view('whatsapp.flows.edit', compact('flow', 'accounts', 'builderData'));
}

    public function update(Request $request, WhatsappFlow $flow)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($flow->user_id !== $owner->id, 403);

        $validated = $request->validate([
            'whatsapp_account_id' => 'required|exists:whatsapp_accounts,id',
            'name' => 'required|string|max:255',
            'categories' => 'nullable|array',
            'builder_data' => 'required|string',
        ]);

        $account = WhatsappAccount::where('id', $validated['whatsapp_account_id'])
            ->where('user_id', $owner->id)
            ->firstOrFail();

        $builderData = json_decode($validated['builder_data'], true);

        if (!$builderData || !is_array($builderData)) {
            return back()->with('error', 'Invalid builder data.')->withInput();
        }

        $compiledScreens = $this->resolveCompiledScreens($builderData);

        $validationErrors = $this->compiler->validateForSubmission($compiledScreens);
        if (!empty($validationErrors)) {
            return back()->with('error', 'Flow JSON validation failed: ' . implode(' ', $validationErrors))->withInput();
        }

        $payload = [
            'name' => Str::slug($validated['name'], '_'),
            'categories' => $validated['categories'] ?? ['OTHER'],
            'flow_json' => [
              'version' => $this->flowJsonVersion(),
                'screens' => $compiledScreens,
            ],
        ];

        $result = $this->whatsappApi->updateFlow($account, $flow->flow_id_meta, $payload);

        if (!$result['success']) {
            $message = $this->formatGraphError($result);

            if (!empty($result['validation_errors'])) {
                $message .= ' — Flow JSON issues: ' . $this->formatValidationErrors($result['validation_errors']);
            }

            return back()->with('error', 'Failed to update flow: ' . $message)->withInput();
        }

        $flow->update([
            'whatsapp_account_id' => $account->id,
            'name' => $validated['name'],
            'screens' => $compiledScreens,
            'builder_data' => $builderData,
        ]);

        return redirect()->route('whatsapp.flows.show', $flow)
            ->with('success', 'WhatsApp Flow updated successfully.');
    }

    public function show(WhatsappFlow $flow)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($flow->user_id !== $owner->id, 403);

        $flow->load('responses.contact:id,name,phone');

        return view('whatsapp.flows.show', compact('flow'));
    }

    public function useTemplate(Request $request)
    {
        $validated = $request->validate([
            'template_id' => 'required|exists:whatsapp_flow_templates,id',
            'whatsapp_account_id' => 'required|exists:whatsapp_accounts,id',
            'name' => 'nullable|string|max:255',
        ]);

        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();

        $account = WhatsappAccount::where('id', $validated['whatsapp_account_id'])
            ->where('user_id', $owner->id)
            ->firstOrFail();

        $template = WhatsappFlowTemplate::findOrFail($validated['template_id']);

        $builderData = $this->screensToBuilderData($template->screens);

        $validationErrors = $this->compiler->validateForSubmission($template->screens);
        if (!empty($validationErrors)) {
            return back()->with('error', 'Template Flow JSON validation failed: ' . implode(' ', $validationErrors));
        }

        $payload = [
            'name' => Str::slug($validated['name'] ?: $template->name, '_'),
            'categories' => ['OTHER'],
            'flow_json' => [
                 'version' => $this->flowJsonVersion(),
                'screens' => $template->screens,
            ],
        ];

        $result = $this->whatsappApi->createFlow($account, $payload);

        if (!$result['success']) {
            return back()->with('error', 'Failed to create flow from template: ' . $this->formatGraphError($result));
        }

        $flow = WhatsappFlow::create([
            'user_id' => $owner->id,
            'whatsapp_account_id' => $account->id,
            'name' => $validated['name'] ?: $template->name,
            'flow_id_meta' => $result['data']['id'] ?? null,
            'flow_token' => 'flow_' . Str::random(24),
            'screens' => $template->screens,
            'builder_data' => $builderData,
            'status' => 'draft',
        ]);

        return redirect()->route('whatsapp.flows.show', $flow)
            ->with('success', 'Flow created from template successfully.');
    }

public function publish(WhatsappFlow $flow)
{
    $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
    abort_if($flow->user_id !== $owner->id, 403);
    $this->checkPlanAccess($owner);

    $account = $flow->whatsappAccount;
    $result = $this->whatsappApi->publishFlow($account, $flow->flow_id_meta);

    if ($result['success']) {
        $flow->update(['status' => 'published']);
        return back()->with('success', 'Flow published successfully.');
    }

    $message = $result['error'] ?? 'Unknown error';

    if (!empty($result['error_user_title']) || !empty($result['error_user_msg'])) {
        $message .= ' | ' . trim(($result['error_user_title'] ?? '') . ' ' . ($result['error_user_msg'] ?? ''));
    }

    if (!empty($result['error_code'])) {
        $message .= " (Code: {$result['error_code']}";
        if (!empty($result['error_subcode'])) {
            $message .= ", Subcode: {$result['error_subcode']}";
        }
        $message .= ")";
    }

    $validation = $this->whatsappApi->getFlowValidationErrors($account, $flow->flow_id_meta);
    if ($validation['success'] && !empty($validation['validation_errors'])) {
        $message .= ' — Flow JSON issues: ' . $this->formatValidationErrors($validation['validation_errors']);
    }

    return back()->with('error', 'Failed to publish flow: ' . $message);
}

    public function deprecate(WhatsappFlow $flow)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($flow->user_id !== $owner->id, 403);

        $account = $flow->whatsappAccount;
        $result = $this->whatsappApi->deprecateFlow($account, $flow->flow_id_meta);

        if ($result['success']) {
            $flow->update(['status' => 'deprecated']);
            return back()->with('success', 'Flow deprecated successfully.');
        }

        return back()->with('error', 'Failed to deprecate flow: ' . ($result['error'] ?? 'Unknown error'));
    }

    public function sendTest(Request $request, WhatsappFlow $flow)
    {
        $validated = $request->validate([
            'phone' => 'required|string|min:10',
            'cta' => 'required|string|max:30',
        ]);

        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($flow->user_id !== $owner->id, 403);

        $account = $flow->whatsappAccount;

        $result = $this->whatsappApi->sendFlowMessage(
            $account,
            $validated['phone'],
            $flow->flow_id_meta,
            $flow->flow_token,
            $validated['cta']
        );

        if ($result['success']) {
            return back()->with('success', 'Test flow message sent.');
        }

        return back()->with('error', 'Failed to send flow: ' . ($result['error_message'] ?? $result['error'] ?? 'Unknown error'));
    }

    /**
     * Accepts the correct flat data-source array, or the legacy
     * {type, items} wrapped shape that older compiled flows stored.
     */
    protected function mapDataSourceOptions(array $dataSource): array
    {
        $items = array_is_list($dataSource) ? $dataSource : ($dataSource['items'] ?? []);

        return collect($items)->map(fn($item) => [
            'uid' => 'uid_' . Str::random(8),
            'id' => $item['id'] ?? '',
            'title' => $item['title'] ?? '',
        ])->toArray();
    }

    protected function screensToBuilderData(array $screens): array
    {
        return [
            'screens' => collect($screens)->map(function ($screen) {
                $form = $screen['layout']['children'][0] ?? [];
                $fields = collect($form['children'] ?? [])->map(function ($field) {
                    return match ($field['type'] ?? '') {
                        'TextInput' => [
                            'uid' => 'uid_' . Str::random(8),
                            'type' => 'text_input',
                            'name' => $field['name'] ?? '',
                            'label' => $field['label'] ?? '',
                            'required' => $field['required'] ?? false,
                        ],
                        'TextArea' => [
                            'uid' => 'uid_' . Str::random(8),
                            'type' => 'text_area',
                            'name' => $field['name'] ?? '',
                            'label' => $field['label'] ?? '',
                            'required' => $field['required'] ?? false,
                        ],
                        'DatePicker' => [
                            'uid' => 'uid_' . Str::random(8),
                            'type' => 'date_picker',
                            'name' => $field['name'] ?? '',
                            'label' => $field['label'] ?? '',
                            'required' => $field['required'] ?? false,
                        ],
                        'OptIn' => [
                            'uid' => 'uid_' . Str::random(8),
                            'type' => 'opt_in',
                            'name' => $field['name'] ?? '',
                            'label' => $field['label'] ?? '',
                            'required' => $field['required'] ?? false,
                        ],
                        'Dropdown' => [
                            'uid' => 'uid_' . Str::random(8),
                            'type' => 'dropdown',
                            'name' => $field['name'] ?? '',
                            'label' => $field['label'] ?? '',
                            'required' => $field['required'] ?? false,
                            'options' => $this->mapDataSourceOptions($field['data-source'] ?? []),
                        ],
                        'RadioButtonsGroup' => [
                            'uid' => 'uid_' . Str::random(8),
                            'type' => 'radio_buttons',
                            'name' => $field['name'] ?? '',
                            'label' => $field['label'] ?? '',
                            'required' => $field['required'] ?? false,
                            'options' => $this->mapDataSourceOptions($field['data-source'] ?? []),
                        ],
                        'CheckboxGroup' => [
                            'uid' => 'uid_' . Str::random(8),
                            'type' => 'checkbox_group',
                            'name' => $field['name'] ?? '',
                            'label' => $field['label'] ?? '',
                            'required' => $field['required'] ?? false,
                            'options' => $this->mapDataSourceOptions($field['data-source'] ?? []),
                        ],
                        'Footer' => [
                            'uid' => 'uid_' . Str::random(8),
                            'type' => 'footer',
                            'label' => $field['label'] ?? 'Submit',
                            'action' => ($field['on-click-action']['name'] ?? 'complete') === 'navigate' ? 'navigate' : 'complete',
                            'next_screen' => $field['on-click-action']['next']['name'] ?? '',
                        ],
                        default => null,
                    };
                })->filter()->values()->toArray();

                return [
                    'uid' => 'uid_' . Str::random(8),
                    'id' => $screen['id'] ?? 'FIRST_ENTRY_SCREEN',
                    'title' => $screen['title'] ?? 'Untitled',
                    'terminal' => $screen['terminal'] ?? false,
                    'form_name' => $form['name'] ?? 'form_1',
                    'fields' => $fields,
                ];
            })->values()->toArray(),
        ];
    }

    public function syncAll()
{
    $owner = auth()->user()->getBusinessOwner() ?? auth()->user();

    $accounts = WhatsappAccount::where('user_id', $owner->id)
        ->where('status', 'connected')
        ->get();

    if ($accounts->isEmpty()) {
        return back()->with('error', 'No connected WhatsApp accounts found.');
    }

    $totalSynced = 0;

    foreach ($accounts as $account) {
        $result = $this->flowSyncService->syncAccountFlows($account);

        if ($result['success']) {
            $totalSynced += $result['synced'];
        }
    }

    return back()->with('success', "Flow sync completed. {$totalSynced} flow(s) synced.");
}

public function syncAccount(WhatsappAccount $account)
{
    $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
    abort_if($account->user_id !== $owner->id, 403);

    $result = $this->flowSyncService->syncAccountFlows($account);

    if (!$result['success']) {
        return back()->with('error', $result['error'] ?? 'Failed to sync flows.');
    }

    return back()->with('success', "{$result['synced']} flow(s) synced from Meta.");
}

public function duplicateEditable(WhatsappFlow $flow)
{
    $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
    abort_if($flow->user_id !== $owner->id, 403);

    $new = WhatsappFlow::create([
        'user_id' => $flow->user_id,
        'whatsapp_account_id' => $flow->whatsapp_account_id,
        'name' => $flow->name . ' (Copy)',
        'flow_id_meta' => null,
        'flow_token' => 'flow_' . \Illuminate\Support\Str::random(24),
        'screens' => $flow->screens,
        'builder_data' => $flow->builder_data,
        'is_editable_in_builder' => true,
        'builder_warning' => null,
        'status' => 'draft',
    ]);

    return redirect()->route('whatsapp.flows.edit', $new)
        ->with('success', 'Editable copy created. You can now modify and publish it as a new flow.');
}

protected function resolveCompiledScreens(array $builderData): array
{
    if (($builderData['mode'] ?? null) === 'json') {
        return is_array($builderData['screens'] ?? null) ? $builderData['screens'] : [];
    }

    return $this->compiler->compile($builderData);
}

protected function flowJsonVersion(): string
{
    return (string) config('whatify.whatsapp.flow_json_version');
}

protected function formatGraphError(array $result): string
{
    $message = $result['error'] ?? $result['error_message'] ?? 'Unknown error';

    if (!empty($result['error_user_title']) || !empty($result['error_user_msg'])) {
        $message .= ' | ' . trim(($result['error_user_title'] ?? '') . ' ' . ($result['error_user_msg'] ?? ''));
    }

    if (!empty($result['error_code'])) {
        $message .= " (Code: {$result['error_code']}";
        if (!empty($result['error_subcode'])) {
            $message .= ", Subcode: {$result['error_subcode']}";
        }
        $message .= ')';
    }

    return $message;
}

protected function formatValidationErrors(array $errors): string
{
    return collect($errors)->map(function ($err) {
        $message = $err['message'] ?? $err['error'] ?? 'Unknown validation issue';
        $pointer = $err['pointers'][0] ?? null;

        if (is_array($pointer) && isset($pointer['line_start'])) {
            $message .= " (line {$pointer['line_start']})";
        }

        return $message;
    })->implode(' | ');
}
}