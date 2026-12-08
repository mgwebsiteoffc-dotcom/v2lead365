<?php

namespace App\Services;

use App\Models\MetaAdCampaign;
use App\Models\MetaIntegration;
use Carbon\Carbon;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Click-to-WhatsApp campaigns on the Meta Marketing API.
 *
 * Reuses MetaService's logged Graph wrapper. One MetaAdCampaign row maps to the
 * four Meta objects Meta requires (campaign → ad set → creative → ad); each id
 * is saved right after it is created so a failed publish can be retried without
 * duplicating the steps that already succeeded.
 */
class MetaAdsService extends MetaService
{
    /**
     * Ad accounts the connected user can advertise in (cached per call).
     *
     * @var array<int, array{integrationId: int, accounts: array}>
     */
    protected array $adAccountCache = [];

    /* ===================================================================
     |  Tokens + discovery
     |===================================================================*/

    public function accessToken(MetaIntegration $integration): ?string
    {
        return $this->getPageAccessToken($integration) ?: $this->getUserAccessToken($integration);
    }

    /**
     * Active Page integrations of an organization, as options for the builder.
     */
    public function pageOptions(int $organizationId): array
    {
        return $this->getActiveIntegrations($organizationId)
            ->map(fn (MetaIntegration $integration) => [
                'id' => $integration->id,
                'page_id' => (string) $integration->page_id,
                'page_name' => (string) ($integration->page_name ?: 'Page ' . $integration->page_id),
                'ad_account_id' => $integration->selected_ad_account_id ?: $integration->ad_account_id,
                'has_token' => (bool) $this->accessToken($integration),
            ])
            ->values()
            ->all();
    }

    /**
     * Ad accounts visible to the integration's user token. Shape:
     * ['id' => 'act_123', 'account_id' => '123', 'name', 'currency', 'timezone', 'status'].
     */
    public function adAccounts(MetaIntegration $integration): array
    {
        $cacheKey = (int) $integration->id;
        if (isset($this->adAccountCache[$cacheKey])) {
            return $this->adAccountCache[$cacheKey];
        }

        $token = $this->getUserAccessToken($integration) ?: $this->getPageAccessToken($integration);
        $accounts = [];

        if ($token) {
            try {
                $response = $this->graph('get', 'me/adaccounts', [
                    'access_token' => $token,
                    'fields' => 'id,name,account_id,account_status,currency,timezone_name',
                    'limit' => 100,
                ], ['op' => 'ads_list_ad_accounts', 'integration_id' => $integration->id]);

                if ($response->successful()) {
                    $accounts = collect($response->json('data') ?? [])
                        ->map(fn ($account) => [
                            'id' => (string) ($account['id'] ?? ''),
                            'account_id' => (string) ($account['account_id'] ?? preg_replace('/\D+/', '', (string) ($account['id'] ?? ''))),
                            'name' => (string) ($account['name'] ?? ''),
                            'currency' => (string) ($account['currency'] ?? 'INR'),
                            'timezone' => (string) ($account['timezone_name'] ?? ''),
                            // 1 = ACTIVE, 2 = DISABLED, 3 = UNSETTLED, 7 = PENDING_RISK_REVIEW, 8 = PENDING_SETTLEMENT, 9 = IN_GRACE_PERIOD, 100 = PENDING_CLOSURE, 101 = CLOSED, 201 = ANY_ACTIVE, 202 = ANY_CLOSED
                            'status' => (int) ($account['account_status'] ?? 1),
                            'usable' => in_array((int) ($account['account_status'] ?? 1), [1, 9, 201], true),
                        ])
                        ->filter(fn (array $account) => $account['id'] !== '')
                        ->values()
                        ->all();
                }
            } catch (Throwable $e) {
                $accounts = [];
            }
        }

        // Fall back to the account saved at connect time when the live list is empty.
        if ($accounts === [] && $integration->ad_account_id) {
            $accounts = [[
                'id' => 'act_' . preg_replace('/\D+/', '', (string) $integration->ad_account_id),
                'account_id' => preg_replace('/\D+/', '', (string) $integration->ad_account_id),
                'name' => 'Ad account ' . $integration->ad_account_id,
                'currency' => 'INR',
                'timezone' => '',
                'status' => 1,
                'usable' => true,
            ]];
        }

        return $this->adAccountCache[$cacheKey] = $accounts;
    }

    /**
     * What the builder needs to know before a campaign can be published.
     */
    public function readiness(int $organizationId, ?string $whatsappPhone = null): array
    {
        $pages = $this->pageOptions($organizationId);
        $primary = $this->getActiveIntegration($organizationId);
        $accounts = $primary ? $this->adAccounts($primary) : [];

        return [
            'pages' => $pages,
            'accounts' => $accounts,
            'whatsapp_phone' => $whatsappPhone,
            'page' => (bool) $pages,
            'token' => $pages !== [] && collect($pages)->contains(fn (array $page) => $page['has_token']),
            'ad_account' => collect($accounts)->contains(fn (array $account) => $account['usable']),
            'whatsapp' => filled($whatsappPhone),
            'ready' => $pages !== [] && collect($pages)->contains(fn (array $page) => $page['has_token'])
                && collect($accounts)->contains(fn (array $account) => $account['usable']) && filled($whatsappPhone),
        ];
    }

    /* ===================================================================
     |  Publish (campaign → ad set → creative → ad)
     |===================================================================*/

    public function publish(MetaAdCampaign $campaign, ?MetaIntegration $integration = null): MetaAdCampaign
    {
        $integration ??= $campaign->integration ?: $this->getActiveIntegration((int) $campaign->organization_id);

        if (!$integration) {
            return $this->fail($campaign, 'Facebook Page is not connected. Open Integrations → Meta and connect the Page first.');
        }

        $token = $this->accessToken($integration);
        if (!$token) {
            return $this->fail($campaign, 'The Page access token is missing. Reconnect the Facebook Page in Integrations.');
        }

        if (empty($campaign->page_id)) {
            return $this->fail($campaign, 'No Facebook Page selected for this campaign.');
        }

        if (!preg_replace('/\D+/', '', (string) $campaign->ad_account_id)) {
            return $this->fail($campaign, 'No ad account selected for this campaign.');
        }

        $wanted = strtoupper((string) $campaign->publish_mode) === 'ACTIVE' ? 'ACTIVE' : 'PAUSED';
        $adAccount = $campaign->actId();

        $campaign->update([
            'status' => MetaAdCampaign::STATUS_PUBLISHING,
            'last_error' => null,
            'meta_integration_id' => $integration->id,
        ]);

        $ctx = ['campaign_id' => $campaign->id, 'organization_id' => $campaign->organization_id];

        try {
            // 1 ── Campaign container ────────────────────────────────────────
            if (!$campaign->meta_campaign_id) {
                $body = $this->call('post', "{$adAccount}/campaigns", [
                    'name' => $campaign->name,
                    'objective' => $campaign->objective ?: 'OUTCOME_ENGAGEMENT',
                    'status' => 'ACTIVE',
                    'special_ad_categories' => [],
                    'access_token' => $token,
                ], $ctx + ['op' => 'ads_create_campaign']);

                $campaign->update(['meta_campaign_id' => (string) ($body['id'] ?? '')]);
            }

            // 2 ── Ad set (targeting, budget, WhatsApp destination) ───────────
            if (!$campaign->meta_adset_id) {
                $adset = [
                    'name' => $campaign->name . ' · Ad set',
                    'campaign_id' => $campaign->meta_campaign_id,
                    'billing_event' => 'IMPRESSIONS',
                    'destination_type' => 'WHATSAPP',
                    // CONVERSATIONS is the optimization goal every CTWA-capable objective allows.
                    'optimization_goal' => 'CONVERSATIONS',
                    'bid_strategy' => 'LOWEST_COST_WITHOUT_CAP',
                    'status' => $wanted,
                    'targeting' => $this->targetingSpec($campaign),
                    'promoted_object' => array_filter([
                        'page_id' => (string) $campaign->page_id,
                        'whatsapp_phone_number' => $campaign->phoneDigits() ?: null,
                    ], fn ($value) => $value !== null && $value !== ''),
                    'access_token' => $token,
                ];

                $minor = $this->toMinorUnits((float) $campaign->budget_amount, (string) $campaign->currency);
                if ($minor <= 0) {
                    throw new RuntimeException('Budget must be greater than zero.');
                }

                if ($campaign->budget_type === 'lifetime') {
                    $adset['lifetime_budget'] = $minor;
                    $adset['end_time'] = $this->timestamp($campaign->end_date ?: now()->addDays(7), true);
                } else {
                    $adset['daily_budget'] = $minor;
                    if ($campaign->end_date) {
                        $adset['end_time'] = $this->timestamp($campaign->end_date, true);
                    }
                }

                if ($campaign->start_date && $campaign->start_date->isFuture()) {
                    $adset['start_time'] = $this->timestamp($campaign->start_date, false);
                }

                $body = $this->call('post', "{$adAccount}/adsets", $adset, $ctx + ['op' => 'ads_create_adset']);

                $campaign->update(['meta_adset_id' => (string) ($body['id'] ?? '')]);
            }

            // 3 ── Creative (format: image | video | carousel — always a WhatsApp CTA) ──
            if (!$campaign->meta_creative_id) {
                $whatsappLink = $campaign->phoneDigits()
                    ? 'https://wa.me/' . $campaign->phoneDigits()
                    : 'https://api.whatsapp.com/send';

                $story = match ($this->creativeFormat($campaign)) {
                    'video' => ['video_data' => $this->videoData($campaign, $adAccount, $token, $ctx, $whatsappLink)],
                    'carousel' => ['link_data' => $this->carouselLinkData($campaign, $adAccount, $token, $ctx, $whatsappLink)],
                    default => ['link_data' => $this->imageLinkData($campaign, $adAccount, $token, $ctx, $whatsappLink)],
                };

                $creativeBody = [
                    'name' => $campaign->name . ' · Creative',
                    'object_story_spec' => ['page_id' => (string) $campaign->page_id] + $story,
                    'access_token' => $token,
                ];
                // Optional "Advantage+ creative" standard enhancements (brightness / text optimisation applied by Meta)
                if (!empty(is_array($campaign->creative) ? ($campaign->creative['enhancements'] ?? false) : false)) {
                    $creativeBody['degrees_of_freedom_spec'] = ['creative_features_spec' => ['standard_enhancements' => ['enroll_status' => 'OPT_IN']]];
                }

                $body = $this->call('post', "{$adAccount}/adcreatives", $creativeBody, $ctx + ['op' => 'ads_create_creative', 'format' => $this->creativeFormat($campaign)]);

                $campaign->update(['meta_creative_id' => (string) ($body['id'] ?? '')]);
            }

            // 4 ── Ad ─────────────────────────────────────────────────────────
            if (!$campaign->meta_ad_id) {
                $body = $this->call('post', "{$adAccount}/ads", [
                    'name' => $campaign->name . ' · Ad',
                    'adset_id' => $campaign->meta_adset_id,
                    'creative' => ['creative_id' => $campaign->meta_creative_id],
                    'status' => $wanted,
                    'access_token' => $token,
                ], $ctx + ['op' => 'ads_create_ad']);

                $campaign->update([
                    'meta_ad_id' => (string) ($body['id'] ?? ''),
                    'published_at' => now(),
                    'status' => $wanted === 'ACTIVE' ? MetaAdCampaign::STATUS_ACTIVE : MetaAdCampaign::STATUS_PAUSED,
                    'effective_status' => $wanted,
                    'publish_mode' => strtolower($wanted),
                ]);
            }

            // Pull Meta's first verdict (in review / active / rejected).
            return $this->sync($campaign->fresh(), $integration);
        } catch (Throwable $e) {
            return $this->fail($campaign, $e->getMessage());
        }
    }

    /* ===================================================================
     |  Status, metrics, pause/resume
     |===================================================================*/

    /**
     * Refresh effective status + insights for one campaign.
     */
    public function sync(MetaAdCampaign $campaign, ?MetaIntegration $integration = null): MetaAdCampaign
    {
        if (!$campaign->meta_ad_id) {
            return $campaign;
        }

        $integration ??= $campaign->integration ?: $this->getActiveIntegration((int) $campaign->organization_id);
        $token = $integration ? $this->accessToken($integration) : null;

        if (!$token) {
            return $this->fail($campaign, 'Cannot refresh: Page access token missing. Reconnect Facebook in Integrations.', keepStatus: true);
        }

        $ctx = ['campaign_id' => $campaign->id, 'organization_id' => $campaign->organization_id];

        try {
            $ad = $this->graph('get', $campaign->meta_ad_id, [
                'fields' => 'name,status,effective_status,configured_status',
                'access_token' => $token,
            ], $ctx + ['op' => 'ads_read_ad']);

            if ($ad->successful()) {
                $effective = strtoupper((string) ($ad->json('effective_status') ?? ''));
                $campaign->effective_status = $effective !== '' ? $effective : null;

                if (in_array($effective, ['DISAPPROVED', 'WITH_ISSUES'], true)) {
                    // Meta does not return the reason on the ad node; point the user to Ads Manager for it.
                    $campaign->last_error = 'Meta flagged this ad (' . $effective . '). Open it in Ads Manager to see the exact reason and request a review.';
                } elseif ($effective !== '') {
                    $campaign->last_error = null;
                }
            }

            $insights = $this->graph('get', $campaign->meta_ad_id . '/insights', [
                'fields' => 'impressions,clicks,spend,ctr,cpc,actions',
                'access_token' => $token,
            ], $ctx + ['op' => 'ads_insights']);

            if ($insights->successful()) {
                $row = $insights->json('data.0') ?? [];
                $conversations = 0;

                foreach ((array) ($row['actions'] ?? []) as $action) {
                    if (preg_match('/conversation/i', (string) ($action['action_type'] ?? ''))) {
                        $conversations += (int) ($action['value'] ?? 0);
                    }
                }

                $campaign->impressions = (int) ($row['impressions'] ?? 0);
                $campaign->clicks = (int) ($row['clicks'] ?? 0);
                $campaign->spend = (float) ($row['spend'] ?? 0);
                $campaign->conversations = $conversations;
                $campaign->last_synced_at = now();
            }

            $campaign->save();

            return $campaign->fresh();
        } catch (Throwable $e) {
            return $this->fail($campaign, 'Refresh failed: ' . $e->getMessage(), keepStatus: true);
        }
    }

    /**
     * Pause (PAUSED) or resume (ACTIVE) the ad set + ad. The campaign container
     * stays ACTIVE so a resume only has to touch these two.
     */
    public function setStatus(MetaAdCampaign $campaign, string $status, ?MetaIntegration $integration = null): MetaAdCampaign
    {
        $status = strtoupper($status) === 'ACTIVE' ? 'ACTIVE' : 'PAUSED';

        if (!$campaign->meta_ad_id || !$campaign->meta_adset_id) {
            return $this->fail($campaign, 'This campaign has not been published to Meta yet.');
        }

        $integration ??= $campaign->integration ?: $this->getActiveIntegration((int) $campaign->organization_id);
        $token = $integration ? $this->accessToken($integration) : null;

        if (!$token) {
            return $this->fail($campaign, 'Page access token missing. Reconnect Facebook in Integrations.', keepStatus: true);
        }

        $ctx = ['campaign_id' => $campaign->id, 'organization_id' => $campaign->organization_id];

        try {
            $this->call('post', $campaign->meta_adset_id, ['status' => $status, 'access_token' => $token], $ctx + ['op' => 'ads_adset_status']);
            $this->call('post', $campaign->meta_ad_id, ['status' => $status, 'access_token' => $token], $ctx + ['op' => 'ads_ad_status']);

            $campaign->update([
                'status' => $status === 'ACTIVE' ? MetaAdCampaign::STATUS_ACTIVE : MetaAdCampaign::STATUS_PAUSED,
                'effective_status' => $status,
                'publish_mode' => strtolower($status),
                'last_error' => null,
            ]);

            return $campaign->fresh();
        } catch (Throwable $e) {
            return $this->fail($campaign, 'Could not ' . strtolower($status) . ' on Meta: ' . $e->getMessage(), keepStatus: true);
        }
    }

    /* ===================================================================
     |  Helpers
     |===================================================================*/

    /* ===================================================================
     |  Targeting search (interests · cities / regions / pin codes)
     |===================================================================*/

    public const SEARCH_TYPES = ['interest' => 'adinterest', 'location' => 'adgeolocation'];

    /**
     * Meta targeting search for the campaign builder. Uses the user token when the
     * workspace still has one (search is a user-token endpoint), else the Page token.
     * Returns [['value' => id|key, 'label' => name, 'hint' => '…', 'type' => '…']].
     */
    public function search(int $organizationId, string $type, string $query): array
    {
        $metaType = self::SEARCH_TYPES[$type] ?? null;
        if ($metaType === null) {
            throw new RuntimeException('Unknown targeting search type.');
        }

        $integration = $this->getActiveIntegration($organizationId);
        $token = $integration ? ($this->getUserAccessToken($integration) ?: $this->accessToken($integration)) : null;
        if (!$token) {
            throw new RuntimeException('Facebook is not connected to this workspace. Reconnect it under Integrations → Meta.');
        }

        $params = [
            'type' => $metaType,
            'q' => $query,
            'limit' => 12,
            'locale' => 'en_IN',
            'access_token' => $token,
        ];
        if ($type === 'location') {
            $params['location_types'] = '["city","region","zip","country"]';
        }

        $body = $this->call('get', 'search', $params, ['organization_id' => $organizationId, 'op' => 'ads_targeting_search', 'search_type' => $type]);

        return array_values(array_map(
            fn (array $row) => $this->formatSearchResult($type, $row),
            array_filter((array) ($body['data'] ?? []), 'is_array')
        ));
    }

    protected function formatSearchResult(string $type, array $row): array
    {
        if ($type === 'interest') {
            $size = (float) ($row['audience_size_lower_bound'] ?? $row['audience_size'] ?? 0);

            return [
                'value' => (string) ($row['id'] ?? ''),
                'label' => (string) ($row['name'] ?? ''),
                'hint' => $size > 0 ? number_format($size / 1000000, 1) . 'M people' : '',
                'type' => (string) ($row['topic'] ?? 'interest'),
            ];
        }

        $typeLabel = ['city' => 'City', 'region' => 'State / region', 'zip' => 'Pin code', 'country' => 'Country'][(string) ($row['type'] ?? '')] ?? (string) ($row['type'] ?? '');
        $hint = implode(', ', array_filter([(string) ($row['region'] ?? ''), (string) ($row['country'] ?? '')]));

        return [
            'value' => (string) ($row['key'] ?? ''),
            'label' => (string) ($row['name'] ?? ''),
            'hint' => trim($typeLabel . ($hint ? ' · ' . $hint : ''), ' ,'),
            'type' => (string) ($row['type'] ?? ''),
        ];
    }

    protected function targetingSpec(MetaAdCampaign $campaign): array
    {
        $targeting = is_array($campaign->targeting) ? $campaign->targeting : [];
        $countries = array_values(array_unique(array_filter(array_map(
            fn ($country) => strtoupper(trim(substr((string) $country, 0, 2))),
            (array) ($targeting['countries'] ?? [])
        ))));

        // Countries + optional cities / regions / pin codes picked from Meta's location search
        $geo = $countries !== [] ? ['countries' => $countries] : [];
        foreach (['cities', 'regions', 'zips'] as $key) {
            $keys = array_values(array_unique(array_filter(array_map(
                fn ($item) => is_array($item) ? (string) ($item['key'] ?? '') : '',
                (array) ($targeting[$key] ?? [])
            ))));
            if ($keys !== []) {
                $geo[$key] = array_map(fn (string $key) => ['key' => $key], $keys);
            }
        }
        $spec = ['geo_locations' => $geo ?: ['countries' => ['IN']]];

        // Detailed targeting: interests from Meta's search (OR within one segment)
        $interests = array_values(array_filter(array_map(
            fn ($item) => is_array($item) && !empty($item['id']) ? ['id' => (string) $item['id'], 'name' => (string) ($item['name'] ?? '')] : null,
            (array) ($targeting['interests'] ?? [])
        )));
        if ($interests !== []) {
            $spec['flexible_spec'] = [['interests' => $interests]];
        }

        // Platforms (facebook / instagram) and, when chosen, manual placements
        $platforms = array_values(array_intersect((array) ($targeting['platforms'] ?? []), ['facebook', 'instagram']));
        if ($platforms !== []) {
            $spec['publisher_platforms'] = $platforms;
            $spec['device_platforms'] = ['mobile', 'desktop'];
            $placements = (array) ($targeting['placements'] ?? []);
            $facebook = array_values(array_intersect($placements, array_keys(self::FACEBOOK_POSITIONS)));
            $instagram = array_values(array_intersect($placements, array_keys(self::INSTAGRAM_POSITIONS)));
            if (in_array('facebook', $platforms, true) && $facebook !== []) {
                $spec['facebook_positions'] = $facebook;
            }
            if (in_array('instagram', $platforms, true) && $instagram !== []) {
                $spec['instagram_positions'] = $instagram;
            }
        }

        $ageMin = (int) ($targeting['age_min'] ?? 18);
        $ageMax = (int) ($targeting['age_max'] ?? 65);
        $spec['age_min'] = max(13, min(65, $ageMin));
        if ($ageMax < 65) {
            $spec['age_max'] = max($spec['age_min'], $ageMax);
        }

        $genders = array_values(array_unique(array_map('intval', array_filter((array) ($targeting['genders'] ?? [])))));
        if ($genders !== [] && $genders !== [0]) {
            $spec['genders'] = array_values(array_intersect($genders, [1, 2]));
        }

        return $spec;
    }

    /* ===================================================================
     |  Creative specs (image · video · carousel — every CTA opens WhatsApp)
     |===================================================================*/

    public const FORMATS = ['image' => 'Normal (single image)', 'video' => 'Video', 'carousel' => 'Carousel'];

    /** Manual placements (Advantage+ placements = leave both lists empty and only pick platforms). */
    public const FACEBOOK_POSITIONS = ['feed' => 'Facebook Feed', 'marketplace' => 'Facebook Marketplace', 'video_feeds' => 'Facebook Video feeds', 'story' => 'Facebook Stories', 'facebook_reels' => 'Facebook Reels'];

    public const INSTAGRAM_POSITIONS = ['stream' => 'Instagram Feed', 'story' => 'Instagram Stories', 'explore' => 'Instagram Explore', 'reel' => 'Instagram Reels'];

    protected function creativeFormat(MetaAdCampaign $campaign): string
    {
        $creative = is_array($campaign->creative) ? $campaign->creative : [];
        $format = (string) ($creative['format'] ?? 'image');

        return isset(self::FORMATS[$format]) ? $format : 'image';
    }

    /** The button on every format: "Send message" → opens the WhatsApp chat. */
    protected function whatsappCta(): array
    {
        return [
            'type' => 'WHATSAPP_MESSAGE',
            'value' => ['app_destination' => 'WHATSAPP'],
        ];
    }

    /** Welcome screen shown in WhatsApp after the customer taps the ad. */
    protected function welcomeMessageSpec(MetaAdCampaign $campaign): ?array
    {
        $creative = is_array($campaign->creative) ? $campaign->creative : [];
        $greeting = filled($creative['greeting'] ?? null)
            ? trim((string) $creative['greeting'])
            : 'Hi! Thanks for messaging us. Send us a message and we will get back to you shortly.';
        $base = ['type' => 'VISUAL_EDITOR', 'version' => 2, 'landing_screen_type' => 'welcome_message', 'media_type' => 'text'];

        // 1 · Call prompt — a "Call" button on the welcome screen (objective must be OUTCOME_ENGAGEMENT)
        if (!empty($creative['call_prompt'])) {
            return ['landing_screen_type' => 'ctwa_call_prompt'] + $base + [
                'text_format' => [
                    'message' => [
                        'text' => $greeting,
                        'call_prompt_message' => filled($creative['call_prompt_message'] ?? null)
                            ? trim((string) $creative['call_prompt_message'])
                            : 'Prefer to talk? Call us now and we will help you right away.',
                    ],
                ],
            ];
        }

        // 2 · Ice breakers — up to 3 tappable replies shown under the greeting
        $icebreakers = array_values(array_filter(array_map(
            fn ($title) => Str::limit(trim((string) $title), 60, ''),
            array_slice((array) ($creative['icebreakers'] ?? []), 0, 3)
        ), fn ($title) => $title !== ''));

        if ($icebreakers !== []) {
            return $base + [
                'text_format' => [
                    'customer_action_type' => 'ice_breakers',
                    'message' => [
                        'text' => $greeting,
                        'ice_breakers' => array_map(fn (string $title) => ['title' => $title], $icebreakers),
                    ],
                ],
            ];
        }

        // 3 · Pre-filled message (default)
        if (!filled($creative['welcome_message'] ?? null)) {
            return null;
        }

        return $base + [
            'text_format' => [
                'customer_action_type' => 'autofill_message',
                'message' => [
                    'text' => $greeting,
                    'autofill_message' => ['content' => trim((string) $creative['welcome_message'])],
                ],
            ],
        ];
    }

    /**
     * Normal ad: one image, headline, primary text, "Send message" button.
     */
    protected function imageLinkData(MetaAdCampaign $campaign, string $adAccount, string $token, array $ctx, string $whatsappLink): array
    {
        $creative = is_array($campaign->creative) ? $campaign->creative : [];

        $linkData = [
            'message' => trim((string) ($creative['primary_text'] ?? '')),
            'name' => trim((string) ($creative['headline'] ?? '')),
            'link' => $whatsappLink,
            'call_to_action' => $this->whatsappCta(),
        ];

        if (filled($creative['description'] ?? null)) {
            $linkData['description'] = trim((string) $creative['description']);
        }
        if (filled($creative['caption'] ?? null)) {
            $linkData['caption'] = trim((string) $creative['caption']);
        }

        $imageHash = $this->ensureImageHash($campaign, $adAccount, $token, $ctx);
        if ($imageHash) {
            $linkData['image_hash'] = $imageHash;
        } elseif ($this->publicUrl($creative['image_url'] ?? null)) {
            $linkData['picture'] = (string) $creative['image_url'];
        }

        if ($welcome = $this->welcomeMessageSpec($campaign)) {
            $linkData['page_welcome_message'] = $welcome;
        }

        return $linkData;
    }

    /**
     * Video ad: an uploaded (or publicly hosted) MP4/MOV, optional thumbnail,
     * headline as the video title. No `link` on the video CTA — video creatives
     * reject it (error 1815630); the WhatsApp destination comes from
     * call_to_action.value.app_destination.
     */
    protected function videoData(MetaAdCampaign $campaign, string $adAccount, string $token, array $ctx, string $whatsappLink): array
    {
        $creative = is_array($campaign->creative) ? $campaign->creative : [];

        $videoId = $this->ensureVideoId($campaign, $adAccount, $token, $ctx);
        if (!$videoId) {
            throw new RuntimeException('Add a video (upload an MP4/MOV or paste a public video URL) before publishing a video ad.');
        }

        $data = [
            'video_id' => $videoId,
            'message' => trim((string) ($creative['primary_text'] ?? '')),
            'title' => trim((string) ($creative['headline'] ?? '')),
            'call_to_action' => $this->whatsappCta(),
        ];

        if (filled($creative['description'] ?? null)) {
            $data['link_description'] = trim((string) $creative['description']);
        }

        // Optional thumbnail: image_path is uploaded to the image library, image_url is passed through.
        $thumbHash = $this->imageLibraryHash($campaign, $creative['image_path'] ?? null, $adAccount, $token, $ctx, 'thumbnail');
        if ($thumbHash) {
            $data['image_hash'] = $thumbHash;
        } elseif ($this->publicUrl($creative['image_url'] ?? null)) {
            $data['image_url'] = trim((string) $creative['image_url']);
        }

        if ($welcome = $this->welcomeMessageSpec($campaign)) {
            // AdCreativeVideoData takes the welcome screen as a JSON string.
            $data['page_welcome_message'] = json_encode($welcome, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return $data;
    }

    /**
     * Carousel: 2–10 swipeable cards. Every card points at the same WhatsApp
     * chat — a per-card web link would silently turn the ad into a website ad.
     */
    protected function carouselLinkData(MetaAdCampaign $campaign, string $adAccount, string $token, array $ctx, string $whatsappLink): array
    {
        $creative = is_array($campaign->creative) ? $campaign->creative : [];
        $cards = array_slice(array_values(array_filter(
            (array) ($creative['cards'] ?? []),
            fn ($card) => is_array($card)
        )), 0, 10);

        if (count($cards) < 2) {
            throw new RuntimeException('A carousel ad needs at least 2 cards (image + headline each).');
        }

        $children = [];
        foreach ($cards as $index => $card) {
            $child = [
                'link' => $whatsappLink,
                'name' => trim((string) ($card['headline'] ?? '')),
                'description' => trim((string) ($card['description'] ?? '')),
                'call_to_action' => $this->whatsappCta(),
            ];

            $hash = $this->imageLibraryHash($campaign, $card['image_path'] ?? null, $adAccount, $token, $ctx, 'card_' . ($index + 1));
            if ($hash) {
                $child['image_hash'] = $hash;
            } elseif ($this->publicUrl($card['image_url'] ?? null)) {
                $child['picture'] = trim((string) $card['image_url']);
            } else {
                throw new RuntimeException('Carousel card ' . ($index + 1) . ' has no image.');
            }

            $children[] = array_filter($child, fn ($value) => $value !== null && $value !== '');
        }

        $linkData = [
            'message' => trim((string) ($creative['primary_text'] ?? '')),
            'link' => $whatsappLink,
            'child_attachments' => $children,
            'multi_share_optimized' => true,
            'multi_share_end_card' => false,
            'call_to_action' => $this->whatsappCta(),
        ];

        if ($welcome = $this->welcomeMessageSpec($campaign)) {
            $linkData['page_welcome_message'] = $welcome;
        }

        return $linkData;
    }

    protected function publicUrl(mixed $value): bool
    {
        return filled($value) && (bool) preg_match('#^https?://#i', (string) $value);
    }

    /**
     * Image library hash for a stored creative image, cached per slot in
     * creative.image_hashes so a retried publish never re-uploads.
     */
    protected function imageLibraryHash(MetaAdCampaign $campaign, mixed $path, string $adAccount, string $token, array $ctx, string $slot): ?string
    {
        $path = trim((string) (is_string($path) ? $path : ''));
        if ($path === '' || !Storage::disk('public')->exists($path)) {
            return null;
        }

        $creative = is_array($campaign->creative) ? $campaign->creative : [];
        $cache = is_array($creative['image_hashes'] ?? null) ? $creative['image_hashes'] : [];
        $key = $slot . ':' . basename($path);

        if (!empty($cache[$key])) {
            return (string) $cache[$key];
        }

        $hash = $this->uploadImageHash($path, $adAccount, $token, $ctx);
        $cache[$key] = $hash;
        $creative['image_hashes'] = $cache;
        $campaign->update(['creative' => $creative]);

        return $hash;
    }

    /**
     * Meta video id for the creative's video: an uploaded file is pushed to
     * act_{id}/advideos (graph-video host), a public URL is imported by
     * file_url. Cached in creative.video_id.
     */
    protected function ensureVideoId(MetaAdCampaign $campaign, string $adAccount, string $token, array $ctx): ?string
    {
        $creative = is_array($campaign->creative) ? $campaign->creative : [];
        if (!empty($creative['video_id'])) {
            return (string) $creative['video_id'];
        }

        $path = trim((string) ($creative['video_path'] ?? ''));
        $url = trim((string) ($creative['video_url'] ?? ''));
        $endpoint = "https://graph-video.facebook.com/{$this->apiVersion}/{$adAccount}/advideos";

        if ($path !== '' && Storage::disk('public')->exists($path)) {
            $bytes = Storage::disk('public')->get($path);
            $filename = basename($path) ?: 'creative.mp4';
            @set_time_limit(600);
            $started = microtime(true);

            $response = Http::timeout(600)
                ->attach('source', $bytes, $filename)
                ->post($endpoint, ['access_token' => $token]);

            $meta = ['file' => $filename, 'bytes' => strlen($bytes)];
        } elseif ($this->publicUrl($url)) {
            $started = microtime(true);

            $response = Http::timeout(120)->post($endpoint, [
                'file_url' => $url,
                'access_token' => $token,
            ]);

            $meta = ['file_url' => $this->scrubUrl($url)];
        } else {
            return null;
        }

        $body = $response->json();
        $ok = $response->successful() && is_array($body) && !empty($body['id']);

        $this->log($ok ? 'info' : 'error', 'Ad video upload', $ctx + [
            'op' => 'ads_upload_video',
            'url' => $this->scrubUrl($endpoint),
        ] + $meta + [
            'status' => $response->status(),
            'ok' => $ok,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'body' => is_array($body) ? $body : Str::limit((string) $response->body(), 2000),
        ]);

        if (!$ok) {
            throw new RuntimeException('Video upload failed: ' . $this->graphError(is_array($body) ? $body : []));
        }

        $creative['video_id'] = (string) $body['id'];
        $campaign->update(['creative' => $creative]);

        return (string) $body['id'];
    }

    /**
     * Image-library hash of the main creative image (cached in the image_hash column).
     * Only local files are uploaded; remote URLs are passed through `picture` instead.
     */
    protected function ensureImageHash(MetaAdCampaign $campaign, string $adAccount, string $token, array $ctx): ?string
    {
        if ($campaign->image_hash) {
            return (string) $campaign->image_hash;
        }

        $creative = is_array($campaign->creative) ? $campaign->creative : [];
        $path = trim((string) ($creative['image_path'] ?? ''));

        if ($path === '' || !Storage::disk('public')->exists($path)) {
            return null;
        }

        $hash = $this->uploadImageHash($path, $adAccount, $token, $ctx);
        $campaign->update(['image_hash' => $hash]);

        return $hash;
    }

    /**
     * Push one stored image to the ad account's image library and return its hash.
     */
    protected function uploadImageHash(string $path, string $adAccount, string $token, array $ctx): string
    {
        $bytes = Storage::disk('public')->get($path);
        $filename = basename($path) ?: 'creative.png';
        $url = "{$this->baseUrl}/{$this->apiVersion}/{$adAccount}/adimages";
        $started = microtime(true);

        $response = Http::timeout(60)
            ->attach('bytes', $bytes, $filename)
            ->post($url, ['access_token' => $token]);

        $body = $response->json();
        $ok = $response->successful();

        $this->log($ok ? 'info' : 'error', 'Ad image upload', $ctx + [
            'op' => 'ads_upload_image',
            'url' => $this->scrubUrl($url),
            'file' => $filename,
            'bytes' => strlen($bytes),
            'status' => $response->status(),
            'ok' => $ok,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'body' => is_array($body) ? $body : Str::limit((string) $response->body(), 2000),
        ]);

        if (!$ok || !is_array($body)) {
            throw new RuntimeException('Image upload failed: ' . $this->graphError(is_array($body) ? $body : []));
        }

        $images = is_array($body['images'] ?? null) ? $body['images'] : [];
        $first = $images ? reset($images) : null;
        $hash = is_array($first) ? ($first['hash'] ?? null) : null;

        if (!$hash) {
            throw new RuntimeException('Image upload failed: Meta did not return an image hash.');
        }

        return (string) $hash;
    }

    /**
     * Logged Graph call that returns the decoded body or throws with Meta's
     * human readable error (so the campaign row can store it).
     */
    protected function call(string $method, string $endpoint, array $params, array $context): array
    {
        /** @var Response $response */
        $response = $this->graph($method, $endpoint, $params, $context);
        $body = $response->json();

        if (!$response->successful() || !is_array($body) || isset($body['error'])) {
            $message = is_array($body) ? $this->graphError($body) : 'Meta returned an empty response';
            $code = is_array($body) ? ($body['error']['code'] ?? null) : null;

            throw new RuntimeException($code ? "[{$code}] {$message}" : $message);
        }

        return $body;
    }

    protected function fail(MetaAdCampaign $campaign, string $message, bool $keepStatus = false): MetaAdCampaign
    {
        $campaign->last_error = Str::limit(trim($message), 1500);

        if (!$keepStatus || !$campaign->isPublished()) {
            $campaign->status = MetaAdCampaign::STATUS_ERROR;
        }

        $campaign->save();

        return $campaign->fresh();
    }

    /**
     * Meta wants money in minor units of the account currency.
     */
    protected function toMinorUnits(float $amount, string $currency): int
    {
        $zeroDecimal = ['BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];

        return in_array(strtoupper($currency), $zeroDecimal, true)
            ? (int) round($amount)
            : (int) round($amount * 100);
    }

    protected function timestamp(Carbon $date, bool $endOfDay): int
    {
        return $endOfDay ? $date->copy()->endOfDay()->getTimestamp() : $date->copy()->startOfDay()->getTimestamp();
    }
}
