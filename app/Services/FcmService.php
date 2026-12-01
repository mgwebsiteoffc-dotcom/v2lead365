<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class FcmService
{
    protected const TOKEN_CACHE_KEY = 'fcm_access_token';
    protected const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public function isConfigured(): bool
    {
        $path = config('services.fcm.credentials');

        return !empty(config('services.fcm.project_id')) && $path && file_exists($path);
    }

    /**
     * Send a data+notification push to one or more FCM registration tokens.
     * Returns the tokens that FCM reports as invalid/unregistered so callers can deactivate them.
     */
    public function sendToTokens(array $tokens, string $title, string $body, ?array $data = null): array
    {
        $invalidTokens = [];

        if (!$this->isConfigured() || empty($tokens)) {
            return $invalidTokens;
        }

        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            return $invalidTokens;
        }

        $projectId = config('services.fcm.project_id');
        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        // FCM data payload values must all be strings
        $stringData = array_map(fn($v) => is_scalar($v) ? (string) $v : json_encode($v), $data ?? []);

        foreach ($tokens as $token) {
            try {
                $response = \Illuminate\Support\Facades\Http::withToken($accessToken)
                    ->post($url, [
                        'message' => [
                            'token' => $token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'data' => $stringData,
                            'android' => ['priority' => 'high'],
                            'apns' => ['headers' => ['apns-priority' => '10']],
                        ],
                    ]);

                if (!$response->successful()) {
                    $status = $response->json('error.status');
                    if (in_array($status, ['NOT_FOUND', 'UNREGISTERED', 'INVALID_ARGUMENT'])) {
                        $invalidTokens[] = $token;
                    }
                    Log::warning('FCM send failed', ['token' => $token, 'response' => $response->json()]);
                }
            } catch (\Exception $e) {
                Log::error('FCM send exception: ' . $e->getMessage());
            }
        }

        return $invalidTokens;
    }

    protected function getAccessToken(): ?string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);
        if ($cached) {
            return $cached;
        }

        $credentialsPath = config('services.fcm.credentials');
        $credentials = json_decode(file_get_contents($credentialsPath), true);

        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode(json_encode([
            'iss' => $credentials['client_email'],
            'scope' => self::SCOPE,
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now,
        ]));

        $signature = '';
        openssl_sign("{$header}.{$claims}", $signature, $credentials['private_key'], 'SHA256');
        $jwt = "{$header}.{$claims}." . $this->base64UrlEncode($signature);

        $response = \Illuminate\Support\Facades\Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        if (!$response->successful()) {
            Log::error('FCM OAuth token exchange failed: ' . $response->body());
            return null;
        }

        $accessToken = $response->json('access_token');
        Cache::put(self::TOKEN_CACHE_KEY, $accessToken, 3000);

        return $accessToken;
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
