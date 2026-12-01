<?php

namespace App\Services\Integrations;

use App\Models\Integration;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Shared Shopify OAuth mechanics used by both the manual "connect a store"
 * integration flow and the embedded-app install flow, so the two don't
 * drift out of sync (HMAC verification, token exchange, shop lookup).
 */
class ShopifyOAuthClient
{
    protected string $apiVersion = '2024-01';

    public function cleanShopDomain(string $input): ?string
    {
        $input = trim(strtolower($input));
        $input = str_replace(['https://', 'http://', '/'], '', $input);

        if (!str_contains($input, '.myshopify.com')) {
            $input = str_replace('.myshopify.com', '', $input);
            $input = preg_replace('/[^a-z0-9-]/', '', $input);
            if (empty($input)) return null;
            $input = $input . '.myshopify.com';
        }

        if (preg_match('/^[a-z0-9][a-z0-9-]*\.myshopify\.com$/', $input)) {
            return $input;
        }

        return null;
    }

    public function verifyHmac(array $params): bool
    {
        if (!isset($params['hmac'])) return false;

        $hmac = $params['hmac'];
        unset($params['hmac']);
        ksort($params);

        $message = http_build_query($params);
        $calculated = hash_hmac('sha256', $message, config('services.shopify.client_secret'));

        return hash_equals($calculated, $hmac);
    }

    public function buildAuthorizeUrl(string $shop, string $redirectUri, array $scopes, string $state): string
    {
        return "https://{$shop}/admin/oauth/authorize?" . http_build_query([
            'client_id' => config('services.shopify.client_id'),
            'scope' => implode(',', $scopes),
            'redirect_uri' => $redirectUri,
            'state' => $state,
        ]);
    }

    /**
     * @return array{access_token: string, scope: string}|null
     */
    public function exchangeCodeForToken(string $shop, string $code): ?array
    {
        $response = Http::post("https://{$shop}/admin/oauth/access_token", [
            'client_id' => config('services.shopify.client_id'),
            'client_secret' => config('services.shopify.client_secret'),
            'code' => $code,
        ]);

        if (!$response->successful() || !$response->json('access_token')) {
            return null;
        }

        return [
            'access_token' => $response->json('access_token'),
            'scope' => $response->json('scope', ''),
        ];
    }

    /**
     * OAuth 2.0 Token Exchange — swaps a verified App Bridge session token for
     * an offline access token, without a redirect-based OAuth dance. This is
     * the flow Shopify expects for embedded apps that opted into managed
     * installation (`use_legacy_install_flow = false` in shopify.app.toml).
     *
     * @return array{access_token: string, scope: string}|null
     */
    public function exchangeSessionTokenForAccessToken(string $shop, string $sessionToken): ?array
    {
        $response = Http::post("https://{$shop}/admin/oauth/access_token", [
            'client_id' => config('services.shopify.client_id'),
            'client_secret' => config('services.shopify.client_secret'),
            'grant_type' => 'urn:ietf:params:oauth:grant-type:token-exchange',
            'subject_token' => $sessionToken,
            'subject_token_type' => 'urn:ietf:params:oauth:token-type:id_token',
            // Shopify's own namespace for the offline (long-lived) token type —
            // not a standard RFC 8693 urn:ietf: type, which is what triggered
            // "invalid_requested_token_type" from Shopify's OAuth endpoint.
            'requested_token_type' => 'urn:shopify:params:oauth:token-type:offline-access-token',
        ]);

        if (!$response->successful() || !$response->json('access_token')) {
            Log::error('Shopify token exchange rejected', [
                'shop' => $shop,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return null;
        }

        return [
            'access_token' => $response->json('access_token'),
            'scope' => $response->json('scope', ''),
        ];
    }

    public function fetchShopInfo(string $shop, string $accessToken): array
    {
        $response = Http::withHeaders([
            'X-Shopify-Access-Token' => $accessToken,
        ])->get("https://{$shop}/admin/api/{$this->apiVersion}/shop.json");

        return $response->json('shop', []);
    }

    /**
     * Create/update the data-sync Integration row for an owner and register
     * webhooks against it. Shared by the manual "connect a store" flow and
     * the embedded-app install flow so both leave the account in the same
     * synced state from a single OAuth grant.
     */
    public function provisionIntegration(User $owner, string $shop, string $accessToken, string $grantedScopes, array $shopData): Integration
    {
        $integration = Integration::updateOrCreate(
            ['user_id' => $owner->id, 'type' => 'shopify'],
            [
                'name' => 'Shopify - ' . ($shopData['name'] ?? $shop),
                'config' => [
                    'shop_domain' => $shop,
                    'access_token' => $accessToken,
                    'scopes' => $grantedScopes,
                    'shop_name' => $shopData['name'] ?? $shop,
                    'shop_email' => $shopData['email'] ?? null,
                    'shop_owner' => $shopData['shop_owner'] ?? null,
                    'currency' => $shopData['currency'] ?? 'INR',
                    'plan_name' => $shopData['plan_name'] ?? null,
                    'domain' => $shopData['domain'] ?? null,
                    'myshopify_domain' => $shopData['myshopify_domain'] ?? $shop,
                    'connected_at' => now()->toIso8601String(),
                    'sync_orders' => true,
                    'sync_customers' => true,
                    'abandoned_cart' => true,
                    'order_confirmation' => true,
                    'shipping_updates' => true,
                    'cod_verification' => false,
                ],
                'status' => 'active',
                'last_synced_at' => now(),
            ]
        );

        IntegrationFactory::fromIntegration($integration)->registerWebhooks();

        return $integration;
    }
}
