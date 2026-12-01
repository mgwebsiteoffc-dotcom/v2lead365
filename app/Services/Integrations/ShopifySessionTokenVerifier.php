<?php

namespace App\Services\Integrations;

/**
 * Verifies the Shopify App Bridge session token (a JWT signed HS256 with
 * the app's client secret). No JWT library is added for this single,
 * narrow HS256 check — see https://shopify.dev/docs/api/app-bridge-library/session-tokens.
 */
class ShopifySessionTokenVerifier
{
    /**
     * @return array<string, mixed>|null The decoded payload, or null if invalid.
     */
    public function verify(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;

        $secret = config('services.shopify.client_secret');
        $expectedSignature = $this->base64UrlEncode(
            hash_hmac('sha256', "{$headerB64}.{$payloadB64}", $secret, true)
        );

        if (!hash_equals($expectedSignature, $signatureB64)) {
            return null;
        }

        $payload = json_decode($this->base64UrlDecode($payloadB64), true);
        if (!is_array($payload)) {
            return null;
        }

        if (($payload['aud'] ?? null) !== config('services.shopify.client_id')) {
            return null;
        }

        if (!isset($payload['exp']) || $payload['exp'] < time()) {
            return null;
        }

        if (isset($payload['nbf']) && $payload['nbf'] > time()) {
            return null;
        }

        // dest / iss look like "https://{shop}.myshopify.com"
        $dest = $payload['dest'] ?? $payload['iss'] ?? null;
        if (!$dest || !preg_match('#^https://([a-z0-9-]+\.myshopify\.com)#i', $dest)) {
            return null;
        }

        return $payload;
    }

    public function shopDomainFromPayload(array $payload): ?string
    {
        $dest = $payload['dest'] ?? $payload['iss'] ?? null;
        if (!$dest || !preg_match('#^https://([a-z0-9-]+\.myshopify\.com)#i', $dest, $matches)) {
            return null;
        }

        return strtolower($matches[1]);
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
