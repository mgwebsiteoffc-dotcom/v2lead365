<?php

namespace App\Services;
use App\Models\MetaIntegration;
use Illuminate\Support\Facades\Log;

use App\Models\Business;
use App\Models\User;
use App\Models\WhatsappAccount;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * WhatsApp Business Account (WABA) integration.
 *
 * Runs right after a Facebook Page is connected (same Facebook login) and from
 * the "Business number" integration tab. Finds the WhatsApp Business numbers
 * the Facebook user manages, registers each number for the Cloud API and
 * subscribes the app to the WABA's webhooks, then stores them as
 * WhatsappAccount rows — the model the webhook controller, inbox and
 * click-to-WhatsApp readiness already use.
 */
class WhatsappBusinessService extends MetaService
{
    public const REQUIRED_SCOPES = ['whatsapp_business_management', 'whatsapp_business_messaging'];

    /** Facebook permissions behind "Facebook Pages & lead forms" (lead sync). */
    public const PAGE_SCOPES = ['pages_show_list', 'leads_retrieval'];

    /** Either one lets Lead365 create and pause ads (Page token / user token). */
    public const ADS_SCOPES = ['pages_manage_ads', 'ads_management'];

    /**
     * Meta Embedded Signup ("Connect with Meta"): one Facebook login for the
     * WhatsApp Business number, the Facebook Pages (lead sync) and ads
     * management. Works without any legacy whatify config file.
     *
     * @return array{enabled: bool, app_id: ?string, config_id: ?string, scopes: string[], version: string}
     */
    // ------------------------------------------------------------------
    // Meta helpers the WhatsApp controller also needs. They live on
    // MetaService; delegate so one dependency serves the whole page.
    // ------------------------------------------------------------------

    public function getActiveIntegration(int $organizationId): ?MetaIntegration
    {
        return app(MetaService::class)->getActiveIntegration($organizationId);
    }

    public function getUserAccessToken(MetaIntegration $integration): ?string
    {
        return app(MetaService::class)->getUserAccessToken($integration);
    }

    public function getLongLivedToken(string $shortToken): ?array
    {
        return app(MetaService::class)->getLongLivedToken($shortToken);
    }

    public function getUserPages(string $accessToken): array
    {
        return app(MetaService::class)->getUserPages($accessToken);
    }

    public function log(string $level, string $message, array $context = []): void
    {
        Log::channel('whatsapp')->log($level, $message, $context);
    }

    public function embeddedSignupConfig(): array
    {
        $appId = config('leadflow.meta.app_id') ?: config('whatify.whatsapp.app_id');
        $configId = config('leadflow.meta.embedded_config_id') ?: config('whatify.whatsapp.config_id');

        return [
            'enabled' => filled($appId) && filled($configId),
            'app_id' => $appId ?: null,
            'config_id' => $configId ?: null,
            'scopes' => array_values(array_filter((array) config('leadflow.meta.embedded_scopes', []))),
            'version' => (string) (config('leadflow.meta.api_version', 'v21.0') ?: 'v21.0'),
        ];
    }

    /**
     * What the Meta app connection unlocks, and which permissions the stored
     * Page login is still missing for each part.
     *
     * @return array<int, array{key: string, title: string, detail: string, all: string[], any: string[], granted: bool, missing: string[]}>
     */
    public function permissionGroups(?string $userToken, ?array $granted = null): array
    {
        if ($granted === null) {
            $granted = [];
            if ($userToken) {
                try {
                    $granted = $this->scopeStatus($userToken)['granted'] ?? [];
                } catch (Throwable $e) {
                    $granted = [];
                }
            }
        }

        $groups = [
            [
                'key' => 'whatsapp',
                'title' => 'WhatsApp Business number',
                'detail' => 'Register the number, receive chats in the inbox and use it for click-to-WhatsApp ads.',
                'all' => self::REQUIRED_SCOPES,
                'any' => [],
            ],
            [
                'key' => 'leads',
                'title' => 'Facebook Pages & lead forms',
                'detail' => 'Read your Pages, subscribe their lead forms to the webhook and sync the leads.',
                'all' => self::PAGE_SCOPES,
                'any' => [],
            ],
            [
                'key' => 'ads',
                'title' => 'Ads management',
                'detail' => 'List ad accounts, publish, pause and report on click-to-WhatsApp campaigns.',
                'all' => [],
                'any' => self::ADS_SCOPES,
            ],
        ];

        foreach ($groups as &$group) {
            $missing = array_values(array_diff($group['all'], $granted));
            if ($group['any'] !== [] && array_intersect($group['any'], $granted) === []) {
                $missing = array_merge($missing, ['one of: ' . implode(' / ', $group['any'])]);
            }
            $group['missing'] = $missing;
            $group['granted'] = $missing === [];
        }
        unset($group);

        return $groups;
    }

    /**
     * Every WhatsApp Business number the Facebook user can manage.
     *
     * @return array<int, array{waba_id: string, waba_name: string, business_id: string, business_name: string, phone_number_id: string, phone_number: string, display_phone_number: string, verified_name: string, quality_rating: string, status: string, code_verification_status: string, messaging_limit: string}>
     */
    public function discoverNumbers(string $userToken): array
    {
        $numbers = [];

        foreach (array_slice($this->discoverWabas($userToken), 0, 10) as $waba) {
            try {
                $response = $this->graph('get', "{$waba['id']}/phone_numbers", [
                    'access_token' => $userToken,
                    'fields' => 'id,display_phone_number,verified_name,quality_rating,status,code_verification_status,messaging_limit,name_status',
                    'limit' => 50,
                ], ['op' => 'waba_phone_numbers', 'waba_id' => $waba['id']]);
            } catch (Throwable $e) {
                $this->log('warning', 'WABA phone numbers request failed', ['waba_id' => $waba['id'], 'exception' => $e->getMessage()]);
                continue;
            }

            if (!$response->successful()) {
                continue;
            }

            foreach ((array) ($response->json('data') ?? []) as $phone) {
                $numbers[] = [
                    'waba_id' => (string) $waba['id'],
                    'waba_name' => (string) $waba['name'],
                    'business_id' => (string) $waba['business_id'],
                    'business_name' => (string) $waba['business_name'],
                    'phone_number_id' => (string) ($phone['id'] ?? ''),
                    'phone_number' => $this->digits((string) ($phone['display_phone_number'] ?? '')),
                    'display_phone_number' => trim((string) ($phone['display_phone_number'] ?? '')),
                    'verified_name' => trim((string) ($phone['verified_name'] ?? '')),
                    'quality_rating' => strtoupper((string) ($phone['quality_rating'] ?? 'UNKNOWN')),
                    'status' => (string) ($phone['status'] ?? ''),
                    'code_verification_status' => (string) ($phone['code_verification_status'] ?? ''),
                    'messaging_limit' => (string) ($phone['messaging_limit'] ?? ''),
                ];
            }
        }

        return array_values(array_filter($numbers, fn (array $number) => $number['phone_number_id'] !== ''));
    }

    /**
     * WABAs reachable from the token: granular scopes name them directly,
     * businesses (owned + client WABAs) add names and business context.
     *
     * @return array<int, array{id: string, name: string, business_id: string, business_name: string}>
     */
    public function discoverWabas(string $userToken): array
    {
        $wabas = [];

        try {
            $debug = $this->graph('get', 'debug_token', ['input_token' => $userToken, 'access_token' => $userToken], ['op' => 'waba_debug_token']);

            foreach ((array) ($debug->json('data.granular_scopes') ?? []) as $scope) {
                if (!in_array($scope['permission'] ?? '', self::REQUIRED_SCOPES, true)) {
                    continue;
                }
                foreach ((array) ($scope['target_ids'] ?? []) as $targetId) {
                    $wabas[(string) $targetId] = ['id' => (string) $targetId, 'name' => '', 'business_id' => '', 'business_name' => ''];
                }
            }
        } catch (Throwable $e) {
            $this->log('warning', 'debug_token failed during WABA discovery', ['exception' => $e->getMessage()]);
        }

        try {
            $businesses = $this->graph('get', 'me/businesses', [
                'access_token' => $userToken,
                'fields' => 'id,name',
                'limit' => 50,
            ], ['op' => 'waba_businesses']);

            foreach ((array) ($businesses->json('data') ?? []) as $business) {
                foreach (['owned_whatsapp_business_accounts', 'client_whatsapp_business_accounts'] as $edge) {
                    try {
                        $list = $this->graph('get', "{$business['id']}/{$edge}", [
                            'access_token' => $userToken,
                            'fields' => 'id,name,account_review_status',
                            'limit' => 50,
                        ], ['op' => 'waba_list', 'business_id' => $business['id'], 'edge' => $edge]);
                    } catch (Throwable $e) {
                        continue;
                    }

                    if (!$list->successful()) {
                        continue;
                    }

                    foreach ((array) ($list->json('data') ?? []) as $waba) {
                        $id = (string) ($waba['id'] ?? '');
                        if ($id === '') {
                            continue;
                        }
                        $wabas[$id] = [
                            'id' => $id,
                            'name' => (string) ($waba['name'] ?? ''),
                            'business_id' => (string) ($business['id'] ?? ''),
                            'business_name' => (string) ($business['name'] ?? ''),
                        ];
                    }
                }
            }
        } catch (Throwable $e) {
            $this->log('warning', 'me/businesses failed during WABA discovery', ['exception' => $e->getMessage()]);
        }

        // Fallback: the direct edge on the user node (works when the businesses
        // list is empty or business_management is not granted).
        if ($wabas === []) {
            try {
                $direct = $this->graph('get', 'me/whatsapp_business_accounts', [
                    'access_token' => $userToken,
                    'fields' => 'id,name',
                    'limit' => 50,
                ], ['op' => 'waba_list_direct']);

                foreach ((array) ($direct->json('data') ?? []) as $waba) {
                    $id = (string) ($waba['id'] ?? '');
                    if ($id !== '') {
                        $wabas[$id] = ['id' => $id, 'name' => (string) ($waba['name'] ?? ''), 'business_id' => '', 'business_name' => ''];
                    }
                }
            } catch (Throwable $e) {
                $this->log('warning', 'me/whatsapp_business_accounts failed during WABA discovery', ['exception' => $e->getMessage()]);
            }
        }

        return array_values($wabas);
    }

    /**
     * Details of one known phone number (Embedded Signup hands us the ids).
     *
     * @return array{waba_id: string, waba_name: string, business_id: string, business_name: string, phone_number_id: string, phone_number: string, display_phone_number: string, verified_name: string, quality_rating: string, status: string, code_verification_status: string, messaging_limit: string}|null
     */
    public function numberDetails(string $userToken, string $wabaId, string $phoneNumberId): ?array
    {
        try {
            $phone = $this->graph('get', $phoneNumberId, [
                'access_token' => $userToken,
                'fields' => 'display_phone_number,verified_name,quality_rating,status,code_verification_status,messaging_limit,name_status',
            ], ['op' => 'waba_phone_details', 'phone_number_id' => $phoneNumberId]);

            if (!$phone->successful()) {
                return null;
            }

            $wabaName = '';
            $businessId = '';
            $businessName = '';

            $waba = $this->graph('get', $wabaId, [
                'access_token' => $userToken,
                'fields' => 'name,owner_business',
            ], ['op' => 'waba_details', 'waba_id' => $wabaId]);

            if ($waba->successful()) {
                $wabaName = (string) ($waba->json('name') ?? '');
                $businessId = (string) ($waba->json('owner_business.id') ?? '');
                $businessName = (string) ($waba->json('owner_business.name') ?? '');
            }

            return [
                'waba_id' => $wabaId,
                'waba_name' => $wabaName,
                'business_id' => $businessId,
                'business_name' => $businessName,
                'phone_number_id' => $phoneNumberId,
                'phone_number' => $this->digits((string) ($phone->json('display_phone_number') ?? '')),
                'display_phone_number' => trim((string) ($phone->json('display_phone_number') ?? '')),
                'verified_name' => trim((string) ($phone->json('verified_name') ?? '')),
                'quality_rating' => strtoupper((string) ($phone->json('quality_rating') ?? 'UNKNOWN')),
                'status' => (string) ($phone->json('status') ?? ''),
                'code_verification_status' => (string) ($phone->json('code_verification_status') ?? ''),
                'messaging_limit' => (string) ($phone->json('messaging_limit') ?? ''),
            ];
        } catch (Throwable $e) {
            $this->log('warning', 'Phone number details request failed', ['phone_number_id' => $phoneNumberId, 'exception' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Exchange the Embedded Signup authorisation code for a user token.
     */
    public function exchangeCodeForToken(string $code): ?string
    {
        try {
            $response = $this->graph('get', 'oauth/access_token', [
                'client_id' => config('whatify.whatsapp.app_id') ?: config('leadflow.meta.app_id'),
                'client_secret' => config('whatify.whatsapp.app_secret') ?: config('leadflow.meta.app_secret'),
                'code' => $code,
            ], ['op' => 'waba_exchange_code']);

            $token = $response->successful() ? $response->json('access_token') : null;

            if (!$token) {
                $response = $this->graph('get', 'oauth/access_token', [
                    'grant_type' => 'fb_exchange_token',
                    'client_id' => config('whatify.whatsapp.app_id') ?: config('leadflow.meta.app_id'),
                    'client_secret' => config('whatify.whatsapp.app_secret') ?: config('leadflow.meta.app_secret'),
                    'fb_exchange_token' => $code,
                ], ['op' => 'waba_exchange_code_longlived']);

                $token = $response->successful() ? $response->json('access_token') : null;
            }

            return $token ? (string) $token : null;
        } catch (Throwable $e) {
            $this->log('error', 'Embedded signup code exchange failed', ['exception' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Which of the required WhatsApp permissions this token actually carries.
     *
     * @return array{granted: string[], missing: string[], has_business_management: bool}
     */
    public function scopeStatus(string $userToken): array
    {
        $granted = [];

        try {
            $debug = $this->graph('get', 'debug_token', ['input_token' => $userToken, 'access_token' => $userToken], ['op' => 'waba_debug_token']);
            $granted = $debug->successful() ? array_map('strval', (array) ($debug->json('data.scopes') ?? [])) : [];
        } catch (Throwable $e) {
            $granted = [];
        }

        return [
            'granted' => $granted,
            'missing' => array_values(array_diff(self::REQUIRED_SCOPES, $granted)),
            'has_business_management' => in_array('business_management', $granted, true),
        ];
    }

    /**
     * Connect every WhatsApp number the Facebook user manages. Used right
     * after "Connect Facebook Page" so the Page and its WhatsApp number are
     * linked in one go. Never throws — the caller shows the summary.
     *
     * @param  string[]  $pageIds  Pages connected in the same login (remembered on the account).
     * @return array{found: int, connected: array<int, string>, pending: array<int, string>, error: ?string, missing_scopes: string[]}
     */
    public function syncFromFacebookLogin(User $user, string $userToken, array $pageIds = []): array
    {
        $summary = ['found' => 0, 'connected' => [], 'pending' => [], 'error' => null, 'missing_scopes' => []];

        try {
            $summary['missing_scopes'] = $this->scopeStatus($userToken)['missing'];
            $numbers = $this->discoverNumbers($userToken);
            $summary['found'] = count($numbers);

            foreach ($numbers as $number) {
                $account = $this->saveNumber($user, $userToken, $number, $pageIds, attempts: 2);

                $label = $number['display_phone_number'] ?: ('+' . $number['phone_number']);
                $key = $account->status === 'connected' ? 'connected' : 'pending';
                $summary[$key][] = $label;
            }
        } catch (Throwable $e) {
            $summary['error'] = $e->getMessage();
            $this->log('error', 'WABA sync from Facebook login failed', ['user_id' => $user->id, 'exception' => get_class($e) . ': ' . $e->getMessage()]);
        }

        return $summary;
    }

    /**
     * Register the number for Cloud API sending, subscribe the app to the
     * WABA webhooks and create/update the WhatsappAccount row.
     */
    public function saveNumber(User $user, string $token, array $number, array $pageIds = [], int $attempts = 3): WhatsappAccount
    {
        $existing = $this->findAccount($user, $number);
        $settings = is_array($existing?->settings) ? $existing->settings : [];

        // Reuse a PIN we set before so a re-sync never rotates the two-step verification code.
        $pin = (string) ($settings['two_step_pin'] ?? random_int(100000, 999999));

        $registered = $this->registerPhoneNumber($token, $number['phone_number_id'], $pin);
        $subscribed = $this->subscribeWaba($token, $number['waba_id'], $attempts);
        $fullyConnected = $registered && $subscribed;

        $phoneDigits = $number['phone_number'] !== '' ? $number['phone_number'] : 'pending_' . $number['phone_number_id'];

        if ($registered) {
            $settings['two_step_pin'] = $pin;
        }
        $settings['waba_name'] = $number['waba_name'];
        $settings['meta_business_id'] = $number['business_id'] ?: null;
        $settings['meta_business_name'] = $number['business_name'] ?: null;
        $settings['meta_phone_status'] = $number['status'];
        $settings['code_verification_status'] = $number['code_verification_status'];
        $settings['messaging_limit'] = $number['messaging_limit'];
        $settings['webhook_subscribed'] = $subscribed;
        $settings['cloud_api_registered'] = $registered;
        $settings['last_meta_check_at'] = now()->toIso8601String();
        if ($pageIds !== []) {
            $settings['meta_page_ids'] = array_values(array_unique(array_merge((array) ($settings['meta_page_ids'] ?? []), $pageIds)));
        }

        $attributes = [
            'phone_number_id' => $number['phone_number_id'],
            'phone_number' => $phoneDigits,
            'waba_id' => $number['waba_id'],
            'business_id_meta' => $number['business_id'] ?: null,
            'display_name' => $number['verified_name'] ?: ($existing?->display_name ?: $number['waba_name']),
            'quality_rating' => $number['quality_rating'] ?: 'UNKNOWN',
            'access_token' => $token,
            // The callback Meta delivers chats to (what the app was subscribed to above).
            'webhook_url' => $subscribed ? url('/api/webhook/whatsapp') : ($existing?->webhook_url),
            'status' => $fullyConnected ? 'connected' : 'pending',
            'connected_at' => $fullyConnected ? now() : ($existing?->connected_at),
            'settings' => $settings,
        ];

        if ($existing) {
            $existing->update($attributes);

            return $existing->fresh();
        }

        return WhatsappAccount::create($attributes + [
            'user_id' => $user->id,
            'business_id' => $this->businessIdFor($user),
            'webhook_secret' => Str::random(32),
        ]);
    }

    /**
     * Re-run registration + webhook subscription for a stored number.
     */
    public function retrySetup(WhatsappAccount $account, ?string $token = null, int $attempts = 3): WhatsappAccount
    {
        $token ??= (string) $account->access_token;

        if ($token === '' || empty($account->phone_number_id) || empty($account->waba_id)) {
            $account->update(['status' => 'pending']);
            return $account->fresh();
        }

        $number = [
            'waba_id' => (string) $account->waba_id,
            'waba_name' => (string) ($account->settings['waba_name'] ?? ''),
            'business_id' => (string) ($account->business_id_meta ?? ''),
            'business_name' => (string) ($account->settings['meta_business_name'] ?? ''),
            'phone_number_id' => (string) $account->phone_number_id,
            'phone_number' => $this->digits((string) $account->phone_number),
            'display_phone_number' => '',
            'verified_name' => (string) ($account->display_name ?? ''),
            'quality_rating' => (string) ($account->quality_rating ?: 'UNKNOWN'),
            'status' => (string) ($account->settings['meta_phone_status'] ?? ''),
            'code_verification_status' => (string) ($account->settings['code_verification_status'] ?? ''),
            'messaging_limit' => (string) ($account->settings['messaging_limit'] ?? ''),
        ];

        $user = $account->user;
        if (!$user) {
            return $account;
        }

        return $this->saveNumber($user, $token, $number, [], $attempts);
    }

    /**
     * The number click-to-WhatsApp ads, tracked links and the webhook should
     * use: the one marked primary, else the most recently connected.
     */
    public function primaryAccount(int $organizationId): ?WhatsappAccount
    {
        $accounts = $this->accountsForOrganization($organizationId);

        // Primary flag first, then live numbers, then the most recently connected one.
        return $accounts
            ->sortByDesc(fn (WhatsappAccount $account) => (!empty($account->settings['is_primary'] ?? null) ? 1e12 : 0)
                + ($account->status !== 'disconnected' ? 1e11 : 0)
                + ($account->connected_at?->getTimestamp() ?? 0)
                + ($account->id / 1e6))
            ->first();
    }

    public function primaryPhone(int $organizationId): ?string
    {
        $account = $this->primaryAccount($organizationId);
        if (!$account) {
            return null;
        }

        $digits = $this->digits((string) ($account->phone_number ?: $account->display_name));

        return strlen($digits) >= 8 ? '+' . $digits : null;
    }

    /**
     * The organisation's WhatsApp numbers (newest first). Databases where the
     * WhatsApp platform tables were never installed simply have none — the
     * click-to-WhatsApp, ads and Meta pages must still render.
     */
    public function accountsForOrganization(int $organizationId)
    {
        try {
            return WhatsappAccount::query()
                ->whereHas('user', fn ($query) => $query->where('organization_id', $organizationId))
                ->where(fn ($query) => $query->whereIn('status', ['connected', 'active', 'pending'])->orWhereNotNull('connected_at'))
                ->orderByDesc('connected_at')
                ->orderByDesc('id')
                ->get();
        } catch (QueryException $e) {
            $this->log('warning', 'whatsapp_accounts is not available on this database', [
                'organization_id' => $organizationId,
                'exception' => $e->getMessage(),
            ]);

            return collect();
        }
    }

    public function setPrimary(WhatsappAccount $account): void
    {
        $user = $account->user;
        if (!$user) {
            return;
        }

        $others = $user->organization_id
            ? $this->accountsForOrganization((int) $user->organization_id)
            : WhatsappAccount::where('user_id', $user->id)->get();

        foreach ($others as $other) {
            $settings = is_array($other->settings) ? $other->settings : [];
            $settings['is_primary'] = $other->id === $account->id;
            $other->update(['settings' => $settings]);
        }
    }

    public function disconnect(WhatsappAccount $account): void
    {
        $settings = is_array($account->settings) ? $account->settings : [];
        unset($settings['is_primary'], $settings['webhook_subscribed'], $settings['cloud_api_registered']);

        $account->update(['status' => 'disconnected', 'settings' => $settings]);
    }

    /**
     * Connect a number from credentials the admin already has (Meta Business
     * Suite → WhatsApp Manager: phone number id + WABA id), using a token
     * pasted in or the one stored from the Facebook Page login.
     */
    public function manuallyConnect(User $user, string $phoneNumber, string $phoneNumberId, string $wabaId, string $displayName, ?string $token): WhatsappAccount
    {
        $token = trim((string) $token) ?: $this->storedUserToken($user);

        if (!$token) {
            throw new RuntimeException('Paste a Facebook access token with whatsapp_business_management (System User token from Business Settings → System Users), or connect a Facebook Page first so the stored login token can be used.');
        }

        // Best effort: pull the real profile so the row carries name / quality / limit.
        $details = $this->numberDetails($token, $wabaId, $phoneNumberId) ?? [];

        $number = [
            'waba_id' => $wabaId,
            'waba_name' => (string) ($details['waba_name'] ?? ''),
            'business_id' => (string) ($details['business_id'] ?? ''),
            'business_name' => (string) ($details['business_name'] ?? ''),
            'phone_number_id' => $phoneNumberId,
            'phone_number' => $this->digits($phoneNumber) ?: (string) ($details['phone_number'] ?? ''),
            'display_phone_number' => (string) ($details['display_phone_number'] ?? ''),
            'verified_name' => trim($displayName) !== '' ? trim($displayName) : (string) ($details['verified_name'] ?? ''),
            'quality_rating' => (string) ($details['quality_rating'] ?? ''),
            'status' => (string) ($details['status'] ?? ''),
            'code_verification_status' => (string) ($details['code_verification_status'] ?? ''),
            'messaging_limit' => (string) ($details['messaging_limit'] ?? ''),
        ];

        return $this->saveNumber($user, $token, $number, [], 2);
    }

    /** User token stored from the most recently connected Facebook Page (may lack WhatsApp scopes). */
    protected function storedUserToken(User $user): ?string
    {
        $organizationId = $user->organization_id ? (int) $user->organization_id : null;
        $integration = $organizationId ? $this->getActiveIntegration($organizationId) : null;

        return $integration ? $this->getUserAccessToken($integration) : null;
    }

    /**
     * WhatsApp business profile of a number (what customers see above the chat).
     *
     * @return array{name: string, phone: string, about: string, address: string, description: string, email: string, vertical: string, websites: string[], picture: ?string, messaging_limit: ?string, quality: ?string}
     */
    public function businessProfile(string $token, string $phoneNumberId): array
    {
        $profile = [
            'name' => '', 'phone' => '', 'about' => '', 'address' => '', 'description' => '', 'email' => '',
            'vertical' => '', 'websites' => [], 'picture' => null, 'messaging_limit' => null, 'quality' => null,
        ];

        try {
            $response = $this->graph('get', "{$phoneNumberId}/whatsapp_business_profile", [
                'access_token' => $token,
                'fields' => 'about,address,description,email,vertical,websites,profile_picture_url,messaging_limit,quality_rating',
            ], ['op' => 'waba_business_profile', 'phone_number_id' => $phoneNumberId]);

            $data = $response->successful() && is_array($response->json()) ? $response->json() : [];

            foreach (['about', 'address', 'description', 'email', 'vertical'] as $field) {
                if (isset($data[$field]) && is_string($data[$field])) {
                    $profile[$field] = $data[$field];
                }
            }

            $profile['websites'] = array_values(array_filter((array) ($data['websites'] ?? []), fn ($site) => is_string($site) && $site !== ''));
            $profile['picture'] = is_string($data['profile_picture_url'] ?? null) ? $data['profile_picture_url'] : null;
            $profile['messaging_limit'] = isset($data['messaging_limit']) ? (string) $data['messaging_limit'] : null;
            $profile['quality'] = isset($data['quality_rating']) ? (string) $data['quality_rating'] : null;

            $number = $this->graph('get', $phoneNumberId, [
                'access_token' => $token,
                'fields' => 'display_phone_number,verified_name',
            ], ['op' => 'waba_phone_details', 'phone_number_id' => $phoneNumberId]);

            if ($number->successful()) {
                $profile['phone'] = (string) ($number->json('display_phone_number') ?? '');
                $profile['name'] = (string) ($number->json('verified_name') ?? '');
            }
        } catch (Throwable $e) {
            $this->log('warning', 'Business profile read failed', ['phone_number_id' => $phoneNumberId, 'exception' => $e->getMessage()]);
        }

        return $profile;
    }

    /**
     * Update the WhatsApp business profile. Meta allows up to 2 websites; the
     * vertical must be one of its fixed values.
     *
     * @return array{success: bool, error: ?string}
     */
    public function updateBusinessProfile(string $token, string $phoneNumberId, array $fields): array
    {
        $params = ['messaging_product' => 'whatsapp'];
        foreach (['address', 'description', 'email', 'vertical'] as $field) {
            if (array_key_exists($field, $fields)) {
                $params[$field] = trim((string) $fields[$field]);
            }
        }
        if (isset($fields['websites'])) {
            $sites = array_values(array_filter(array_map('trim', (array) $fields['websites']), fn ($site) => $site !== ''));
            $params['websites'] = array_slice($sites, 0, 2);
        }

        try {
            $response = $this->graph('post', "{$phoneNumberId}/whatsapp_business_profile", $params + ['access_token' => $token], ['op' => 'waba_business_profile_update', 'phone_number_id' => $phoneNumberId]);
        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }

        $body = $response->json();
        $ok = $response->successful() && !isset($body['error']);

        return ['success' => $ok, 'error' => $ok ? null : $this->graphError(is_array($body) ? $body : [])];
    }

    /* ===================================================================
     |  Meta API steps
     |===================================================================*/

    /**
     * Register the number for Cloud API sending. Without this every send fails
     * with error 133010 ("Account not registered"), even after Embedded Signup.
     */
    public function registerPhoneNumber(string $token, string $phoneNumberId, string $pin): bool
    {
        try {
            $response = $this->graph('post', "{$phoneNumberId}/register", [
                'messaging_product' => 'whatsapp',
                'pin' => $pin,
                'access_token' => $token,
            ], ['op' => 'waba_register_phone', 'phone_number_id' => $phoneNumberId]);

            return $response->successful() && (bool) ($response->json('success') ?? false);
        } catch (Throwable $e) {
            $this->log('warning', 'Phone number register failed', ['phone_number_id' => $phoneNumberId, 'exception' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Subscribe the app to the WABA's webhooks. The on-behalf-of grant from
     * Embedded Signup can lag a few seconds, so retry with a short backoff.
     */
    public function subscribeWaba(string $token, string $wabaId, int $attempts = 3): bool
    {
        for ($attempt = 1; $attempt <= max(1, $attempts); $attempt++) {
            try {
                $response = $this->graph('post', "{$wabaId}/subscribed_apps", ['access_token' => $token], ['op' => 'waba_subscribe_apps', 'waba_id' => $wabaId, 'attempt' => $attempt]);

                if ($response->successful() && (bool) ($response->json('success') ?? false)) {
                    return true;
                }
            } catch (Throwable $e) {
                $this->log('warning', 'WABA subscribe attempt failed', ['waba_id' => $wabaId, 'attempt' => $attempt, 'exception' => $e->getMessage()]);
            }

            if ($attempt < $attempts) {
                sleep(2);
            }
        }

        return false;
    }

    /* ===================================================================
     |  Helpers
     |===================================================================*/

    protected function findAccount(User $user, array $number): ?WhatsappAccount
    {
        $phoneDigits = $number['phone_number'];

        return WhatsappAccount::where('user_id', $user->id)
            ->where(function ($query) use ($number, $phoneDigits) {
                $query->where('phone_number_id', $number['phone_number_id']);
                if ($phoneDigits !== '') {
                    $query->orWhere('phone_number', $phoneDigits);
                }
            })
            ->orderBy('id')
            ->first();
    }

    protected function businessIdFor(User $user): ?int
    {
        try {
            return Business::where('user_id', $user->id)->value('id');
        } catch (Throwable $e) {
            $this->log('warning', 'business lookup for WhatsApp account failed', ['exception' => $e->getMessage()]);

            return null;
        }
    }

    protected function digits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }
}
