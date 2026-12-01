<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\Webhook;
use App\Models\WebhookLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookService
{
    /**
     * Fire webhooks for a given event
     */
    public function fire(string $event, int $organizationId, array $payload): void
    {
        $webhooks = Webhook::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->whereJsonContains('events', $event)
            ->get();

        foreach ($webhooks as $webhook) {
            $this->dispatch($webhook, $event, $payload);
        }
    }

    /**
     * Dispatch a webhook
     */
    public function dispatch(Webhook $webhook, string $event, array $payload): WebhookLog
    {
        $fullPayload = [
            'event' => $event,
            'timestamp' => now()->toIso8601String(),
            'data' => $payload,
        ];

        $log = WebhookLog::create([
            'webhook_id' => $webhook->id,
            'organization_id' => $webhook->organization_id,
            'event' => $event,
            'payload' => $fullPayload,
            'status' => 'pending',
            'attempts' => 0,
        ]);

        // Dispatch job
        \App\Jobs\DeliverWebhook::dispatch($webhook, $log, $fullPayload);

        return $log;
    }

    /**
     * Deliver webhook synchronously
     */
    public function deliver(Webhook $webhook, WebhookLog $log, array $payload): bool
    {
        $log->increment('attempts');

        try {
            $headers = [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'X-Lead365-Event' => $payload['event'],
                'X-Lead365-Timestamp' => $payload['timestamp'],
                'User-Agent' => 'Lead365-Webhook/1.0',
            ];

            // Add HMAC signature if secret configured
            if ($webhook->secret) {
                $signature = hash_hmac('sha256', json_encode($payload), $webhook->secret);
                $headers['X-Lead365-Signature'] = 'sha256=' . $signature;
            }

            $response = Http::withHeaders($headers)
                ->timeout(15)
                ->post($webhook->url, $payload);

            $success = $response->successful();

            $log->update([
                'status' => $success ? 'success' : 'failed',
                'response_status' => $response->status(),
                'response_body' => substr($response->body(), 0, 1000),
                'next_retry_at' => $success ? null : now()->addMinutes(5),
            ]);

            if ($success) {
                $webhook->increment('success_count');
                $webhook->update(['last_triggered_at' => now()]);
            } else {
                $webhook->increment('failure_count');
            }

            return $success;
        } catch (\Exception $e) {
            Log::error("Webhook delivery failed", [
                'webhook_id' => $webhook->id,
                'url' => $webhook->url,
                'error' => $e->getMessage(),
            ]);

            $log->update([
                'status' => 'failed',
                'response_body' => $e->getMessage(),
                'next_retry_at' => now()->addMinutes(5),
            ]);

            $webhook->increment('failure_count');

            return false;
        }
    }

    /**
     * Build lead payload
     */
    public function buildLeadPayload(Lead $lead): array
    {
        $lead->loadMissing(['stage', 'assignedUser', 'organization']);

        return [
            'id' => $lead->id,
            'name' => $lead->name,
            'phone' => $lead->phone,
            'email' => $lead->email,
            'city' => $lead->city,
            'state' => $lead->state,
            'source' => $lead->source,
            'source_label' => $lead->source_label,
            'campaign' => $lead->source_campaign,
            'adset' => $lead->source_adset,
            'stage' => [
                'id' => $lead->pipeline_stage_id,
                'name' => $lead->stage?->name,
                'is_won' => $lead->stage?->is_won,
                'is_lost' => $lead->stage?->is_lost,
            ],
            'priority' => $lead->priority,
            'deal_value' => $lead->deal_value,
            'currency' => $lead->currency,
            'assigned_to' => $lead->assignedUser ? [
                'id' => $lead->assigned_to,
                'name' => $lead->assignedUser->name,
                'phone' => $lead->assignedUser->phone,
                'email' => $lead->assignedUser->email,
            ] : null,
            'tags' => $lead->tags ?? [],
            'custom_fields' => $lead->custom_fields ?? [],
            'meta_lead_id' => $lead->meta_lead_id,
            'created_at' => $lead->created_at?->toIso8601String(),
            'updated_at' => $lead->updated_at?->toIso8601String(),
        ];
    }
}