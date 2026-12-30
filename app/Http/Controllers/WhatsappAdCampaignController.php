<?php

namespace App\Http\Controllers;

use App\Models\MetaAdCampaign;
use App\Models\MetaIntegration;
use App\Models\Organization;
use App\Models\SuperAdmin;
use App\Models\SupportTicket;
use App\Models\SystemLog;
use App\Notifications\SupportTicketUpdate;
use App\Services\AiCreativeService;
use App\Services\MetaAdsService;
use App\Services\WalletService;
use App\Services\WhatsappBusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * WhatsApp campaign builder (Ads-Manager style) for click-to-WhatsApp ads:
 * list with status/spend/conversations, 5-step create wizard with AI creative,
 * publish / pause / resume / sync against the Meta Marketing API.
 */
class WhatsappAdCampaignController extends Controller
{
    /** Country picker for the audience step (ISO-3166 alpha-2). India first. */
    private const COUNTRIES = [
        'IN' => 'India', 'AE' => 'United Arab Emirates', 'SA' => 'Saudi Arabia', 'QA' => 'Qatar', 'KW' => 'Kuwait', 'OM' => 'Oman', 'BH' => 'Bahrain',
        'US' => 'United States', 'GB' => 'United Kingdom', 'CA' => 'Canada', 'AU' => 'Australia', 'NZ' => 'New Zealand', 'IE' => 'Ireland', 'DE' => 'Germany',
        'SG' => 'Singapore', 'MY' => 'Malaysia', 'NP' => 'Nepal', 'BD' => 'Bangladesh', 'LK' => 'Sri Lanka', 'ZA' => 'South Africa', 'TH' => 'Thailand',
        'ID' => 'Indonesia', 'PH' => 'Philippines', 'VN' => 'Vietnam', 'TR' => 'Türkiye', 'NL' => 'Netherlands', 'FR' => 'France', 'IT' => 'Italy', 'ES' => 'Spain',
    ];

    private const MAX_UPLOAD_KB = 6144;

    /** Video ads: MP4/MOV/M4V up to 256 MB (PHP's upload_max_filesize may cap it lower). */
    private const MAX_VIDEO_KB = 262144;

    /** Carousel cards Meta accepts (child_attachments). */
    private const CAROUSEL_MIN_CARDS = 2;

    private const CAROUSEL_MAX_CARDS = 10;

    public function __construct(
        protected MetaAdsService $ads,
        protected AiCreativeService $ai,
        protected WalletService $wallet,
        protected \App\Services\AiWalletService $aiWallet,
        protected WhatsappBusinessService $whatsapp
    ) {}

    /* ===================================================================
     |  Campaign list (Ads Manager view)
     |===================================================================*/

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId();

        $campaigns = MetaAdCampaign::query()
            ->where('organization_id', $organizationId)
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        $totals = MetaAdCampaign::query()
            ->where('organization_id', $organizationId)
            ->selectRaw('count(*) as total')
            ->selectRaw("sum(case when status = 'active' then 1 else 0 end) as active")
            ->selectRaw("sum(case when status = 'error' then 1 else 0 end) as errors")
            ->selectRaw('coalesce(sum(spend), 0) as spend')
            ->selectRaw('coalesce(sum(impressions), 0) as impressions')
            ->selectRaw('coalesce(sum(clicks), 0) as clicks')
            ->selectRaw('coalesce(sum(conversations), 0) as conversations')
            ->first();

        $readiness = $this->ads->readiness($organizationId, $this->whatsappPhone($organizationId));

        // Google lead-form ads sit next to WhatsApp campaigns (prototype V3 "Ads & Campaigns"):
        // connection status, the lead forms synced from the Google Ads account and the leads they produced.
        $googleIntegration = \App\Models\GoogleAdsIntegration::where('organization_id', $organizationId)->where('is_active', true)->latest()->first();
        $googleForms = collect($googleIntegration?->available_forms ?? [])->values();
        $selectedFormIds = collect($googleIntegration?->selected_form_ids ?? [])->map(fn ($id) => (string) $id)->all();
        $googleAds = [
            'connected' => (bool) $googleIntegration,
            'account' => $googleIntegration?->customer_name ?: ($googleIntegration?->customer_id ? 'Account ' . $googleIntegration->customer_id : null),
            'configured' => app(\App\Services\GoogleAdsService::class)->isConfigured(),
            'forms' => $googleForms->map(fn ($form) => [
                'id' => (string) ($form['id'] ?? ''),
                'name' => $form['name'] ?? $form['headline'] ?? 'Lead form',
                'selected' => in_array((string) ($form['id'] ?? ''), $selectedFormIds, true),
                'leads' => \App\Models\Lead::where('organization_id', $organizationId)->where('source', 'google_ad')->where('source_form_name', $form['name'] ?? $form['headline'] ?? 'Lead form')->count(),
            ])->all(),
            'leads_total' => \App\Models\Lead::where('organization_id', $organizationId)->where('source', 'google_ad')->count(),
            'leads_month' => \App\Models\Lead::where('organization_id', $organizationId)->where('source', 'google_ad')->whereMonth('created_at', now()->month)->count(),
            'synced' => (int) ($googleIntegration?->total_leads_synced ?? 0),
            'last_sync' => $googleIntegration?->last_sync_at?->diffForHumans() ?? ($googleIntegration ? 'never' : null),
            'last_webhook' => $googleIntegration?->last_webhook_at?->diffForHumans(),
            'setup_url' => route('google-ads.index'),
            'sync_url' => $googleIntegration?->hasAccountSelected() ? route('google-ads.sync') : null,
        ];

        $lastSynced = MetaAdCampaign::query()
            ->where('organization_id', $organizationId)
            ->max('last_synced_at');

        return view('whatsapp.ads.index', [
            'campaigns' => $campaigns,
            'totals' => $totals,
            'readiness' => $readiness,
            'lastSynced' => $lastSynced ? Carbon::parse($lastSynced) : null,
            'syncAllUrl' => route('whatsapp-ads.sync-all'),
            'createUrl' => route('whatsapp-ads.create'),
            'googleAds' => $googleAds,
        ]);
    }

    /** Refresh status + insights for every published campaign of the organization. */
    public function syncAll(): RedirectResponse
    {
        $organizationId = $this->organizationId();
        $count = 0;

        MetaAdCampaign::query()
            ->where('organization_id', $organizationId)
            ->whereNotNull('meta_ad_id')
            ->orderBy('id')
            ->chunkById(25, function ($campaigns) use (&$count) {
                foreach ($campaigns as $campaign) {
                    $this->ads->sync($campaign);
                    $count++;
                }
            });

        return back()->with('success', "Refreshed {$count} campaign(s) from Meta.");
    }

    public function sync(MetaAdCampaign $campaign): RedirectResponse
    {
        $this->authorizeCampaign($campaign);
        $campaign = $this->ads->sync($campaign);

        $message = 'Synced with Meta.' . ($campaign->last_error ? ' Note: ' . $campaign->last_error : '');

        return back()->with($campaign->last_error ? 'error' : 'success', $message);
    }

    public function publish(MetaAdCampaign $campaign): RedirectResponse
    {
        $this->authorizeCampaign($campaign);
        $campaign = $this->ads->publish($campaign);

        return back()->with($campaign->last_error ? 'error' : 'success', $this->publishMessage($campaign));
    }

    public function setStatus(Request $request, MetaAdCampaign $campaign): RedirectResponse
    {
        $this->authorizeCampaign($campaign);
        $data = $request->validate(['status' => ['required', Rule::in(['ACTIVE', 'PAUSED'])]]);

        $campaign = $this->ads->setStatus($campaign, $data['status']);

        return back()->with(
            $campaign->last_error ? 'error' : 'success',
            $campaign->last_error ?: ($data['status'] === 'ACTIVE' ? 'Campaign resumed on Meta.' : 'Campaign paused on Meta.')
        );
    }

    public function destroy(MetaAdCampaign $campaign): RedirectResponse
    {
        $this->authorizeCampaign($campaign);

        $this->deleteCreativeImage($campaign);
        $campaign->delete();

        return back()->with('success', 'Campaign removed from Lead365.' . ($campaign->meta_ad_id ? ' The ad still exists in Ads Manager — delete it there too if you want it gone from Meta.' : ''));
    }

    /* ===================================================================
     |  Create wizard
     |===================================================================*/

    public function create(): View
    {
        $organizationId = $this->organizationId();
        $organization = $this->organization();

        $pages = $this->ads->pageOptions($organizationId);
        $accountsByPage = [];
        foreach ($pages as $page) {
            $integration = MetaIntegration::query()->whereKey($page['id'])->first();
            $accountsByPage[$page['id']] = $integration ? $this->ads->adAccounts($integration) : [];
        }

        $readiness = $this->ads->readiness($organizationId, $this->whatsappPhone($organizationId));

        // Numbers the campaign can send customers to (the primary one is pre-selected).
        $whatsappNumbers = $this->whatsapp->accountsForOrganization($organizationId)
            ->filter(fn ($account) => in_array($account->status, ['connected', 'active', 'pending'], true))
            ->map(function ($account) {
                $digits = preg_replace('/\D+/', '', (string) ($account->phone_number ?: '')) ?? '';
                $phone = strlen($digits) >= 8 ? '+' . $digits : null;

                return [
                    'phone' => $phone,
                    'label' => trim(($account->display_name ?: '') . ($phone ? ' (' . $phone . ')' : '')) ?: $phone,
                    'primary' => !empty($account->settings['is_primary'] ?? null),
                    'status' => $account->status,
                ];
            })
            ->filter(fn ($number) => $number['phone'] !== null)
            ->values()
            ->all();

        return view('whatsapp.ads.create', [
            'pages' => $pages,
            'accountsByPage' => $accountsByPage,
            'readiness' => $readiness,
            'countries' => self::COUNTRIES,
            'objectives' => MetaAdCampaign::OBJECTIVES,
            'formats' => MetaAdsService::FORMATS,
            'uploadLimits' => $this->uploadLimits(),
            'carouselLimits' => ['min' => self::CAROUSEL_MIN_CARDS, 'max' => self::CAROUSEL_MAX_CARDS],
            'aiAvailable' => $this->ai->isAvailable($organization),
            'aiCopyCostHint' => $this->ai->estimateCopyCost(900, 900),
            'aiImageCost' => $this->ai->estimateImageCost(),
            'walletBalance' => $organization ? (float) $this->wallet->availableBalance($organization) : 0.0,
            'currency' => 'INR',
            'storeUrl' => route('whatsapp-ads.store'),
            'indexUrl' => route('whatsapp-ads.index'),
            'aiCopyUrl' => route('whatsapp-ads.ai.copy'),
            'aiImageUrl' => route('whatsapp-ads.ai.image'),
            'uploadUrl' => route('whatsapp-ads.upload'),
            'whatsappPhone' => $readiness['whatsapp_phone'],
            'whatsappNumbers' => $whatsappNumbers,
            'metaConnectUrl' => $this->whatsapp->embeddedSignupConfig()['enabled']
                ? route('whatsapp-business.embedded-signup')
                : route('meta.connect'),
            'metaConnectLabel' => $this->whatsapp->embeddedSignupConfig()['enabled'] ? 'Connect with Meta' : 'Reconnect Facebook',
            'csrf' => csrf_token(),
            'savedAudiences' => $this->savedAudiences($organization),
            'targetingSearchUrl' => route('whatsapp-ads.targeting-search'),
            'audienceStoreUrl' => route('whatsapp-ads.audiences.store'),
            'audienceDestroyUrl' => route('whatsapp-ads.audiences.destroy', ['key' => '__KEY__']),
            'facebookPositions' => MetaAdsService::FACEBOOK_POSITIONS,
            'instagramPositions' => MetaAdsService::INSTAGRAM_POSITIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId();

        // Ad format: Normal (single image) · Video · Carousel. The button is always WhatsApp.
        $format = in_array($request->input('format'), ['image', 'video', 'carousel'], true) ? $request->input('format') : 'image';

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'whatsapp_phone' => ['nullable', 'string', 'max:24'],
            'meta_integration_id' => ['required', 'integer'],
            'ad_account_id' => ['required', 'string', 'max:40'],
            'objective' => ['required', Rule::in(array_keys(MetaAdCampaign::OBJECTIVES))],
            'publish_mode' => ['required', Rule::in(['active', 'paused'])],
            'budget_type' => ['required', Rule::in(['daily', 'lifetime'])],
            'budget_amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'start_date' => ['nullable', 'date', 'after_or_equal:today'],
            'end_date' => ['nullable', 'date'],
            'countries' => ['required', 'array', 'min:1', 'max:25'],
            'countries.*' => ['string', 'size:2'],
            'age_min' => ['nullable', 'integer', 'between:13,65'],
            'age_max' => ['nullable', 'integer', 'between:13,65'],
            'genders' => ['nullable', 'array'],
            'genders.*' => ['integer', Rule::in([1, 2])],
            'format' => ['nullable', Rule::in(['image', 'video', 'carousel'])],
            'headline' => [$format === 'carousel' ? 'nullable' : 'required', 'string', 'max:70'],
            'primary_text' => ['required', 'string', 'max:2200'],
            'description' => ['nullable', 'string', 'max:80'],
            'welcome_message' => ['nullable', 'string', 'max:160'],
            'greeting' => ['nullable', 'string', 'max:200'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'video_path' => ['nullable', 'string', 'max:255'],
            'video_url' => ['nullable', 'string', 'max:500'],
            'cards' => ['nullable', 'array', 'max:' . self::CAROUSEL_MAX_CARDS],
            'cards.*.image_path' => ['nullable', 'string', 'max:255'],
            'cards.*.image_url' => ['nullable', 'string', 'max:500'],
            'cards.*.headline' => ['required', 'string', 'max:70'],
            'cards.*.description' => ['nullable', 'string', 'max:80'],
            'ai_prompt' => ['nullable', 'string', 'max:1000'],
            // AiSensy-style extras: detailed targeting, platforms/placements, welcome-screen options
            'interests' => ['nullable', 'string', 'max:6000'],
            'cities' => ['nullable', 'string', 'max:6000'],
            'regions' => ['nullable', 'string', 'max:6000'],
            'zips' => ['nullable', 'string', 'max:6000'],
            'platforms' => ['nullable', 'array', 'max:2'],
            'platforms.*' => ['string', Rule::in(['facebook', 'instagram'])],
            'placements_mode' => ['nullable', Rule::in(['auto', 'manual'])],
            'placements' => ['nullable', 'array', 'max:12'],
            'placements.*' => ['string', Rule::in(array_merge(array_keys(MetaAdsService::FACEBOOK_POSITIONS), array_keys(MetaAdsService::INSTAGRAM_POSITIONS)))],
            'icebreakers' => ['nullable', 'array', 'max:3'],
            'icebreakers.*' => ['nullable', 'string', 'max:60'],
            'call_prompt' => ['nullable', 'boolean'],
            'call_prompt_message' => ['nullable', 'string', 'max:160'],
            'enhancements' => ['nullable', 'boolean'],
            'publish' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Give the campaign a name you will recognise in Ads Manager.',
            'headline.max' => 'Headlines longer than 70 characters get truncated by Meta.',
            'headline.required' => 'Add a headline.',
            'cards.max' => 'A carousel has at most ' . self::CAROUSEL_MAX_CARDS . ' cards.',
            'cards.*.headline.required' => 'Every carousel card needs a headline.',
            'countries.min' => 'Pick at least one country.',
        ]);

        if ($data['budget_type'] === 'lifetime' && empty($data['end_date'])) {
            return back()->withErrors(['end_date' => 'A lifetime budget needs an end date.'])->withInput();
        }

        if (!empty($data['start_date']) && !empty($data['end_date']) && strtotime($data['end_date']) < strtotime($data['start_date'])) {
            return back()->withErrors(['end_date' => 'The end date must be on or after the start date.'])->withInput();
        }

        if (!empty($data['age_max']) && !empty($data['age_min']) && (int) $data['age_max'] < (int) $data['age_min']) {
            return back()->withErrors(['age_max' => 'Maximum age must be greater than or equal to minimum age.'])->withInput();
        }

        // Media per format (paths are re-checked against this organization's upload folder).
        $imagePath = $this->ownedImagePath($data['image_path'] ?? null, $organizationId);
        $videoPath = $format === 'video' ? $this->ownedVideoPath($data['video_path'] ?? null, $organizationId) : null;
        $cards = $format === 'carousel' ? $this->carouselCards($data['cards'] ?? [], $organizationId) : [];

        if ($format === 'video' && !$videoPath && !$this->publicImageUrl($data['video_url'] ?? null)) {
            return back()->withErrors(['video_path' => 'Add a video: upload an MP4/MOV or paste a public video URL.'])->withInput();
        }
        if ($format === 'carousel' && ($cardError = $this->carouselError($cards)) !== null) {
            return back()->withErrors(['cards' => $cardError])->withInput();
        }

        $integration = MetaIntegration::query()
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->whereKey($data['meta_integration_id'])
            ->first();

        if (!$integration) {
            return back()->withErrors(['meta_integration_id' => 'That Facebook Page is not connected to this workspace.'])->withInput();
        }

        $account = collect($this->ads->adAccounts($integration))
            ->first(fn (array $account) => preg_replace('/\D+/', '', (string) $account['id']) === preg_replace('/\D+/', '', $data['ad_account_id']));

        $campaign = MetaAdCampaign::create([
            'organization_id' => $organizationId,
            'meta_integration_id' => $integration->id,
            'created_by' => $request->user()?->id,
            'page_id' => (string) $integration->page_id,
            'page_name' => (string) ($integration->page_name ?: ''),
            'ad_account_id' => (string) ($account['id'] ?? $data['ad_account_id']),
            'ad_account_name' => (string) ($account['name'] ?? ''),
            'whatsapp_phone' => $this->normalizePhone($data['whatsapp_phone'] ?? null) ?: $this->whatsappPhone($organizationId),
            'name' => trim($data['name']),
            'objective' => $data['objective'],
            'publish_mode' => $data['publish_mode'],
            'currency' => (string) ($account['currency'] ?? 'INR'),
            'status' => MetaAdCampaign::STATUS_DRAFT,
            'budget_type' => $data['budget_type'],
            'budget_amount' => (int) round((float) $data['budget_amount']),
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'timezone' => $account['timezone'] ?? null,
            'targeting' => [
                'countries' => array_values(array_unique(array_map('strtoupper', $data['countries']))),
                'age_min' => (int) ($data['age_min'] ?? 18),
                'age_max' => (int) ($data['age_max'] ?? 65),
                'genders' => array_values(array_map('intval', $data['genders'] ?? [])),
                'cities' => $this->decodeTargetingList($data['cities'] ?? null, 'key'),
                'regions' => $this->decodeTargetingList($data['regions'] ?? null, 'key'),
                'zips' => $this->decodeTargetingList($data['zips'] ?? null, 'key'),
                'interests' => $this->decodeTargetingList($data['interests'] ?? null, 'id'),
                'platforms' => array_values(array_intersect((array) ($data['platforms'] ?? []), ['facebook', 'instagram'])),
                'placements' => ($data['placements_mode'] ?? 'auto') === 'manual' ? array_values(array_unique((array) ($data['placements'] ?? []))) : [],
            ],
            'creative' => array_filter([
                'format' => $format,
                'headline' => trim((string) ($data['headline'] ?? '')),
                'primary_text' => trim($data['primary_text']),
                'description' => $format === 'carousel' ? null : trim((string) ($data['description'] ?? '')),
                'welcome_message' => trim((string) ($data['welcome_message'] ?? '')),
                'greeting' => trim((string) ($data['greeting'] ?? '')),
                // image format: the ad image · video format: the optional thumbnail
                'image_path' => $imagePath,
                'image_url' => $imagePath ? null : $this->publicImageUrl($data['image_url'] ?? null),
                'video_path' => $videoPath,
                'video_url' => $videoPath ? null : ($format === 'video' ? $this->publicImageUrl($data['video_url'] ?? null) : null),
                'cards' => $format === 'carousel' ? $cards : null,
                'ai' => filled($data['ai_prompt'] ?? null) ? ['prompt' => trim($data['ai_prompt'])] : null,
                // Welcome screen extras (mutually exclusive: call prompt > ice breakers > pre-filled message)
                'icebreakers' => array_values(array_filter(array_map(fn ($title) => trim((string) $title), (array) ($data['icebreakers'] ?? [])), fn ($title) => $title !== '')),
                'call_prompt' => !empty($data['call_prompt']) ? true : null,
                'call_prompt_message' => !empty($data['call_prompt']) ? trim((string) ($data['call_prompt_message'] ?? '')) : null,
                'enhancements' => !empty($data['enhancements']) ? true : null,
            ], fn ($value) => $value !== null && $value !== '' && $value !== []),
        ]);

        if (!empty($data['publish'])) {
            $campaign = $this->ads->publish($campaign, $integration);

            return redirect()->route('whatsapp-ads.index')->with($campaign->last_error ? 'error' : 'success', $this->publishMessage($campaign));
        }

        return redirect()->route('whatsapp-ads.index')->with('success', 'Campaign saved as draft. Publish it when you are ready.');
    }

    /* ===================================================================
     |  Targeting search · saved audiences
     |===================================================================*/

    /** Hidden inputs carry JSON lists from the wizard: interests [{id,name}], places [{key,name}]. */
    protected function decodeTargetingList(?string $json, string $valueKey): array
    {
        $items = is_string($json) && $json !== '' ? json_decode($json, true) : [];

        return collect(is_array($items) ? $items : [])
            ->map(fn ($item) => is_array($item) && !empty($item[$valueKey]) ? [$valueKey => (string) $item[$valueKey], 'name' => (string) ($item['name'] ?? '')] : null)
            ->filter()
            ->unique($valueKey)
            ->values()
            ->all();
    }

    /** Meta targeting search (interests · cities / regions / pin codes) for the wizard's type-ahead boxes. */
    public function searchTargeting(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['interest', 'location'])],
            'q' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        try {
            return response()->json(['items' => $this->ads->search($this->organizationId(), $data['type'], $data['q'])]);
        } catch (\Throwable $e) {
            return response()->json(['items' => [], 'message' => $e->getMessage()], 422);
        }
    }

    /** Whitelisted audience payload stored with a saved audience. */
    protected function audiencePayload(array $audience): array
    {
        $list = fn (?array $items, string $valueKey) => collect((array) $items)
            ->map(fn ($item) => is_array($item) && !empty($item[$valueKey]) ? [$valueKey => (string) $item[$valueKey], 'name' => (string) ($item['name'] ?? '')] : null)
            ->filter()->unique($valueKey)->values()->all();

        return [
            'countries' => array_values(array_filter(array_map(fn ($c) => strtoupper(substr((string) $c, 0, 2)), (array) ($audience['countries'] ?? [])), fn ($c) => strlen($c) === 2)),
            'cities' => $list($audience['cities'] ?? null, 'key'),
            'regions' => $list($audience['regions'] ?? null, 'key'),
            'zips' => $list($audience['zips'] ?? null, 'key'),
            'interests' => $list($audience['interests'] ?? null, 'id'),
            'age_min' => (int) ($audience['age_min'] ?? 18),
            'age_max' => (int) ($audience['age_max'] ?? 65),
            'gender' => in_array(($audience['gender'] ?? 'all'), ['1', '2'], true) ? (string) $audience['gender'] : 'all',
            'platforms' => array_values(array_intersect((array) ($audience['platforms'] ?? []), ['facebook', 'instagram'])),
            'placements_mode' => ($audience['placements_mode'] ?? 'auto') === 'manual' ? 'manual' : 'auto',
            'placements' => array_values(array_intersect((array) ($audience['placements'] ?? []), array_merge(array_keys(MetaAdsService::FACEBOOK_POSITIONS), array_keys(MetaAdsService::INSTAGRAM_POSITIONS)))),
        ];
    }

    /** Saved audiences live on the organisation: settings.ads_saved_audiences[key] = {name, audience, created_at}. */
    protected function savedAudiences($organization): array
    {
        $saved = $organization && is_array($organization->settings['ads_saved_audiences'] ?? null) ? $organization->settings['ads_saved_audiences'] : [];

        return collect($saved)->map(fn (array $row, string $key) => ['key' => $key] + $row)->values()->all();
    }

    public function storeAudience(Request $request): JsonResponse
    {
        $organization = $this->organization();
        abort_unless($organization, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'audience' => ['required', 'array'],
        ]);

        $settings = is_array($organization->settings) ? $organization->settings : [];
        $saved = is_array($settings['ads_saved_audiences'] ?? null) ? $settings['ads_saved_audiences'] : [];
        $key = substr((string) Str::uuid(), 0, 8);
        $saved[$key] = ['name' => trim($data['name']), 'audience' => $this->audiencePayload($data['audience']), 'created_at' => now()->toIso8601String()];
        $settings['ads_saved_audiences'] = array_slice($saved, -20, null, true);

        $organization->update(['settings' => $settings]);

        return response()->json(['key' => $key, 'name' => $saved[$key]['name'], 'audience' => $saved[$key]['audience']]);
    }

    public function destroyAudience(Request $request, string $key): JsonResponse
    {
        $organization = $this->organization();
        abort_unless($organization, 404);

        $settings = is_array($organization->settings) ? $organization->settings : [];
        unset($settings['ads_saved_audiences'][$key]);
        $organization->update(['settings' => $settings]);

        return response()->json(['ok' => true]);
    }

    /* ===================================================================
     |  Add-on request (workspace without WhatsApp Ads on its plan)
     |===================================================================*/

    /**
     * "Request add-on" from the restricted screen: opens a billing support ticket
     * for the Super Admin team and remembers the request on the organisation.
     */
    public function requestAddon(Request $request): RedirectResponse
    {
        $organization = $this->organization();
        abort_unless($organization, 404);

        $addon = (array) (\App\Support\AddonCatalog::get('whatsapp_ads') ?? ['key' => 'whatsapp_ads']);
        $label = (string) ($addon['label'] ?? 'WhatsApp Ads');
        $price = '₹' . number_format((float) ($addon['price'] ?? 1999));

        if ($organization->hasWhatsappAds()) {
            return redirect()->route('whatsapp-ads.index')->with('success', "{$label} is already active on this workspace.");
        }

        $user = $request->user();
        $subject = "Add-on request: {$label} ({$price}/month)";
        $description = implode("\n", array_filter([
            "Organisation: {$organization->name}",
            'Current plan: ' . ucfirst((string) ($organization->plan ?: 'free')),
            'Requested by: ' . ($user?->name ?? '-') . ($user?->email ? " ({$user->email})" : ''),
            '',
            "Please enable the {$label} add-on ({$price}/month, in addition to the plan) for this organisation.",
            'Enable it from Super Admin → Organizations → ' . $organization->name . ' → Add-ons once the payment is confirmed.',
        ]));

        $ticket = null;

        try {
            $ticket = SupportTicket::create([
                'organization_id' => $organization->id,
                'user_id' => $user?->id,
                'subject' => $subject,
                'description' => $description,
                'category' => 'billing',
                'priority' => 'medium',
                'status' => 'open',
            ]);

            $staff = SuperAdmin::where('is_active', true)->get();
            if ($staff->isNotEmpty()) {
                Notification::send($staff, new SupportTicketUpdate($ticket, "Add-on request {$ticket->ticket_number}: {$subject}", 'staff'));
            }
        } catch (\Throwable $e) {
            // The request is still recorded on the organisation (below) if the support tables are unavailable.
            Log::warning('Add-on request ticket could not be created', ['organization_id' => $organization->id, 'exception' => $e->getMessage()]);
        }

        $organization->markAddonRequested('whatsapp_ads');

        SystemLog::log(
            'addon_requested',
            "{$label} add-on requested by '{$organization->name}'" . ($ticket ? " ({$ticket->ticket_number})" : ''),
            null,
            ['model_type' => 'Organization', 'model_id' => $organization->id, 'new_values' => ['addon' => 'whatsapp_ads', 'price' => $price]]
        );

        return redirect()->route('whatsapp-ads.index')->with(
            'success',
            "Request sent — our team will enable {$label} ({$price}/month) on your workspace after confirming the payment."
                . ($ticket ? ' Track it under Support as ' . $ticket->ticket_number . '.' : '')
        );
    }

    /* ===================================================================
     |  AI creative + media upload (JSON endpoints used by the wizard)
     |===================================================================*/

    public function aiCopy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'brand' => ['nullable', 'string', 'max:120'],
            'product' => ['required', 'string', 'min:3', 'max:600'],
            'audience' => ['nullable', 'string', 'max:300'],
            'goal' => ['nullable', 'string', 'max:300'],
            'tone' => ['nullable', 'string', 'max:120'],
            'offer' => ['nullable', 'string', 'max:300'],
            'language' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], ['product.required' => 'Describe what you are advertising so the AI has something to work with.']);

        $organization = $this->organization();
        $result = $this->ai->generateCopy($data, $organization);

        if (!$result['success']) {
            return response()->json(['success' => false, 'error' => $result['error']], 422);
        }

        $cost = $this->ai->estimateCopyCost((int) $result['prompt_tokens'], (int) $result['completion_tokens']);
        $chargeError = $organization ? $this->chargeAi($organization, $cost, 'AI ad copy — ' . Str::limit($data['product'], 60) . " ({$result['prompt_tokens']} + {$result['completion_tokens']} tokens)") : null;

        return response()->json([
            'success' => true,
            'variations' => $result['variations'],
            'cost' => $cost,
            'warning' => $chargeError,
        ]);
    }

    public function aiImage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'prompt' => ['required', 'string', 'min:3', 'max:700'],
            'reference' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . self::MAX_UPLOAD_KB],
            'reference_path' => ['nullable', 'string', 'max:255'],
        ]);

        $organization = $this->organization();
        $organizationId = $this->organizationId();

        $referencePath = null;
        if ($request->hasFile('reference')) {
            $referencePath = $this->storeUpload($request->file('reference'), $organizationId, 'brand');
        } elseif (!empty($data['reference_path'])) {
            $referencePath = $this->ownedImagePath($data['reference_path'], $organizationId);
        }

        $result = $this->ai->generateImage($data['prompt'], $referencePath, $organization);

        if (!$result['success']) {
            return response()->json(['success' => false, 'error' => $result['error']], 422);
        }

        $cost = $this->ai->estimateImageCost();
        $chargeError = $organization ? $this->chargeAi($organization, $cost, 'AI ad image — ' . Str::limit($data['prompt'], 60)) : null;

        return response()->json([
            'success' => true,
            'path' => $result['path'],
            'url' => Storage::disk('public')->url($result['path']),
            'reference_path' => $referencePath,
            'cost' => $cost,
            'warning' => $chargeError,
        ]);
    }

    /**
     * Wizard media upload: an image (ad image, video thumbnail or carousel card)
     * or an MP4/MOV video. Returns the stored path plus its public preview URL.
     */
    public function upload(Request $request): JsonResponse
    {
        $data = $request->validate([
            'image' => ['required_without:video', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . self::MAX_UPLOAD_KB],
            'video' => ['required_without:image', 'file', 'mimes:mp4,mov,m4v', 'max:' . self::MAX_VIDEO_KB],
        ], [
            'image.max' => 'Images must be 6 MB or smaller.',
            'image.mimes' => 'Use a JPG, PNG or WEBP image.',
            'video.mimes' => 'Use an MP4, MOV or M4V video.',
            'video.max' => 'Videos must be 256 MB or smaller.',
        ]);

        $organizationId = $this->organizationId();

        if ($request->hasFile('video')) {
            $video = $request->file('video');
            $path = $this->storeVideoUpload($video, $organizationId);

            return response()->json([
                'success' => true,
                'type' => 'video',
                'path' => $path,
                'url' => Storage::disk('public')->url($path),
                'name' => $video->getClientOriginalName(),
                'size' => $video->getSize(),
            ]);
        }

        $path = $this->storeUpload($request->file('image'), $organizationId, 'upload');

        return response()->json([
            'success' => true,
            'type' => 'image',
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
        ]);
    }

    /* ===================================================================
     |  Helpers
     |===================================================================*/

    protected function authorizeCampaign(MetaAdCampaign $campaign): void
    {
        abort_unless((int) $campaign->organization_id === $this->organizationId(), 404);
    }

    protected function whatsappPhone(int $organizationId): ?string
    {
        return $this->whatsapp->primaryPhone($organizationId);
    }

    /** "+919876543210" from any user input; null when nothing usable was given. */
    protected function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        return strlen($digits) >= 8 ? '+' . $digits : null;
    }

    /**
     * Only accept image paths this organization stored through the wizard.
     */
    protected function ownedImagePath(?string $path, int $organizationId): ?string
    {
        if (!$path || !preg_match('#^whatsapp-ads/' . (int) $organizationId . '/[A-Za-z0-9._-]+\.(png|jpe?g|webp)$#', $path)) {
            return null;
        }

        return Storage::disk('public')->exists($path) ? $path : null;
    }

    protected function storeUpload($file, int $organizationId, string $prefix): string
    {
        $extension = strtolower($file->getClientOriginalExtension()) ?: 'png';
        $extension = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) ? $extension : 'png';

        return $file->storeAs("whatsapp-ads/{$organizationId}", $prefix . '-' . Str::uuid() . '.' . $extension, 'public');
    }

    /** Only accept video paths this organization stored through the wizard. */
    protected function ownedVideoPath(?string $path, int $organizationId): ?string
    {
        if (!$path || !preg_match('#^whatsapp-ads/' . (int) $organizationId . '/video-[A-Za-z0-9._-]+\.(mp4|mov|m4v)$#', $path)) {
            return null;
        }

        return Storage::disk('public')->exists($path) ? $path : null;
    }

    protected function storeVideoUpload($file, int $organizationId): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $extension = in_array($extension, ['mp4', 'mov', 'm4v'], true) ? $extension : 'mp4';

        return $file->storeAs("whatsapp-ads/{$organizationId}", 'video-' . Str::uuid() . '.' . $extension, 'public');
    }

    /** Public http(s) URL or null. */
    protected function publicImageUrl(?string $url): ?string
    {
        $url = trim((string) $url);

        return $url !== '' && preg_match('#^https?://#i', $url) ? $url : null;
    }

    /**
     * Normalise carousel cards: owned upload path or public image URL, headline, description.
     */
    protected function carouselCards(array $cards, int $organizationId): array
    {
        $normalized = [];

        foreach (array_slice($cards, 0, self::CAROUSEL_MAX_CARDS) as $card) {
            if (!is_array($card)) {
                continue;
            }

            $imagePath = $this->ownedImagePath($card['image_path'] ?? null, $organizationId);

            $normalized[] = array_filter([
                'headline' => trim((string) ($card['headline'] ?? '')),
                'description' => trim((string) ($card['description'] ?? '')),
                'image_path' => $imagePath,
                'image_url' => $imagePath ? null : $this->publicImageUrl($card['image_url'] ?? null),
            ], fn ($value) => $value !== null && $value !== '');
        }

        return $normalized;
    }

    /** Why the carousel cannot be published, or null when it is fine. */
    protected function carouselError(array $cards): ?string
    {
        if (count($cards) < self::CAROUSEL_MIN_CARDS) {
            return 'A carousel needs at least ' . self::CAROUSEL_MIN_CARDS . ' cards — add another one.';
        }

        foreach ($cards as $index => $card) {
            if (empty($card['headline'])) {
                return 'Card ' . ($index + 1) . ' needs a headline.';
            }
            if (empty($card['image_path']) && empty($card['image_url'])) {
                return 'Card ' . ($index + 1) . ' needs an image (upload one or paste an image URL).';
            }
        }

        return null;
    }

    /**
     * Effective upload ceilings for the wizard: the app's own limits capped by
     * PHP's upload_max_filesize / post_max_size.
     */
    protected function uploadLimits(): array
    {
        $phpMb = min($this->iniMegabytes('upload_max_filesize'), $this->iniMegabytes('post_max_size'));

        return [
            'image_mb' => (int) max(1, min((int) (self::MAX_UPLOAD_KB / 1024), $phpMb)),
            'video_mb' => (int) max(1, min((int) (self::MAX_VIDEO_KB / 1024), $phpMb)),
        ];
    }

    protected function iniMegabytes(string $key): int
    {
        $value = trim((string) ini_get($key));
        if ($value === '') {
            return PHP_INT_MAX;
        }

        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        if ($number < 0) {
            return PHP_INT_MAX;
        }

        return match ($unit) {
            'g' => $number * 1024,
            'm' => $number,
            'k' => max(1, (int) floor($number / 1024)),
            default => max(1, (int) floor($number / 1024 / 1024)),
        };
    }

    /** Remove every wizard upload a campaign references (image, video, card images). */
    protected function deleteCreativeImage(MetaAdCampaign $campaign): void
    {
        $creative = is_array($campaign->creative) ? $campaign->creative : [];
        $paths = [$creative['image_path'] ?? null, $creative['video_path'] ?? null];

        foreach ((array) ($creative['cards'] ?? []) as $card) {
            if (is_array($card)) {
                $paths[] = $card['image_path'] ?? null;
            }
        }

        foreach (array_filter($paths, fn ($path) => is_string($path) && Str::startsWith($path, 'whatsapp-ads/')) as $path) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Charge the organization wallet after a successful AI generation.
     * Returns a user-facing warning when the balance could not cover it.
     */
    protected function chargeAi(Organization $organization, float $cost, string $description): ?string
    {
        if ($cost <= 0) {
            return null;
        }

        if (! $this->aiWallet->hasBalance($organization, $cost)) {
            return 'Generated, but your AI balance could not cover ₹' . number_format($cost, 2) . '. Top up your AI wallet (AI Wallet in the sidebar) to keep using AI creative.';
        }

        $this->aiWallet->debit($organization, $cost, 'ai_creative', $description, [], 'ai_creative');

        return null;
    }

    protected function publishMessage(MetaAdCampaign $campaign): string
    {
        if ($campaign->last_error && $campaign->status === MetaAdCampaign::STATUS_ERROR) {
            return 'Publishing stopped: ' . $campaign->last_error . ' Fix the issue and press Publish again — completed steps are not repeated.';
        }

        $effective = strtoupper((string) $campaign->effective_status);
        $tail = match ($effective) {
            'DISAPPROVED', 'WITH_ISSUES' => ' Meta flagged the ad — open Ads Manager for the exact reason and request a review.',
            'IN_PROCESS', 'PENDING_REVIEW', 'PENDING_BILLING_INFO' => ' Meta is reviewing it; this usually takes minutes, occasionally up to 24 hours.',
            default => ' It may take a few minutes to leave review.',
        };

        return 'Campaign published to Meta as ' . ($campaign->publish_mode === 'active' ? 'active' : 'paused') . '.' . $tail;
    }
}
