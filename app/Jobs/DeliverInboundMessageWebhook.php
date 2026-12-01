<?php

namespace App\Jobs;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeliverInboundMessageWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public int $timeout = 30;

    public function __construct(public int $messageId)
    {
    }

    public function backoff(): array
    {
        return [60, 180, 600, 1800];
    }

    public function handle(): void
    {
        $message = Message::with(['contact', 'conversation', 'whatsappAccount'])
            ->find($this->messageId);

        if (!$message || !$message->isInbound()) {
            Log::channel('whatsapp')->info('Inbound webhook skipped: message missing or not inbound', [
                'message_id' => $this->messageId,
            ]);
            return;
        }

        $account = $message->whatsappAccount;
        if (!$account || empty($account->webhook_url)) {
            Log::channel('whatsapp')->info('Inbound webhook skipped: missing account webhook URL', [
                'message_id' => $message->id,
                'account_id' => $account?->id,
            ]);
            return;
        }

        $enabled = (bool) data_get($account->settings, 'inbound_webhook_enabled', false);
        if (!$enabled) {
            Log::channel('whatsapp')->info('Inbound webhook skipped: disabled in account settings', [
                'message_id' => $message->id,
                'account_id' => $account->id,
                'webhook_url' => $account->webhook_url,
            ]);
            return;
        }

        $payload = [
            'event' => 'message.incoming',
            'timestamp' => now()->toIso8601String(),
            'account' => [
                'id' => $account->id,
                'phone_number' => $account->phone_number,
                'phone_number_id' => $account->phone_number_id,
                'waba_id' => $account->waba_id,
                'display_name' => $account->display_name,
            ],
            'contact' => [
                'id' => $message->contact?->id,
                'name' => $message->contact?->name,
                'phone' => $message->contact?->phone,
                'country_code' => $message->contact?->country_code,
            ],
            'conversation' => [
                'id' => $message->conversation?->id,
                'status' => $message->conversation?->status,
                'unread_count' => $message->conversation?->unread_count,
            ],
            'message' => [
                'id' => $message->id,
                'wamid' => $message->wamid,
                'direction' => $message->direction,
                'type' => $message->type,
                'content' => $message->content,
                'media' => $message->media,
                'interactive_data' => $message->interactive_data,
                'location_data' => $message->location_data,
                'received_at' => optional($message->created_at)->toIso8601String(),
            ],
        ];

        $secret = (string) ($account->webhook_secret ?? '');
        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
        $signature = hash_hmac('sha256', $encoded, $secret);

        $response = Http::timeout(config('whatify.webhooks.timeout_seconds', 15))
            ->acceptJson()
            ->withHeaders([
                'X-Whatify-Event' => 'message.incoming',
                'X-Whatify-Account-Id' => (string) $account->id,
                'X-Whatify-Message-Id' => (string) $message->id,
                'X-Whatify-Signature' => $signature,
            ])
            ->post($account->webhook_url, $payload);

        if (!$response->successful()) {
            Log::warning('Inbound webhook delivery failed', [
                'message_id' => $message->id,
                'account_id' => $account->id,
                'status' => $response->status(),
                'endpoint' => $account->webhook_url,
                'response' => str($response->body())->limit(500),
            ]);

            throw new \RuntimeException("Webhook endpoint returned HTTP {$response->status()}");
        }

        Log::channel('whatsapp')->info('Inbound webhook delivered', [
            'message_id' => $message->id,
            'account_id' => $account->id,
            'status' => $response->status(),
            'endpoint' => $account->webhook_url,
        ]);
    }
}
