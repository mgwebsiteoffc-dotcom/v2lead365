<?php

namespace App\Services;

use App\Models\WhatsappAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Wraps Meta's WhatsApp Business Calling API (WebRTC-based voice calling on
 * the Cloud API). Payload shapes here follow Meta's documented Calling API
 * design as of this writing — verify field names against a real call on a
 * calling-enabled WABA before relying on this in production, since this
 * surface is newer than the rest of the Cloud API and less battle-tested.
 */
class WhatsappCallingService
{
    protected string $apiUrl;

    public function __construct()
    {
        $this->apiUrl = config('whatify.whatsapp.api_url');
    }

    /**
     * Ask the customer for permission to call them. Sent as a normal
     * interactive message via the standard /messages endpoint — the customer
     * sees a native "Allow calls from this business?" prompt in WhatsApp.
     */
    public function sendCallPermissionRequest(WhatsappAccount $account, string $to): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhone($to),
            'type' => 'interactive',
            'interactive' => [
                'type' => 'call_permission_request',
                'action' => ['name' => 'call_permission_request'],
            ],
        ];

        return $this->sendMessagesRequest($account, $payload);
    }

    /**
     * Initiate an outbound call by handing Meta the browser-generated SDP
     * offer. Meta relays it to the customer's WhatsApp app; the SDP answer
     * (if accepted) arrives later via webhook, not in this response.
     */
    public function initiateCall(WhatsappAccount $account, string $to, string $sdpOffer): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $this->formatPhone($to),
            'action' => 'connect',
            'session' => [
                'sdp_type' => 'offer',
                'sdp' => $sdpOffer,
            ],
        ];

        return $this->sendCallsRequest($account, $payload);
    }

    /**
     * End an active or ringing call (from the business side).
     */
    public function terminateCall(WhatsappAccount $account, string $metaCallId): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'call_id' => $metaCallId,
            'action' => 'terminate',
        ];

        return $this->sendCallsRequest($account, $payload);
    }

    protected function sendCallsRequest(WhatsappAccount $account, array $payload): array
    {
        $url = "{$this->apiUrl}/{$account->phone_number_id}/calls";

        try {
            $response = Http::withToken($account->access_token)
                ->timeout(30)
                ->post($url, $payload);

            $result = $response->json();

            Log::channel('whatsapp')->info('Calling API request', [
                'phone_number_id' => $account->phone_number_id,
                'action' => $payload['action'] ?? null,
                'status_code' => $response->status(),
                'success' => $response->successful(),
                'response' => $result,
            ]);

            if ($response->successful()) {
                return ['success' => true, 'data' => $result];
            }

            return [
                'success' => false,
                'error' => $result['error']['message'] ?? 'Unknown error',
                'data' => $result,
            ];
        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Calling API request failed', [
                'phone_number_id' => $account->phone_number_id,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'error' => $e->getMessage(), 'data' => null];
        }
    }

    protected function sendMessagesRequest(WhatsappAccount $account, array $payload): array
    {
        $url = "{$this->apiUrl}/{$account->phone_number_id}/messages";

        try {
            $response = Http::withToken($account->access_token)
                ->timeout(30)
                ->post($url, $payload);

            $result = $response->json();

            Log::channel('whatsapp')->info('Call permission request sent', [
                'phone_number_id' => $account->phone_number_id,
                'to' => $payload['to'] ?? null,
                'status_code' => $response->status(),
                'success' => $response->successful(),
            ]);

            if ($response->successful()) {
                return ['success' => true, 'data' => $result];
            }

            return [
                'success' => false,
                'error' => $result['error']['message'] ?? 'Unknown error',
                'error_code' => $result['error']['code'] ?? null,
                'data' => $result,
            ];
        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Call permission request failed', [
                'phone_number_id' => $account->phone_number_id,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'error' => $e->getMessage(), 'data' => null];
        }
    }

    protected function formatPhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (strlen($phone) === 10) {
            $phone = '91' . $phone;
        }

        return $phone;
    }
}
