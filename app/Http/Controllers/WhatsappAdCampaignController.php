<?php

namespace App\Http\Controllers;

use App\Models\MetaAdCampaign;
use App\Models\MetaIntegration;
use App\Models\Organization;
use App\Services\AiCreativeService;
use App\Services\MetaAdsService;
use App\Services\WalletService;
use App\Services\WhatsappBusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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

    public function __construct(
        protected MetaAdsService $ads,
        protected AiCreativeService $ai,
        protected WalletService $wallet,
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

        return back()->with($campaign->last_error ? 'error' : 'success', $campaign->last_error
            : ($data['status'] === 'ACTIVE' ? 'Campaign resumed on Meta.' : 'Campaign paused on Meta.'));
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
            'csrf' => csrf_token(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId();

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
            'headline' => ['required', 'string', 'max:70'],
            'primary_text' => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:80'],
            'welcome_message' => ['nullable', 'string', 'max:160'],
            'greeting' => ['nullable', 'string', 'max:200'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'image_url' => ['nullable', 'string', 'max:500', 'regex:#^https?://#i'],
            'ai_prompt' => ['nullable', 'string', 'max:1000'],
            'publish' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Give the campaign a name you will recognise in Ads Manager.',
            'headline.max' => 'Headlines longer than 70 characters get truncated by Meta.',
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

        $imagePath = $this->ownedImagePath($data['image_path'] ?? null, $organizationId);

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
            ],
            'creative' => array_filter([
                'headline' => trim($data['headline']),
                'primary_text' => trim($data['primary_text']),
                'description' => trim((string) ($data['description'] ?? '')),
                'welcome_message' => trim((string) ($data['welcome_message'] ?? '')),
                'greeting' => trim((string) ($data['greeting'] ?? '')),
                'image_path' => $imagePath,
                'image_url' => $imagePath ? null : trim((string) ($data['image_url'] ?? '')),
                'ai' => filled($data['ai_prompt'] ?? null) ? ['prompt' => trim($data['ai_prompt'])] : null,
            ], fn ($value) => $value !== null && $value !== ''),
        ]);

        if (!empty($data['publish'])) {
            $campaign = $this->ads->publish($campaign, $integration);

            return redirect()->route('whatsapp-ads.index')->with($campaign->last_error ? 'error' : 'success', $this->publishMessage($campaign));
        }

        return redirect()->route('whatsapp-ads.index')->with('success', 'Campaign saved as draft. Publish it when you are ready.');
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

    public function upload(Request $request): JsonResponse
    {
        $data = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . self::MAX_UPLOAD_KB],
        ], ['image.max' => 'Images must be 6 MB or smaller.', 'image.mimes' => 'Use a JPG, PNG or WEBP image.']);

        $path = $this->storeUpload($data['image'], $this->organizationId(), 'upload');

        return response()->json([
            'success' => true,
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

    protected function deleteCreativeImage(MetaAdCampaign $campaign): void
    {
        $path = is_array($campaign->creative) ? ($campaign->creative['image_path'] ?? null) : null;
        if (is_string($path) && Str::startsWith($path, 'whatsapp-ads/')) {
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

        if (!$this->wallet->hasSufficientBalance($organization, $cost)) {
            return 'Generated, but your wallet could not cover ₹' . number_format($cost, 2) . '. Recharge in Wallet to keep using AI creative.';
        }

        $this->wallet->charge($organization, $cost, 'ai_creative', null, $description);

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
