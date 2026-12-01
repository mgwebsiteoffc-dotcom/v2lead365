<?php

namespace App\Services;

use App\Models\GoogleAdsIntegration;
use Carbon\Carbon;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Google OAuth 2.0 + Google Ads API (REST) client.
 *
 * Covers: OAuth login/refresh, customer account discovery, lead form assets,
 * lead form submissions (pull sync), lead webhook payload parsing, conversion
 * actions, and Offline Conversion Import (uploadClickConversions).
 */
class GoogleAdsService
{
    public const SCOPES = [
        'https://www.googleapis.com/auth/adwords',
        'openid',
        'email',
    ];

    protected string $clientId;
    protected string $clientSecret;
    protected string $developerToken;
    protected string $baseUrl;
    protected string $apiVersion;

    /**
     * Human-readable description of the last API failure, if any.
     */
    public ?string $lastError = null;

    /**
     * Per-account errors from the last listCustomerAccounts() run.
     *
     * @var string[]
     */
    public array $accountErrors = [];

    /**
     * Accounts that were reachable but filtered out (managers, cancelled, suspended...)
     * from the last listCustomerAccounts() run — used to explain an empty result.
     *
     * @var string[]
     */
    public array $skippedAccounts = [];

    /**
     * Human-readable reason the last listCustomerAccounts() returned nothing usable.
     */
    public function emptyAccountsReason(): string
    {
        // The developer token is still on "Test" access: real accounts are blocked until Google approves Basic access
        if (collect($this->accountErrors)->contains(fn ($e) => str_contains($e, 'only approved for use with test accounts'))) {
            return 'Your Google Ads developer token only has Test access, so Google blocks every real ad account. '
                . 'Apply for Basic access in Google Ads (manager account) > Tools > API Center, then reconnect once it is approved. '
                . 'Accounts that are cancelled/deactivated are skipped automatically.';
        }

        $parts = [];
        if ($this->accountErrors) {
            $parts[] = 'Could not read: ' . implode(' | ', array_unique($this->accountErrors));
        }
        if ($this->skippedAccounts) {
            $parts[] = 'Skipped (not an active client account): ' . implode(', ', array_slice($this->skippedAccounts, 0, 10));
        }
        if (!$parts) {
            $parts[] = 'This Google login has no Google Ads accounts.';
        }

        return implode(' ', $parts)
            . ' Make sure you signed in with the Google user that has access to the MCC / ad account, and that at least one client account is Enabled.';
    }

    public function __construct()
    {
        $this->clientId = (string) config('leadflow.google_ads.client_id', '');
        $this->clientSecret = (string) config('leadflow.google_ads.client_secret', '');
        $this->developerToken = (string) config('leadflow.google_ads.developer_token', '');
        $this->baseUrl = rtrim(config('leadflow.google_ads.base_url', 'https://googleads.googleapis.com'), '/');
        $this->apiVersion = config('leadflow.google_ads.api_version', 'v22');
    }

    public function isConfigured(): bool
    {
        return $this->clientId !== '' && $this->clientSecret !== '' && $this->developerToken !== '';
    }

    /* ===================================================================
     |  Logging
     * =================================================================== */

    public function log(string $level, string $message, array $context = []): void
    {
        try {
            Log::channel('google_ads')->{$level}("[GoogleAds] {$message}", $context);
        } catch (\Throwable $e) {
            Log::{$level}("[GoogleAds] {$message}", $context);
        }
    }

    protected function errorFrom(Response $response): string
    {
        $body = $response->json();

        if (is_array($body)) {
            // Google Ads API: error.message, plus the first detailed error if present
            $detail = $body['error']['details'][0]['errors'][0]['message'] ?? null;
            $msg = $body['error']['message'] ?? ($body['error_description'] ?? ($body['error'] ?? null));
            if (is_array($msg)) $msg = json_encode($msg);
            if ($msg) return trim($msg . ($detail ? " ({$detail})" : ''));
        }

        return 'Google API error (HTTP ' . $response->status() . ')';
    }

    /* ===================================================================
     |  OAuth 2.0
     * =================================================================== */

    public function getLoginUrl(string $redirectUri, string $state): string
    {
        $query = [
            'client_id' => $this->clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(' ', self::SCOPES),
            // offline + consent => Google always returns a refresh_token
            'access_type' => 'offline',
            // select_account forces Google's account chooser even when only one session is signed in;
            // consent ensures a refresh token is returned.
            'prompt' => 'select_account consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ];

        $this->log('info', 'Built OAuth login URL', ['redirect_uri' => $redirectUri]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($query);
    }

    /**
     * Exchange the authorization code for tokens.
     */
    public function exchangeCode(string $code, string $redirectUri): ?array
    {
        $this->lastError = null;

        try {
            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'redirect_uri' => $redirectUri,
                'grant_type' => 'authorization_code',
            ]);

            if (!$response->successful()) {
                $this->lastError = $this->errorFrom($response);
                $this->log('error', 'Code exchange failed', ['status' => $response->status(), 'error' => $this->lastError]);
                return null;
            }

            return $response->json();
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            $this->log('error', 'Code exchange exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function getUserEmail(string $accessToken): ?string
    {
        try {
            $response = Http::withToken($accessToken)->get('https://openidconnect.googleapis.com/v1/userinfo');
            return $response->successful() ? ($response->json('email')) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Return a valid access token, refreshing it when it is about to expire.
     * Flags the integration as "reauth_required" if Google revoked the refresh token.
     */
    public function getAccessToken(GoogleAdsIntegration $integration): ?string
    {
        $this->lastError = null;

        try {
            if ($integration->access_token
                && $integration->token_expires_at
                && $integration->token_expires_at->gt(now()->addMinutes(2))) {
                return decrypt($integration->access_token);
            }

            if (!$integration->refresh_token) {
                $this->markReauth($integration, 'No refresh token stored.');
                return null;
            }

            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => decrypt($integration->refresh_token),
                'grant_type' => 'refresh_token',
            ]);

            if (!$response->successful()) {
                $this->lastError = $this->errorFrom($response);
                $this->log('error', 'Token refresh failed', [
                    'integration_id' => $integration->id,
                    'status' => $response->status(),
                    'error' => $this->lastError,
                ]);

                // invalid_grant = revoked / expired (e.g. app still in "Testing" mode)
                if ($response->json('error') === 'invalid_grant') {
                    $this->markReauth($integration, 'Google access was revoked or expired. Please reconnect.');
                }
                return null;
            }

            $token = $response->json('access_token');

            $integration->update([
                'access_token' => encrypt($token),
                'token_expires_at' => now()->addSeconds((int) $response->json('expires_in', 3600)),
            ]);

            return $token;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            $this->log('error', 'Access token error', ['integration_id' => $integration->id, 'error' => $e->getMessage()]);
            return null;
        }
    }

    protected function markReauth(GoogleAdsIntegration $integration, string $reason): void
    {
        $integration->update(['status' => 'reauth_required', 'last_error' => $reason]);
    }

    /* ===================================================================
     |  Google Ads REST wrapper
     * =================================================================== */

    /**
     * @param  array|null  $body  JSON body (POST) — null for GET
     */
    protected function ads(
        GoogleAdsIntegration $integration,
        string $path,
        ?array $body = null,
        ?string $loginCustomerId = null,
        string $context = ''
    ): ?array {
        $this->lastError = null;

        $token = $this->getAccessToken($integration);
        if (!$token) {
            $this->lastError ??= 'Could not obtain a Google access token.';
            return null;
        }

        $url = "{$this->baseUrl}/{$this->apiVersion}/" . ltrim($path, '/');
        $headers = ['developer-token' => $this->developerToken];
        if ($loginCustomerId) {
            $headers['login-customer-id'] = $this->digits($loginCustomerId);
        }

        $started = microtime(true);

        try {
            $request = Http::withToken($token)->withHeaders($headers)->acceptJson()->timeout(60);
            $response = $body === null ? $request->get($url) : $request->post($url, $body);
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            $this->log('error', 'Ads API exception', ['op' => $context, 'url' => $url, 'error' => $e->getMessage()]);
            return null;
        }

        $this->log($response->successful() ? 'info' : 'error', 'Ads API response', [
            'op' => $context,
            'url' => $url,
            'status' => $response->status(),
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'body' => $response->successful() ? null : Str::limit($response->body(), 2000),
        ]);

        if (!$response->successful()) {
            $this->lastError = $this->errorFrom($response);
            return null;
        }

        return $response->json() ?? [];
    }

    /**
     * Run a GAQL query and return every result row (follows pagination).
     */
    public function query(
        GoogleAdsIntegration $integration,
        string $customerId,
        string $gaql,
        ?string $loginCustomerId = null
    ): ?array {
        $customerId = $this->digits($customerId);
        $rows = [];
        $pageToken = null;

        do {
            $payload = ['query' => $gaql];
            if ($pageToken) $payload['pageToken'] = $pageToken;

            $data = $this->ads($integration, "customers/{$customerId}/googleAds:search", $payload, $loginCustomerId, 'gaql');
            if ($data === null) return null;

            foreach ($data['results'] ?? [] as $row) $rows[] = $row;
            $pageToken = $data['nextPageToken'] ?? null;
        } while ($pageToken);

        return $rows;
    }

    public function digits(string $value): string
    {
        return preg_replace('/\D/', '', $value);
    }

    public function formatCustomerId(string $id): string
    {
        $id = $this->digits($id);
        return strlen($id) === 10 ? substr($id, 0, 3) . '-' . substr($id, 3, 3) . '-' . substr($id, 6) : $id;
    }

    /* ===================================================================
     |  Assets Sync: customer accounts
     * =================================================================== */

    /**
     * Every customer account the signed-in Google user can reach, including
     * the client accounts underneath any manager (MCC) account.
     *
     * @return array<int, array{id:string,name:string,manager:bool,status:string,currency:?string,time_zone:?string,login_customer_id:?string}>|null
     */
    public function listCustomerAccounts(GoogleAdsIntegration $integration): ?array
    {
        $data = $this->ads($integration, 'customers:listAccessibleCustomers', null, null, 'list_accessible_customers');
        if ($data === null) return null;

        $accounts = [];
        $this->accountErrors = [];
        $this->skippedAccounts = [];

        foreach ($data['resourceNames'] ?? [] as $resource) {
            $id = $this->digits(Str::after($resource, 'customers/'));
            if ($id === '') continue;

            $info = $this->query(
                $integration,
                $id,
                'SELECT customer.id, customer.descriptive_name, customer.manager, customer.status, customer.currency_code, customer.time_zone FROM customer LIMIT 1'
            );

            // Cancelled / inaccessible accounts error out — skip them, but remember why
            if (empty($info[0]['customer'])) {
                if ($info === null && $this->lastError) {
                    $this->accountErrors[] = $this->formatCustomerId($id) . ': ' . $this->lastError;
                }
                continue;
            }

            $c = $info[0]['customer'];
            $isManager = (bool) ($c['manager'] ?? false);

            $accounts[$id] = [
                'id' => $id,
                'name' => $c['descriptiveName'] ?? ('Account ' . $this->formatCustomerId($id)),
                'manager' => $isManager,
                'status' => $c['status'] ?? 'UNKNOWN',
                'currency' => $c['currencyCode'] ?? null,
                'time_zone' => $c['timeZone'] ?? null,
                'login_customer_id' => null,
            ];

            if ($isManager) {
                $clients = $this->query(
                    $integration,
                    $id,
                    'SELECT customer_client.id, customer_client.descriptive_name, customer_client.manager, customer_client.status, customer_client.currency_code, customer_client.time_zone FROM customer_client WHERE customer_client.level <= 10',
                    $id
                );

                if ($clients === null && $this->lastError) {
                    $this->accountErrors[] = 'Client accounts of ' . $this->formatCustomerId($id) . ': ' . $this->lastError;
                }

                foreach ($clients ?? [] as $row) {
                    $cc = $row['customerClient'] ?? [];
                    $cid = $this->digits((string) ($cc['id'] ?? ''));
                    if ($cid === '' || isset($accounts[$cid]) && !$accounts[$cid]['manager']) continue;

                    $accounts[$cid] = [
                        'id' => $cid,
                        'name' => $cc['descriptiveName'] ?? ('Account ' . $this->formatCustomerId($cid)),
                        'manager' => (bool) ($cc['manager'] ?? false),
                        'status' => $cc['status'] ?? 'UNKNOWN',
                        'currency' => $cc['currencyCode'] ?? null,
                        'time_zone' => $cc['timeZone'] ?? null,
                        'login_customer_id' => $id, // must be sent as login-customer-id header
                    ];
                }
            }
        }

        // Only enabled, non-manager accounts can own lead forms / conversions
        $usable = array_values(array_filter(
            $accounts,
            fn ($a) => !$a['manager'] && in_array($a['status'], ['ENABLED', 'UNKNOWN'], true)
        ));

        foreach ($accounts as $a) {
            if (!in_array($a, $usable, true)) {
                $this->skippedAccounts[] = $this->formatCustomerId($a['id']) . ' (' . ($a['manager'] ? 'manager' : $a['status']) . ')';
            }
        }

        return $usable;
    }

    /* ===================================================================
     |  Assets Sync: lead form assets
     * =================================================================== */

    public function getLeadFormAssets(GoogleAdsIntegration $integration): ?array
    {
        if (!$integration->customer_id) return [];

        $rows = $this->query(
            $integration,
            $integration->customer_id,
            "SELECT asset.id, asset.name, asset.lead_form_asset.business_name, asset.lead_form_asset.headline, asset.lead_form_asset.description FROM asset WHERE asset.type = 'LEAD_FORM'",
            $integration->login_customer_id
        );

        if ($rows === null) return null;

        $forms = [];
        foreach ($rows as $row) {
            $asset = $row['asset'] ?? [];
            $lf = $asset['leadFormAsset'] ?? [];
            $id = (string) ($asset['id'] ?? '');
            if ($id === '') continue;

            $forms[] = [
                'id' => $id,
                'name' => $asset['name'] ?? ($lf['headline'] ?? "Lead form {$id}"),
                'business_name' => $lf['businessName'] ?? null,
                'headline' => $lf['headline'] ?? null,
                'description' => $lf['description'] ?? null,
            ];
        }

        return $forms;
    }

    public function getCampaignNames(GoogleAdsIntegration $integration): array
    {
        if (!$integration->customer_id) return [];

        $rows = $this->query(
            $integration,
            $integration->customer_id,
            'SELECT campaign.id, campaign.name FROM campaign',
            $integration->login_customer_id
        ) ?? [];

        $map = [];
        foreach ($rows as $row) {
            $map[(string) ($row['campaign']['id'] ?? '')] = $row['campaign']['name'] ?? null;
        }

        return $map;
    }

    /* ===================================================================
     |  Lead capture: pull sync (backfill / safety net for the webhook)
     * =================================================================== */

    /**
     * Lead form submissions via the Google Ads API. Returned in the same
     * shape parseWebhookLead() produces so both paths share one importer.
     */
    public function getLeadFormSubmissions(GoogleAdsIntegration $integration, ?Carbon $from = null, ?Carbon $to = null): ?array
    {
        if (!$integration->customer_id) return [];

        $rows = $this->query(
            $integration,
            $integration->customer_id,
            'SELECT lead_form_submission_data.id, lead_form_submission_data.asset, lead_form_submission_data.campaign, lead_form_submission_data.ad_group, lead_form_submission_data.gclid, lead_form_submission_data.submission_date_time, lead_form_submission_data.lead_form_submission_fields, lead_form_submission_data.custom_lead_form_submission_fields FROM lead_form_submission_data',
            $integration->login_customer_id
        );

        if ($rows === null) return null;

        $campaigns = $this->getCampaignNames($integration);
        $leads = [];

        foreach ($rows as $row) {
            $d = $row['leadFormSubmissionData'] ?? [];
            if (empty($d['id'])) continue;

            // "2026-10-05 14:03:22+05:30"
            $submitted = !empty($d['submissionDateTime']) ? Carbon::parse($d['submissionDateTime']) : null;
            if ($submitted && $from && $submitted->lt($from)) continue;
            if ($submitted && $to && $submitted->gt($to)) continue;

            $columns = [];
            foreach ($d['leadFormSubmissionFields'] ?? [] as $f) {
                $columns[] = ['column_id' => $f['fieldType'] ?? '', 'column_name' => $f['fieldType'] ?? '', 'string_value' => $f['fieldValue'] ?? ''];
            }
            foreach ($d['customLeadFormSubmissionFields'] ?? [] as $f) {
                $columns[] = ['column_id' => 'CUSTOM', 'column_name' => $f['questionText'] ?? 'custom', 'string_value' => $f['fieldValue'] ?? ''];
            }

            $campaignId = Str::afterLast($d['campaign'] ?? '', '/');

            $leads[] = [
                'lead_id' => $d['id'],
                'form_id' => Str::afterLast($d['asset'] ?? '', '/'),
                'campaign_id' => $campaignId,
                'campaign_name' => $campaigns[$campaignId] ?? null,
                'adgroup_id' => Str::afterLast($d['adGroup'] ?? '', '/'),
                'gcl_id' => $d['gclid'] ?? null,
                'submitted_at' => $submitted?->toIso8601String(),
                'user_column_data' => $columns,
                'is_test' => false,
            ];
        }

        return $leads;
    }

    /* ===================================================================
     |  Lead capture: payload parsing (webhook + pull)
     * =================================================================== */

    /**
     * Convert a Google lead (webhook JSON or submission row) into CRM lead data.
     */
    public function parseLeadPayload(array $payload, ?GoogleAdsIntegration $integration = null): array
    {
        $firstName = $lastName = '';
        $parsed = [
            'name' => null,
            'phone' => null,
            'email' => null,
            'city' => null,
            'state' => null,
            'google_lead_id' => (string) ($payload['lead_id'] ?? ''),
            'gclid' => $payload['gcl_id'] ?? $payload['gclid'] ?? null,
            'source' => 'google_ad',
            'source_campaign' => $payload['campaign_name'] ?? (!empty($payload['campaign_id']) ? 'Campaign ' . $payload['campaign_id'] : null),
            'source_adset' => !empty($payload['adgroup_id']) ? 'Ad group ' . $payload['adgroup_id'] : null,
            'source_ad' => !empty($payload['creative_id']) ? 'Creative ' . $payload['creative_id'] : null,
            'source_form_name' => $integration?->getFormName($payload['form_id'] ?? null)
                ?? (!empty($payload['form_id']) ? 'Google form ' . $payload['form_id'] : 'Google Lead Form'),
            'utm_source' => 'google',
            'utm_medium' => 'cpc',
            'custom_fields' => [],
            'meta_data' => [
                'google_lead_id' => $payload['lead_id'] ?? null,
                'form_id' => $payload['form_id'] ?? null,
                'campaign_id' => $payload['campaign_id'] ?? null,
                'adgroup_id' => $payload['adgroup_id'] ?? null,
                'creative_id' => $payload['creative_id'] ?? null,
                'gclid' => $payload['gcl_id'] ?? $payload['gclid'] ?? null,
                'submitted_at' => $payload['submitted_at'] ?? null,
                'api_version' => $payload['api_version'] ?? null,
            ],
        ];

        foreach ($payload['user_column_data'] ?? [] as $col) {
            $id = strtoupper((string) ($col['column_id'] ?? ''));
            $label = (string) ($col['column_name'] ?? $id);
            $value = trim((string) ($col['string_value'] ?? ''));
            if ($value === '') continue;

            switch ($id) {
                case 'FULL_NAME':
                    $parsed['name'] = $value;
                    break;
                case 'FIRST_NAME':
                    $firstName = $value;
                    break;
                case 'LAST_NAME':
                    $lastName = $value;
                    break;
                case 'EMAIL':
                case 'WORK_EMAIL':
                    $parsed['email'] ??= $value;
                    break;
                case 'PHONE_NUMBER':
                case 'WORK_PHONE':
                    $parsed['phone'] ??= $this->cleanPhone($value);
                    break;
                case 'CITY':
                    $parsed['city'] = $value;
                    break;
                case 'REGION':
                    $parsed['state'] = $value;
                    break;
                default:
                    $key = Str::snake(Str::limit($label, 60, ''));
                    $parsed['custom_fields'][$key ?: strtolower($id)] = $value;
            }
        }

        if (empty($parsed['name']) && ($firstName || $lastName)) {
            $parsed['name'] = trim("{$firstName} {$lastName}");
        }
        if (empty($parsed['name'])) {
            $parsed['name'] = $parsed['email'] ?? $parsed['phone'] ?? 'Google Lead';
        }
        if (empty($parsed['custom_fields'])) {
            $parsed['custom_fields'] = null;
        }

        return $parsed;
    }

    protected function cleanPhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9+]/', '', $phone);

        if (str_starts_with($phone, '+91')) {
            $phone = substr($phone, 3);
        } elseif (str_starts_with($phone, '91') && strlen($phone) === 12) {
            $phone = substr($phone, 2);
        } elseif (str_starts_with($phone, '0') && strlen($phone) === 11) {
            $phone = substr($phone, 1);
        }

        return $phone;
    }

    /* ===================================================================
     |  Server-side optimization: conversion actions + Offline Conversion Import
     * =================================================================== */

    /**
     * Conversion actions that accept click-conversion uploads (UPLOAD_CLICKS).
     */
    public function getConversionActions(GoogleAdsIntegration $integration): ?array
    {
        if (!$integration->customer_id) return [];

        $rows = $this->query(
            $integration,
            $integration->customer_id,
            "SELECT conversion_action.id, conversion_action.name, conversion_action.resource_name, conversion_action.type, conversion_action.status, conversion_action.category FROM conversion_action WHERE conversion_action.status = 'ENABLED' AND conversion_action.type = 'UPLOAD_CLICKS'",
            $integration->login_customer_id
        );

        if ($rows === null) return null;

        return array_map(fn ($r) => [
            'id' => (string) ($r['conversionAction']['id'] ?? ''),
            'name' => $r['conversionAction']['name'] ?? '',
            'resource_name' => $r['conversionAction']['resourceName'] ?? '',
            'category' => $r['conversionAction']['category'] ?? null,
        ], $rows);
    }

    /**
     * Create an UPLOAD_CLICKS conversion action in the connected Google Ads account.
     */
    public function createConversionAction(GoogleAdsIntegration $integration, string $name, string $category = 'QUALIFIED_LEAD'): ?array
    {
        $customerId = $this->digits((string) $integration->customer_id);

        $data = $this->ads($integration, "customers/{$customerId}/conversionActions:mutate", [
            'operations' => [[
                'create' => [
                    'name' => $name,
                    'type' => 'UPLOAD_CLICKS',
                    'category' => $category,
                    'status' => 'ENABLED',
                    'countingType' => 'ONE_PER_CLICK',
                    'valueSettings' => ['defaultValue' => 1, 'defaultCurrencyCode' => $integration->currency_code ?: 'INR', 'alwaysUseDefaultValue' => false],
                ],
            ]],
        ], $integration->login_customer_id, 'create_conversion_action');

        $resource = $data['results'][0]['resourceName'] ?? null;
        if (!$resource) return null;

        return ['id' => Str::afterLast($resource, '/'), 'name' => $name, 'resource_name' => $resource, 'category' => $category];
    }

    /**
     * Upload one click conversion. Returns ['success' => bool, 'message' => string, 'response' => array].
     *
     * The gclid must belong to the connected customer account, and the
     * conversion must be uploaded within 90 days of the click.
     */
    public function uploadClickConversion(
        GoogleAdsIntegration $integration,
        string $conversionActionResource,
        string $gclid,
        Carbon $conversionTime,
        ?float $value = null,
        ?string $currency = null,
        ?string $orderId = null,
        bool $validateOnly = false
    ): array {
        $customerId = $this->digits((string) $integration->customer_id);

        $tz = $integration->time_zone ?: config('app.timezone', 'UTC');
        $conversion = [
            'gclid' => $gclid,
            'conversionAction' => $conversionActionResource,
            // "yyyy-mm-dd hh:mm:ss+|-hh:mm" in the account's time zone
            'conversionDateTime' => $conversionTime->copy()->setTimezone($tz)->format('Y-m-d H:i:sP'),
        ];

        if ($value !== null && $value > 0) {
            $conversion['conversionValue'] = round($value, 2);
            $conversion['currencyCode'] = $currency ?: ($integration->currency_code ?: 'INR');
        }
        if ($orderId) {
            $conversion['orderId'] = $orderId; // de-duplicates re-uploads
        }

        $data = $this->ads($integration, "customers/{$customerId}:uploadClickConversions", [
            'conversions' => [$conversion],
            'partialFailure' => true,
            'validateOnly' => $validateOnly,
        ], $integration->login_customer_id, 'upload_click_conversion');

        if ($data === null) {
            return ['success' => false, 'message' => $this->lastError ?? 'Upload failed', 'response' => []];
        }

        // With partialFailure=true HTTP 200 can still carry a per-row error
        if (!empty($data['partialFailureError'])) {
            $msg = $data['partialFailureError']['message'] ?? 'Partial failure';
            $detail = $data['partialFailureError']['details'][0]['errors'][0]['message'] ?? null;
            return ['success' => false, 'message' => trim($msg . ($detail ? " ({$detail})" : '')), 'response' => $data];
        }

        return ['success' => true, 'message' => 'Conversion uploaded', 'response' => $data];
    }
}
