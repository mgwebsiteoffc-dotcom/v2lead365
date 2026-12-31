<?php

namespace App\Services;

use App\Models\MetaIntegration;
use App\Models\Organization;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MetaService
{
    protected string $baseUrl;
    protected string $apiVersion;
    protected string $appId;
    protected string $appSecret;
    protected ?string $loginConfigId;

    /**
     * Human-readable description of the last Graph API failure, if any.
     */
    public ?string $lastError = null;

    public function __construct()
    {
        $this->baseUrl = config('leadflow.meta.base_url', 'https://graph.facebook.com');
        $this->apiVersion = config('leadflow.meta.api_version', 'v27.0');
        $this->appId = config('leadflow.meta.app_id', '');
        $this->appSecret = config('leadflow.meta.app_secret', '');
        $this->loginConfigId = config('leadflow.meta.login_config_id') ?: null;
    }

    /* ===================================================================
     |  Logging + low-level Graph request wrapper
     |  Every call to the Meta Graph API goes through graph() so that the
     |  full request and response (or exception) is written to the "meta"
     |  log channel (storage/logs/meta.log + the main laravel.log).
     * =================================================================== */

    /**
     * Write to the dedicated Meta log channel (falls back to default).
     */
    public function log(string $level, string $message, array $context = []): void
    {
        try {
            Log::channel('meta')->{$level}("[Meta] {$message}", $context);
        } catch (\Throwable $e) {
            Log::{$level}("[Meta] {$message}", $context);
        }
    }

    /**
     * Mask secrets before they hit the log file.
     */
    protected function redact(array $params): array
    {
        $sensitive = ['access_token', 'client_secret', 'fb_exchange_token', 'code', 'appsecret_proof'];

        foreach ($params as $key => $value) {
            if (in_array($key, $sensitive, true) && is_string($value) && $value !== '') {
                $params[$key] = substr($value, 0, 6) . '…' . substr($value, -4) . ' (len ' . strlen($value) . ')';
            }
        }

        return $params;
    }

    /**
     * Mask token fields in a Graph response body before it is logged. A successful
     * oauth/access_token reply carries the user token, so it must never reach the log.
     */
    protected function redactBody(array $body): array
    {
        $secretKeys = ['access_token', 'fb_exchange_token', 'code', 'client_secret', 'appsecret_proof', 'input_token'];

        foreach ($body as $key => $value) {
            if (is_array($value)) {
                $body[$key] = $this->redactBody($value);
            } elseif (in_array($key, $secretKeys, true) && is_string($value) && $value !== '') {
                $body[$key] = '[redacted len ' . strlen($value) . ']';
            }
        }

        return $body;
    }

    /**
     * Strip an inline access_token from a URL (used for pagination "next" links).
     */
    protected function scrubUrl(string $url): string
    {
        return preg_replace('/(access_token=)[^&]+/', '$1***', $url);
    }

    /**
     * Extract a readable error message from a Graph API error response.
     */
    protected function graphError(array $body): string
    {
        return $body['error']['message']
            ?? $body['error']['error_user_msg']
            ?? 'Unknown Graph API error';
    }

    /**
     * Perform a logged Graph API request.
     *
     * @param  string  $method  get|post|delete
     * @param  string  $endpoint  Path relative to the API version, or an absolute URL.
     * @param  array   $params  Query params (GET/DELETE) or body (POST).
     * @param  array   $context Extra key/values to attach to the log lines.
     */
    protected function graph(string $method, string $endpoint, array $params = [], array $context = []): Response
    {
        $method = strtolower($method);
        $url = str_starts_with($endpoint, 'http')
            ? $endpoint
            : "{$this->baseUrl}/{$this->apiVersion}/" . ltrim($endpoint, '/');

        $ref = substr((string) Str::uuid(), 0, 8);
        $startedAt = microtime(true);

        $this->log('info', 'Graph request', array_merge($context, [
            'ref' => $ref,
            'method' => strtoupper($method),
            'url' => $this->scrubUrl($url),
            'params' => $this->redact($params),
        ]));

        try {
            $response = match ($method) {
                'post' => Http::post($url, $params),
                'delete' => Http::delete($url, $params),
                default => Http::get($url, $params),
            };
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            $this->log('error', 'Graph request exception', array_merge($context, [
                'ref' => $ref,
                'url' => $this->scrubUrl($url),
                'exception' => get_class($e) . ': ' . $e->getMessage(),
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]));
            throw $e;
        }

        $body = $response->json();
        $ok = $response->successful();

        if (!$ok) {
            $this->lastError = $this->graphError(is_array($body) ? $body : []);
        }

        $this->log($ok ? 'info' : 'error', 'Graph response', array_merge($context, [
            'ref' => $ref,
            'status' => $response->status(),
            'ok' => $ok,
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'body' => is_array($body) ? $this->redactBody($body) : Str::limit((string) $response->body(), 2000),
        ]));

        return $response;
    }

    /**
     * Get OAuth Login URL
     */
    public function getLoginUrl(string $redirectUri, string $state = ''): string
    {
        $query = [
            'client_id' => $this->appId,
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'scope' => implode(',', array_merge([
                'pages_show_list',
                'pages_read_engagement',
                'leads_retrieval',
                'pages_manage_metadata',
                'pages_manage_ads',
                'ads_read',
                // Needed to enumerate Pages owned by a Business Portfolio
                // (New Pages Experience) when /me/accounts is empty.
                'business_management',
            ], array_values(array_filter((array) config('leadflow.meta.whatsapp_scopes', []))), array_values(array_filter((array) config('leadflow.meta.ads_scopes', []))))),
            'response_type' => 'code',
            // Ask Facebook to echo the granted/declined scopes back on the callback.
            'return_scopes' => 'true',
            // Force the permission screen so the user can (re)select Pages.
            'auth_type' => 'rerequest',
        ];

        // "Facebook Login for Business" apps must pass the configuration id,
        // otherwise the granted token has no Page access and /me/accounts is empty.
        if ($this->loginConfigId) {
            $query['config_id'] = $this->loginConfigId;
        }

        $url = "https://www.facebook.com/{$this->apiVersion}/dialog/oauth?" . http_build_query($query);

        $this->log('info', 'Built OAuth login URL', [
            'redirect_uri' => $redirectUri,
            'scope' => $query['scope'],
            'uses_config_id' => (bool) $this->loginConfigId,
            'app_id_set' => $this->appId !== '',
        ]);

        return $url;
    }

    /**
     * Exchange code for access token
     */
    public function getAccessToken(string $code, string $redirectUri): ?array
    {
        $this->lastError = null;

        try {
            $response = $this->graph('get', 'oauth/access_token', [
                'client_id' => $this->appId,
                'client_secret' => $this->appSecret,
                'redirect_uri' => $redirectUri,
                'code' => $code,
            ], ['op' => 'exchange_code_for_token']);

            return $response->successful() ? $response->json() : null;
        } catch (\Exception $e) {
            $this->lastError = $e->getMessage();
            return null;
        }
    }

    /**
     * Exchange short-lived token for long-lived token
     */
    public function getLongLivedToken(string $shortToken): ?array
    {
        try {
            $response = $this->graph('get', 'oauth/access_token', [
                'grant_type' => 'fb_exchange_token',
                'client_id' => $this->appId,
                'client_secret' => $this->appSecret,
                'fb_exchange_token' => $shortToken,
            ], ['op' => 'exchange_long_lived_token']);

            return $response->successful() ? $response->json() : null;
        } catch (\Exception $e) {
            $this->lastError = $e->getMessage();
            return null;
        }
    }

    /**
     * Get user's pages
     */
    public function getUserPages(string $accessToken): array
    {
        $this->lastError = null;

        try {
            $pages = [];
            $endpoint = 'me/accounts';
            $params = [
                'access_token' => $accessToken,
                'fields' => 'id,name,access_token,category',
                'limit' => 100,
            ];

            do {
                $response = $this->graph('get', $endpoint, $params, ['op' => 'get_user_pages']);
                $body = $response->json() ?? [];

                if (!$response->successful()) {
                    $this->lastError = $this->graphError($body);
                    return [];
                }

                $pages = array_merge($pages, $body['data'] ?? []);

                $endpoint = $body['paging']['next'] ?? null;
                $params = [];
            } while ($endpoint && count($pages) < 500);

            // Pages owned by (or shared with) a Business Portfolio often do not appear in
            // /me/accounts. Always merge them in so Pages from several Business Managers
            // can be picked in one go. De-duplicated by Page id.
            $byId = [];
            foreach ($pages as $page) {
                $byId[$page['id']] = $page;
            }
            foreach ($this->getPagesViaBusinesses($accessToken) as $page) {
                $byId[$page['id']] = array_merge($byId[$page['id']] ?? [], $page);
            }
            $pages = array_values($byId);

            if (empty($pages)) {
                $this->lastError = 'Facebook returned no Pages for this account. '
                    . 'Either no Page was selected on the Facebook permission screen, or the Page '
                    . 'is in a Business Portfolio your account cannot manage. Open the connect flow '
                    . 'again, choose "Opt in to all Pages" (or tick the Page), and make sure you are '
                    . 'an admin of the Page / Business.';
            }

            $this->log('info', 'Resolved user pages', [
                'count' => count($pages),
                'page_ids' => array_column($pages, 'id'),
            ]);

            return $pages;
        } catch (\Exception $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }

    /**
     * Enumerate Pages through the user's Business Portfolios.
     * Handles Pages that never surface in /me/accounts (New Pages Experience,
     * business-owned Pages). Returns the same shape as getUserPages().
     */
    public function getPagesViaBusinesses(string $accessToken): array
    {
        $pages = [];

        try {
            $businesses = [];
            $endpoint = 'me/businesses';
            $params = ['access_token' => $accessToken, 'fields' => 'id,name', 'limit' => 100];

            do {
                $response = $this->graph('get', $endpoint, $params, ['op' => 'get_businesses']);
                if (!$response->successful()) {
                    break;
                }
                $body = $response->json() ?? [];
                $businesses = array_merge($businesses, $body['data'] ?? []);
                $endpoint = $body['paging']['next'] ?? null;
                $params = [];
            } while ($endpoint && count($businesses) < 100);

            $this->log('info', 'Businesses resolved', [
                'count' => count($businesses),
                'business_ids' => array_column($businesses, 'id'),
            ]);

            foreach ($businesses as $business) {
                foreach (['owned_pages', 'client_pages'] as $edge) {
                    $response = $this->graph('get', "{$business['id']}/{$edge}", [
                        'access_token' => $accessToken,
                        'fields' => 'id,name,access_token,category',
                        'limit' => 100,
                    ], ['op' => "get_{$edge}", 'business_id' => $business['id']]);

                    if ($response->successful()) {
                        foreach ($response->json()['data'] ?? [] as $page) {
                            $page['business_name'] = $business['name'] ?? null;
                            $pages[$page['id']] = $page;
                        }
                    }
                }
            }

            // owned_pages/client_pages may omit the Page access token — fetch it directly.
            foreach ($pages as $id => $page) {
                if (!empty($page['access_token'])) {
                    continue;
                }
                $response = $this->graph('get', $id, [
                    'access_token' => $accessToken,
                    'fields' => 'access_token',
                ], ['op' => 'get_page_token', 'page_id' => $id]);

                if ($response->successful() && !empty($response->json()['access_token'])) {
                    $pages[$id]['access_token'] = $response->json()['access_token'];
                }
            }

            // Drop any Page we still have no usable token for.
            $pages = array_values(array_filter($pages, fn ($p) => !empty($p['access_token'])));

            $this->log('info', 'Pages via businesses resolved', [
                'count' => count($pages),
                'page_ids' => array_column($pages, 'id'),
            ]);
        } catch (\Exception $e) {
            // graph() already logged the detail
        }

        return $pages;
    }

    /**
     * Diagnostic: the FB user behind a token + the permissions they granted.
     * Returns ['user' => [...], 'granted' => [...], 'declined' => [...]].
     */
    public function inspectToken(string $accessToken): array
    {
        $result = ['user' => null, 'granted' => [], 'declined' => []];

        try {
            $me = $this->graph('get', 'me', [
                'access_token' => $accessToken,
                'fields' => 'id,name',
            ], ['op' => 'inspect_token_me']);
            if ($me->successful()) {
                $result['user'] = $me->json();
            }

            $perms = $this->graph('get', 'me/permissions', [
                'access_token' => $accessToken,
            ], ['op' => 'inspect_token_permissions']);

            if ($perms->successful()) {
                foreach ($perms->json()['data'] ?? [] as $row) {
                    $bucket = ($row['status'] ?? '') === 'granted' ? 'granted' : 'declined';
                    $result[$bucket][] = $row['permission'] ?? '';
                }
            }
        } catch (\Exception $e) {
            // graph() already logged it
        }

        $this->log('info', 'Token inspection', $result);

        return $result;
    }

    /**
     * Get ad accounts for the user
     */
    public function getAdAccounts(string $accessToken): array
    {
        try {
            $response = $this->graph('get', 'me/adaccounts', [
                'access_token' => $accessToken,
                'fields' => 'id,name,account_id,account_status',
                'limit' => 100,
            ], ['op' => 'get_ad_accounts']);

            return $response->successful() ? ($response->json()['data'] ?? []) : [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get lead forms for a page
     */
    public function getPageLeadForms(string $pageId, string $pageAccessToken): array
    {
        try {
            $response = $this->graph('get', "{$pageId}/leadgen_forms", [
                'access_token' => $pageAccessToken,
                'fields' => 'id,name,status,created_time',
                'limit' => 100,
            ], ['op' => 'get_page_lead_forms', 'page_id' => $pageId]);

            return $response->successful() ? ($response->json()['data'] ?? []) : [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Subscribe page to webhook for leadgen events
     */
    public function subscribePageToWebhook(string $pageId, string $pageAccessToken): bool
    {
        try {
            $response = $this->graph('post', "{$pageId}/subscribed_apps", [
                'subscribed_fields' => 'leadgen',
                'access_token' => $pageAccessToken,
            ], ['op' => 'subscribe_page_webhook', 'page_id' => $pageId]);

            return $response->successful() && ($response->json()['success'] ?? false);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Unsubscribe page from webhook
     */
    public function unsubscribePageFromWebhook(string $pageId, string $pageAccessToken): bool
    {
        try {
            $response = $this->graph('delete', "{$pageId}/subscribed_apps", [
                'access_token' => $pageAccessToken,
            ], ['op' => 'unsubscribe_page_webhook', 'page_id' => $pageId]);

            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get lead data from Meta by lead ID
     */
    public function getLeadData(string $leadId, string $accessToken): ?array
    {
        try {
            $response = $this->graph('get', $leadId, [
                'access_token' => $accessToken,
                'fields' => 'id,created_time,field_data,ad_id,ad_name,adset_id,adset_name,campaign_id,campaign_name,form_id,form_name,is_organic',
            ], ['op' => 'get_lead_data', 'lead_id' => $leadId]);

            return $response->successful() ? $response->json() : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get recent leads for a page (manual sync)
     */
    public function getRecentLeads(string $pageId, string $pageAccessToken, int $limit = 50): array
    {
        try {
            // First get lead forms
            $forms = $this->getPageLeadForms($pageId, $pageAccessToken);
            $allLeads = [];

            foreach ($forms as $form) {
                $response = $this->graph('get', "{$form['id']}/leads", [
                    'access_token' => $pageAccessToken,
                    'fields' => 'id,created_time,field_data,ad_id,ad_name,adset_id,adset_name,campaign_id,campaign_name,form_id',
                    'limit' => $limit,
                ], ['op' => 'get_recent_leads', 'form_id' => $form['id'] ?? null]);

                if ($response->successful()) {
                    $leads = $response->json()['data'] ?? [];
                    foreach ($leads as &$lead) {
                        $lead['form_name'] = $form['name'] ?? 'Unknown Form';
                    }
                    $allLeads = array_merge($allLeads, $leads);
                }
            }

            return $allLeads;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Parse Meta lead field_data into structured data
     */
    public function parseLeadFieldData(array $metaLead): array
    {
        $fieldData = $metaLead['field_data'] ?? [];
        $parsed = [
            'name' => null,
            'phone' => null,
            'email' => null,
            'city' => null,
            'meta_lead_id' => $metaLead['id'] ?? null,
            'source' => 'meta_ad',
            'source_campaign' => $metaLead['campaign_name'] ?? null,
            'source_adset' => $metaLead['adset_name'] ?? null,
            'source_ad' => $metaLead['ad_name'] ?? null,
            'source_form_name' => $metaLead['form_name'] ?? null,
            'custom_fields' => [],
            'meta_data' => [
                'meta_lead_id' => $metaLead['id'] ?? null,
                'campaign_id' => $metaLead['campaign_id'] ?? null,
                'campaign_name' => $metaLead['campaign_name'] ?? null,
                'adset_id' => $metaLead['adset_id'] ?? null,
                'adset_name' => $metaLead['adset_name'] ?? null,
                'ad_id' => $metaLead['ad_id'] ?? null,
                'ad_name' => $metaLead['ad_name'] ?? null,
                'form_id' => $metaLead['form_id'] ?? null,
                'created_time' => $metaLead['created_time'] ?? null,
                'is_organic' => $metaLead['is_organic'] ?? false,
            ],
        ];

        // Map Meta field names to our fields
        $nameFields = ['full_name', 'name', 'first_name', 'last_name'];
        $phoneFields = ['phone_number', 'phone', 'mobile', 'mobile_number', 'contact_number'];
        $emailFields = ['email', 'email_address'];
        $cityFields = ['city', 'location', 'place'];

        $firstName = '';
        $lastName = '';

        foreach ($fieldData as $field) {
            $fieldName = strtolower($field['name'] ?? '');
            $fieldValue = trim($field['values'][0] ?? '');

            if (empty($fieldValue)) continue;

            if (in_array($fieldName, $nameFields)) {
                $parsed['name'] = $fieldValue;
            } elseif ($fieldName === 'first_name') {
                $firstName = $fieldValue;
            } elseif ($fieldName === 'last_name') {
                $lastName = $fieldValue;
            } elseif (in_array($fieldName, $phoneFields)) {
                $parsed['phone'] = $this->cleanPhone($fieldValue);
            } elseif (in_array($fieldName, $emailFields)) {
                $parsed['email'] = $fieldValue;
            } elseif (in_array($fieldName, $cityFields)) {
                $parsed['city'] = $fieldValue;
            } else {
                $parsed['custom_fields'][$fieldName] = $fieldValue;
            }
        }

        // Build name from first + last if full_name not available
        if (empty($parsed['name']) && ($firstName || $lastName)) {
            $parsed['name'] = trim("{$firstName} {$lastName}");
        }

        // Fallback name
        if (empty($parsed['name'])) {
            $parsed['name'] = $parsed['email'] ?? $parsed['phone'] ?? 'Meta Lead';
        }

        // Clean up empty custom_fields
        if (empty($parsed['custom_fields'])) {
            $parsed['custom_fields'] = null;
        }

        return $parsed;
    }

    /**
     * Clean phone number
     */
    protected function cleanPhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9+]/', '', $phone);

        // Remove country code prefixes
        if (str_starts_with($phone, '+91')) {
            $phone = substr($phone, 3);
        } elseif (str_starts_with($phone, '91') && strlen($phone) === 12) {
            $phone = substr($phone, 2);
        } elseif (str_starts_with($phone, '0') && strlen($phone) === 11) {
            $phone = substr($phone, 1);
        }

        return $phone;
    }

    /**
     * Verify webhook callback
     */
    public function verifyWebhook(string $mode, string $token, string $challenge): ?string
    {
        $verifyToken = config('leadflow.meta.verify_token');

        if ($mode === 'subscribe' && $token === $verifyToken) {
            return $challenge;
        }

        return null;
    }

    /**
     * Save integration
     */
    public function saveIntegration(
        int $organizationId,
        string $pageId,
        string $pageName,
        string $userAccessToken,
        string $pageAccessToken,
        ?string $adAccountId = null
    ): MetaIntegration {
        // Pages are independent: connecting one never touches the others.
        $integration = MetaIntegration::updateOrCreate(
            [
                'organization_id' => $organizationId,
                'page_id' => $pageId,
            ],
            [
                'page_name' => $pageName,
                'ad_account_id' => $adAccountId,
                'access_token' => encrypt($userAccessToken),
                'page_access_token' => encrypt($pageAccessToken),
                'token_expires_at' => now()->addDays(60),
                'is_active' => true,
                'last_sync_at' => now(),
            ]
        );

        $this->log('info', 'Integration saved', [
            'organization_id' => $organizationId,
            'integration_id' => $integration->id,
            'page_id' => $pageId,
            'page_name' => $pageName,
            'was_recently_created' => $integration->wasRecentlyCreated,
        ]);

        return $integration;
    }

    /**
     * All connected (active) Pages for an organization.
     */
    public function getActiveIntegrations(int $organizationId): \Illuminate\Database\Eloquent\Collection
    {
        return MetaIntegration::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->orderBy('page_name')
            ->get();
    }

    /**
     * One connected Page of an organization (tenant-safe lookup by integration id).
     */
    public function findIntegration(int $organizationId, int|string $integrationId): ?MetaIntegration
    {
        return MetaIntegration::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->whereKey($integrationId)
            ->first();
    }

    /**
     * Get active integration for organization (first connected Page — legacy single-page callers)
     */
    public function getActiveIntegration(int $organizationId): ?MetaIntegration
    {
        return MetaIntegration::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();
    }

    /**
     * Get decrypted page access token
     */
    public function getPageAccessToken(MetaIntegration $integration): ?string
    {
        try {
            return decrypt($integration->page_access_token);
        } catch (\Exception $e) {
            $this->log('error', 'Failed to decrypt page access token', [
                'integration_id' => $integration->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Get decrypted user access token
     */
    public function getUserAccessToken(MetaIntegration $integration): ?string
    {
        try {
            return decrypt($integration->access_token);
        } catch (\Exception $e) {
            $this->log('error', 'Failed to decrypt user access token', [
                'integration_id' => $integration->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Get leads from a specific form with date range
     */
    public function getFormLeads(
        string $formId,
        string $accessToken,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        int $limit = 500
    ): array {
        $params = [
            'access_token' => $accessToken,
            'fields' => 'id,created_time,field_data,ad_id,ad_name,adset_id,adset_name,campaign_id,campaign_name,form_id,is_organic',
            'limit' => min($limit, 500),
        ];

        // Date filtering using filtering parameter
        if ($dateFrom || $dateTo) {
            $filtering = [];

            if ($dateFrom) {
                $filtering[] = [
                    'field' => 'time_created',
                    'operator' => 'GREATER_THAN',
                    'value' => strtotime($dateFrom),
                ];
            }

            if ($dateTo) {
                $filtering[] = [
                    'field' => 'time_created',
                    'operator' => 'LESS_THAN',
                    'value' => strtotime($dateTo . ' 23:59:59'),
                ];
            }

            $params['filtering'] = json_encode($filtering);
        }

        try {
            $context = ['op' => 'get_form_leads', 'form_id' => $formId, 'date_from' => $dateFrom, 'date_to' => $dateTo];

            $response = $this->graph('get', "{$formId}/leads", $params, $context);

            if (!$response->successful()) {
                return [];
            }

            $data = $response->json();
            $allLeads = $data['data'] ?? [];

            // Handle pagination
            while (!empty($data['paging']['next']) && count($allLeads) < $limit) {
                $response = $this->graph('get', $data['paging']['next'], [], $context + ['paging' => true]);
                if (!$response->successful()) break;

                $data = $response->json();
                $allLeads = array_merge($allLeads, $data['data'] ?? []);
            }

            return $allLeads;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get all lead forms for a page with details
     */
    public function getPageLeadFormsDetailed(string $pageId, string $pageAccessToken): array
    {
        try {
            $response = $this->graph('get', "{$pageId}/leadgen_forms", [
                'access_token' => $pageAccessToken,
                'fields' => 'id,name,status,leads_count,created_time,expired_leads_count,organic_leads_count,locale',
                'limit' => 100,
            ], ['op' => 'get_page_lead_forms_detailed', 'page_id' => $pageId]);

            if ($response->successful()) {
                $forms = $response->json()['data'] ?? [];

                // Sort by created_time desc
                usort($forms, function ($a, $b) {
                    return strtotime($b['created_time'] ?? '0') - strtotime($a['created_time'] ?? '0');
                });

                return $forms;
            }

            return [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get leads count for a form in a date range
     */
    public function getFormLeadsCount(
        string $formId,
        string $accessToken,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): int {
        try {
            $params = [
                'access_token' => $accessToken,
                'summary' => 'true',
                'limit' => 0,
            ];

            if ($dateFrom || $dateTo) {
                $filtering = [];
                if ($dateFrom) {
                    $filtering[] = ['field' => 'time_created', 'operator' => 'GREATER_THAN', 'value' => strtotime($dateFrom)];
                }
                if ($dateTo) {
                    $filtering[] = ['field' => 'time_created', 'operator' => 'LESS_THAN', 'value' => strtotime($dateTo . ' 23:59:59')];
                }
                $params['filtering'] = json_encode($filtering);
            }

            $response = $this->graph('get', "{$formId}/leads", $params, [
                'op' => 'get_form_leads_count',
                'form_id' => $formId,
            ]);

            if ($response->successful()) {
                return $response->json()['summary']['total_count'] ?? 0;
            }

            return 0;
        } catch (\Exception $e) {
            return 0;
        }
    }
}
