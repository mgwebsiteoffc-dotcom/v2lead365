<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatifyService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(
            config('leadflow.whatsapp.whatify_base_url', 'https://whatify.in/api/v1/external'),
            '/'
        );
    }

    /**
     * List message templates available to this API key. Each template includes
     * its raw `body`/`header` text with numbered placeholders ({{1}}, {{2}}, ...)
     * so callers can work out how many params a template needs.
     *
     * @return array{success: bool, templates: array, message: ?string}
     */
    public function listTemplates(string $apiKey, ?string $status = null, ?string $category = null): array
    {
        try {
            $response = Http::withHeaders(['X-API-Key' => $apiKey])
                ->timeout(15)
                ->get($this->baseUrl . '/templates', array_filter([
                    'status' => $status,
                    'category' => $category,
                ]));

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'templates' => [],
                    'message' => $this->errorMessage($response),
                ];
            }

            $data = $response->json();
            $templates = $data['templates'] ?? (is_array($data) ? $data : []);

            return [
                'success' => true,
                'templates' => $templates,
                'message' => null,
            ];
        } catch (Throwable $e) {
            Log::error('Whatify listTemplates exception', ['message' => $e->getMessage()]);

            return [
                'success' => false,
                'templates' => [],
                'message' => 'Connection error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Send an approved template message to a phone number.
     *
     * body_params/header_params are positional: index 0 fills {{1}}, index 1
     * fills {{2}}, etc. header_params only applies to templates with a TEXT
     * header placeholder — button variables are not supported by this API.
     *
     * @return array{success: bool, message: ?string, data: ?array}
     */
    public function sendTemplate(
        string $apiKey,
        string $phone,
        string $templateName,
        array $bodyParams = [],
        array $headerParams = []
    ): array {
        try {
            $response = Http::withHeaders(['X-API-Key' => $apiKey])
                ->timeout(15)
                ->post($this->baseUrl . '/send-template', array_filter([
                    'phone' => $phone,
                    'template_name' => $templateName,
                    'body_params' => $bodyParams,
                    'header_params' => $headerParams,
                ], fn ($value) => $value !== null));

            $body = $response->json() ?? [];
            $success = $response->successful() && ($body['success'] ?? true);

            if (!$success) {
                Log::warning('Whatify sendTemplate rejected', [
                    'phone' => $phone,
                    'template' => $templateName,
                    'status' => $response->status(),
                    'body' => $body,
                ]);

                return [
                    'success' => false,
                    'message' => $this->errorMessage($response),
                    'data' => $body,
                ];
            }

            $message = 'Template sent successfully.';
            if (!empty($body['message_id'])) {
                $message .= " (message #{$body['message_id']}, status: " . ($body['status'] ?? 'queued') . ')';
            }

            return [
                'success' => true,
                'message' => $message,
                'data' => $body,
            ];
        } catch (Throwable $e) {
            Log::error('Whatify sendTemplate exception', [
                'phone' => $phone,
                'template' => $templateName,
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
                'data' => null,
            ];
        }
    }

    /**
     * Verify the API key works via Whatify's dedicated ping endpoint.
     *
     * @return array{success: bool, message: string}
     */
    public function testConnection(string $apiKey): array
    {
        try {
            $response = Http::withHeaders(['X-API-Key' => $apiKey])
                ->timeout(15)
                ->get($this->baseUrl . '/ping');

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'message' => '❌ Connection failed: ' . $this->errorMessage($response),
                ];
            }

            return [
                'success' => true,
                'message' => '✅ Connected successfully! Your Whatify API key is valid.',
            ];
        } catch (Throwable $e) {
            Log::error('Whatify testConnection exception', ['message' => $e->getMessage()]);

            return [
                'success' => false,
                'message' => '❌ Connection failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get the org's Whatify wallet balance (used to warn before sends fail with
     * a 422 "insufficient balance" error).
     *
     * @return array{success: bool, balance: ?float, message: ?string}
     */
    public function getBalance(string $apiKey): array
    {
        try {
            $response = Http::withHeaders(['X-API-Key' => $apiKey])
                ->timeout(15)
                ->get($this->baseUrl . '/wallet/balance');

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'balance' => null,
                    'message' => $this->errorMessage($response),
                ];
            }

            $body = $response->json() ?? [];

            return [
                'success' => true,
                'balance' => $body['balance'] ?? $body['data']['balance'] ?? null,
                'message' => null,
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'balance' => null,
                'message' => $e->getMessage(),
            ];
        }
    }

    protected function errorMessage(Response $response): string
    {
        $body = $response->json();
        return $body['error_message'] ?? $body['message'] ?? $body['error'] ?? ('HTTP ' . $response->status());
    }
}
