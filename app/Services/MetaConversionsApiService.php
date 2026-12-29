<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\MetaConversionEvent;
use App\Models\MetaPixelSetting;
use App\Models\Organization;
use App\Models\PipelineStage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MetaConversionsApiService
{
    protected string $apiVersion;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiVersion = config('leadflow.meta.api_version', 'v27.0');
        $this->baseUrl = config('leadflow.meta.base_url', 'https://graph.facebook.com');
    }

    /**
     * Send a conversion event for a lead
     */
    public function sendEvent(
        Lead $lead,
        string $eventName,
        array $options = []
    ): ?MetaConversionEvent {
        $pixelSetting = MetaPixelSetting::forLead($lead);

        if (!$pixelSetting || !$pixelSetting->capi_enabled) {
            Log::info("CAPI skipped: not enabled for org {$lead->organization_id}");
            return null;
        }

        $accessToken = $pixelSetting->getDecryptedAccessToken();
        if (!$accessToken) {
            Log::warning("CAPI skipped: no access token for org {$lead->organization_id}");
            return null;
        }

        $pixelId = $pixelSetting->pixel_id;
        $datasetId = $pixelSetting->dataset_id;

        if (!$pixelId && !$datasetId) {
            Log::warning("CAPI skipped: no pixel_id or dataset_id configured");
            return null;
        }

        // Check for duplicate event
        if ($pixelSetting->dedup_enabled && $this->isDuplicate($lead->id, $eventName)) {
            Log::info("CAPI duplicate skipped: {$eventName} for lead {$lead->id}");
            return null;
        }

        // Build event
        $eventTime = $options['event_time'] ?? now()->timestamp;
        $eventId = MetaConversionEvent::generateEventId($eventName, $lead->id);

        $userData = MetaPayloadBuilder::userData($lead);
        $customData = $this->buildCustomData($lead, $eventName, $options);

        // Create event record
        $event = MetaConversionEvent::create([
            'organization_id' => $lead->organization_id,
            'lead_id' => $lead->id,
            'event_name' => $eventName,
            'event_id' => $eventId,
            'pixel_id' => $pixelId,
            'dataset_id' => $datasetId,
            'user_data' => $userData,
            'custom_data' => $customData,
            'action_source' => $options['action_source'] ?? 'system_generated',
            'value' => $options['value'] ?? $lead->deal_value,
            'currency' => MetaPayloadBuilder::defaultCurrency(),
            'status' => 'pending',
            'event_time' => now()->setTimestamp($eventTime),
        ]);

        // Send to Meta
        $this->dispatch($event, $accessToken, $pixelSetting->test_event_code);

        return $event;
    }
    
      /**
     * Public wrapper for building user data (used in controller)
     */
    public function buildUserDataPublic(Lead $lead): array
    {
        return MetaPayloadBuilder::userData($lead);
    }

    /** Meta accepts up to 1000 events per request. */
    public const MAX_EVENTS_PER_REQUEST = 1000;

    /**
     * Send already-created MetaConversionEvent rows in batches of up to 1000 per
     * HTTP call (Meta's per-request limit). All events must target the same
     * dataset/token. Returns ['sent' => n, 'failed' => n].
     */
    public function dispatchBatch(iterable $events, string $accessToken, ?string $testEventCode = null): array
    {
        $sent = 0;
        $failed = 0;

        foreach (collect($events)->chunk(self::MAX_EVENTS_PER_REQUEST) as $chunk) {
            $first = $chunk->first();

            $endpoint = $first->dataset_id
                ? "/{$first->dataset_id}/events"
                : "/{$first->pixel_id}/events";

            $payload = [
                'data' => $chunk->map(fn (MetaConversionEvent $e) => $this->eventPayload($e))->values()->all(),
                'access_token' => $accessToken,
            ];

            if ($testEventCode) {
                $payload['test_event_code'] = $testEventCode;
            }

            try {
                $response = Http::timeout(60)->post("{$this->baseUrl}/{$this->apiVersion}{$endpoint}", $payload);

                if ($response->successful()) {
                    $body = $response->json();
                    $chunk->each(fn (MetaConversionEvent $e) => $e->update([
                        'status' => 'sent',
                        'meta_response' => $body,
                        'sent_at' => now(),
                        'error_message' => null,
                    ]));
                    $sent += $chunk->count();
                    continue;
                }

                $body = $response->json();
                $errorMsg = $body['error']['message'] ?? 'Unknown Meta API error';
                $chunk->each(fn (MetaConversionEvent $e) => $e->update([
                    'status' => 'failed',
                    'meta_response' => $body,
                    'error_message' => "[{$body['error']['code']}] {$errorMsg}",
                ]));
                $failed += $chunk->count();
            } catch (\Exception $e) {
                $chunk->each(fn (MetaConversionEvent $e) => $e->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]));
                $failed += $chunk->count();
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    /**
     * The per-event payload posted to Meta (shared by dispatch() and dispatchBatch()).
     */
    protected function eventPayload(MetaConversionEvent $event): array
    {
        $eventPayload = [
            'event_name' => $event->event_name,
            'event_time' => $event->event_time?->timestamp ?? now()->timestamp,
            'event_id' => $event->event_id,
            'action_source' => $event->action_source,
            'user_data' => $event->user_data ?? [],
        ];

        if (!empty($event->custom_data)) {
            $eventPayload['custom_data'] = $event->custom_data;
        }

        if ($event->event_source_url && $event->action_source === 'website') {
            $eventPayload['event_source_url'] = $event->event_source_url;
        }

        // Click-to-WhatsApp events must declare their messaging channel (Meta 2026).
        if ($event->action_source === 'business_messaging') {
            $eventPayload['messaging_channel'] = 'whatsapp';
        }

        return $eventPayload;
    }

    /**
     * Send multiple events in batch
     */
    public function sendBatch(array $events, int $organizationId): array
    {
        $pixelSetting = $this->getPixelSetting($organizationId);

        if (!$pixelSetting || !$pixelSetting->capi_enabled) {
            return ['success' => false, 'message' => 'CAPI not enabled'];
        }

        $accessToken = $pixelSetting->getDecryptedAccessToken();
        $pixelId = $pixelSetting->pixel_id ?? $pixelSetting->dataset_id;

        if (!$accessToken || !$pixelId) {
            return ['success' => false, 'message' => 'Missing credentials'];
        }

        // Build payload
        $payload = [
            'data' => $events,
            'access_token' => $accessToken,
        ];

        if ($pixelSetting->test_event_code) {
            $payload['test_event_code'] = $pixelSetting->test_event_code;
        }

        $endpoint = $pixelSetting->dataset_id
            ? "/{$pixelSetting->dataset_id}/events"
            : "/{$pixelSetting->pixel_id}/events";

        try {
            $response = Http::timeout(30)
                ->post("{$this->baseUrl}/{$this->apiVersion}{$endpoint}", $payload);

            if ($response->successful()) {
                return ['success' => true, 'response' => $response->json()];
            }

            return [
                'success' => false,
                'error' => $response->json('error.message', 'Unknown error'),
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Dispatch a single conversion event to Meta API
     */
    public function dispatch(
        MetaConversionEvent $event,
        string $accessToken,
        ?string $testEventCode = null
    ): bool {
        $event->increment('retry_count');

        // Build the event payload
        $eventPayload = $this->eventPayload($event);

        // API payload
        $payload = [
            'data' => [$eventPayload],
            'access_token' => $accessToken,
        ];

        if ($testEventCode) {
            $payload['test_event_code'] = $testEventCode;
        }

        // Determine endpoint
        $pixelId = $event->dataset_id ?? $event->pixel_id;
        $endpoint = $event->dataset_id
            ? "/{$event->dataset_id}/events"
            : "/{$event->pixel_id}/events";

        try {
            Log::info("Sending CAPI event: {$event->event_name}", [
                'lead_id' => $event->lead_id,
                'event_id' => $event->event_id,
                'pixel' => $pixelId,
            ]);

            $response = Http::timeout(30)
                ->post("{$this->baseUrl}/{$this->apiVersion}{$endpoint}", $payload);

            $responseData = $response->json();

            if ($response->successful()) {
                $event->update([
                    'status' => 'sent',
                    'meta_response' => $responseData,
                    'sent_at' => now(),
                    'error_message' => null,
                ]);

                Log::info("CAPI event sent successfully", [
                    'event_name' => $event->event_name,
                    'events_received' => $responseData['events_received'] ?? 0,
                    'fbtrace_id' => $responseData['fbtrace_id'] ?? null,
                ]);

                return true;
            }

            $errorMsg = $responseData['error']['message'] ?? 'Unknown Meta API error';
            $errorCode = $responseData['error']['code'] ?? null;

            $event->update([
                'status' => 'failed',
                'meta_response' => $responseData,
                'error_message' => "[{$errorCode}] {$errorMsg}",
            ]);

            Log::error("CAPI event failed", [
                'event_name' => $event->event_name,
                'error' => $errorMsg,
                'code' => $errorCode,
            ]);

            return false;
        } catch (\Exception $e) {
            $event->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error("CAPI network error", ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Build custom data for the event
     */
    protected function buildCustomData(
        Lead $lead,
        string $eventName,
        array $options = []
    ): array {
        $customData = [
            'currency' => MetaPayloadBuilder::defaultCurrency(),
        ];

        // Value (deal amount for purchase events)
        $value = $options['value'] ?? $lead->deal_value;
        if ($value && $value > 0) {
            $customData['value'] = (float) $value;
        }

        // Event-specific custom data (only fields Meta documents for each event)
        switch ($eventName) {
            case 'Purchase':
                $customData['value'] = (float) ($value ?? 0);
                $customData['order_id'] = 'LEAD-' . $lead->id;
                break;

            case 'Lead':
                // Meta lead-ads ID (15-17 digits) — do NOT send our internal id here.
                $metaLeadId = MetaPayloadBuilder::normalizeMetaLeadId($lead->meta_lead_id);
                if ($metaLeadId !== null) {
                    $customData['lead_id'] = $metaLeadId;
                }
                break;

            case 'Schedule':
                $customData['content_name'] = 'Consultation/Demo';
                $customData['content_type'] = 'product';
                break;

            case 'SubmitApplication':
                $customData['content_name'] = 'Proposal';
                if ($lead->deal_value) {
                    $customData['value'] = (float) $lead->deal_value;
                }
                break;
        }

        // Conversions API for CRM: tell Meta these events originate in a CRM
        $customData['event_source'] = 'crm';
        $customData['lead_event_source'] = MetaPayloadBuilder::crmName();

        // Merge any extra options (controller may pass order_id, content_name, …)
        foreach ($options['custom_data'] ?? [] as $k => $v) {
            $customData[$k] = $v;
        }

        return $customData;
    }

    /**
     * Check for duplicate events (Meta deduplicates on event_name + event_id
     * for 48 hours, so we mirror that window at app level).
     */
    protected function isDuplicate(int $leadId, string $eventName): bool
    {
        return MetaConversionEvent::where('lead_id', $leadId)
            ->where('event_name', $eventName)
            ->where('status', 'sent')
            ->where('created_at', '>=', now()->subHours(48))
            ->exists();
    }

    /**
     * Get pixel settings for organization
     */
    public function getPixelSetting(int $organizationId): ?MetaPixelSetting
    {
        return MetaPixelSetting::where('organization_id', $organizationId)->first();
    }

    /**
     * Map CRM stage to Meta event
     */
    public function getEventForStage(
        PipelineStage $stage,
        int $organizationId
    ): ?string {
        $pixelSetting = $this->getPixelSetting($organizationId);

        if (!$pixelSetting) return null;

        $mapping = $pixelSetting->event_mapping
            ?? MetaPixelSetting::getDefaultEventMapping();

        // Check if won stage
        if ($stage->is_won) {
            return $mapping['lead_won'] ?? 'Purchase';
        }

        // Check by stage name (normalized)
        $stageName = strtolower(str_replace([' ', '-'], '_', $stage->name));

        // Direct mapping by stage name
        $nameMappings = [
            'contacted' => $mapping['lead_contacted'] ?? 'Contact',
            'site_visit_scheduled' => $mapping['site_visit_scheduled'] ?? 'Schedule',
            'demo_scheduled' => $mapping['demo_scheduled'] ?? 'Schedule',
            'site_visited' => $mapping['lead_interested'] ?? 'ViewContent',
            'proposal_sent' => $mapping['proposal_sent'] ?? 'SubmitApplication',
            'negotiation' => $mapping['negotiation'] ?? 'InitiateCheckout',
            'fee_discussion' => $mapping['negotiation'] ?? 'InitiateCheckout',
            'enrolled' => 'Purchase',
            'booking_done' => 'Purchase',
            'membership_bought' => 'Purchase',
        ];

        return $nameMappings[$stageName] ?? null;
    }

    /**
     * Send events for leads that match a query (bulk retargeting)
     */
    public function sendRetargetingEvents(
        int $organizationId,
        string $eventName,
        array $leadIds
    ): array {
        $pixelSetting = $this->getPixelSetting($organizationId);

        if (!$pixelSetting || !$pixelSetting->capi_enabled) {
            return ['sent' => 0, 'skipped' => 0, 'failed' => 0];
        }

        $sent = 0;
        $skipped = 0;
        $failed = 0;

        $leads = Lead::whereIn('id', $leadIds)
            ->where('organization_id', $organizationId)
            ->get();

        $accessToken = $pixelSetting->getDecryptedAccessToken();

        // Group events by dataset so each group can go out in one batched call.
        $groups = [];

        foreach ($leads as $lead) {
            // Per-page Pixel override (falls back to the org setting)
            $leadSetting = MetaPixelSetting::forLead($lead) ?? $pixelSetting;

            $event = MetaConversionEvent::create([
                'organization_id' => $organizationId,
                'lead_id' => $lead->id,
                'event_name' => $eventName,
                'event_id' => MetaConversionEvent::generateEventId($eventName, $lead->id, 'retarget'),
                'pixel_id' => $leadSetting->pixel_id,
                'dataset_id' => $leadSetting->dataset_id,
                'user_data' => MetaPayloadBuilder::userData($lead),
                'custom_data' => $this->buildCustomData($lead, $eventName),
                'action_source' => 'system_generated',
                'value' => $lead->deal_value,
                'currency' => MetaPayloadBuilder::defaultCurrency(),
                'status' => 'pending',
                'event_time' => now(),
            ]);

            $key = $leadSetting->dataset_id ?: ('px_' . $leadSetting->pixel_id);
            $groups[$key] ??= [
                'token' => $leadSetting->getDecryptedAccessToken() ?: $accessToken,
                'test_code' => $leadSetting->test_event_code,
                'events' => [],
            ];
            $groups[$key]['events'][] = $event;
        }

        foreach ($groups as $group) {
            $result = $this->dispatchBatch($group['events'], $group['token'], $group['test_code']);
            $sent += $result['sent'];
            $failed += $result['failed'];
        }

        return ['sent' => $sent, 'skipped' => $skipped, 'failed' => $failed];
    }

    /**
     * Purchase / booking-token event for one lead (prototype V3: "Paid → Won CAPI
     * Purchase — teaches Meta what buyers look like"). Uses the lead's pixel.
     */
    public function sendPurchaseEvent(Lead $lead, float $value, ?string $currency = null): bool
    {
        $currency ??= MetaPayloadBuilder::defaultCurrency();
        $organizationId = (int) $lead->organization_id;
        $pixelSetting = $this->getPixelSetting($organizationId);

        if (! $pixelSetting || ! $pixelSetting->capi_enabled) {
            return false;
        }

        $leadSetting = MetaPixelSetting::forLead($lead) ?? $pixelSetting;
        $token = $leadSetting->getDecryptedAccessToken() ?: $pixelSetting->getDecryptedAccessToken();
        $customData = $this->buildCustomData($lead, 'Purchase');
        $customData['value'] = round($value, 2);
        $customData['currency'] = $currency;

        $event = MetaConversionEvent::create([
            'organization_id' => $organizationId,
            'lead_id' => $lead->id,
            'event_name' => 'Purchase',
            'event_id' => MetaConversionEvent::generateEventId('Purchase', $lead->id, 'booking'),
            'pixel_id' => $leadSetting->pixel_id,
            'dataset_id' => $leadSetting->dataset_id,
            'user_data' => MetaPayloadBuilder::userData($lead),
            'custom_data' => $customData,
            'action_source' => 'system_generated',
            'value' => $value,
            'currency' => $currency,
            'status' => 'pending',
            'event_time' => now(),
        ]);

        return $this->dispatch($event, $token, $leadSetting->test_event_code);
    }

    /**
     * Get CAPI statistics for dashboard
     */
    public function getStats(int $organizationId): array
    {
        $total = MetaConversionEvent::where('organization_id', $organizationId)->count();
        $sent = MetaConversionEvent::where('organization_id', $organizationId)->where('status', 'sent')->count();
        $failed = MetaConversionEvent::where('organization_id', $organizationId)->where('status', 'failed')->count();
        $pending = MetaConversionEvent::where('organization_id', $organizationId)->where('status', 'pending')->count();

        $byEvent = MetaConversionEvent::where('organization_id', $organizationId)
            ->where('status', 'sent')
            ->selectRaw('event_name, COUNT(*) as count')
            ->groupBy('event_name')
            ->orderByDesc('count')
            ->pluck('count', 'event_name')
            ->toArray();

        $last7Days = MetaConversionEvent::where('organization_id', $organizationId)
            ->where('status', 'sent')
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();

        return [
            'total' => $total,
            'sent' => $sent,
            'failed' => $failed,
            'pending' => $pending,
            'success_rate' => $total > 0 ? round(($sent / $total) * 100, 1) : 0,
            'by_event' => $byEvent,
            'last_7_days' => $last7Days,
        ];
    }

    /**
     * Retry failed events
     */
    public function retryFailed(int $organizationId): int
    {
        $pixelSetting = $this->getPixelSetting($organizationId);
        if (!$pixelSetting || !$pixelSetting->capi_enabled) return 0;

        $accessToken = $pixelSetting->getDecryptedAccessToken();
        if (!$accessToken) return 0;

        $failedEvents = MetaConversionEvent::where('organization_id', $organizationId)
            ->where('status', 'failed')
            ->where('retry_count', '<', 3)
            ->take(50)
            ->get();

        $retried = 0;
        foreach ($failedEvents as $event) {
            // Meta rejects events older than 7 days — mark them permanently skipped
            // instead of burning retries on calls that can never succeed.
            $eventTime = $event->event_time ?? $event->created_at;
            if ($eventTime && $eventTime->lt(now()->subDays(MetaPayloadBuilder::MAX_EVENT_AGE_DAYS))) {
                $event->update(['status' => 'failed', 'error_message' => 'Skipped: event_time is older than 7 days (Meta limit).']);
                continue;
            }

            // Retry with the credentials of the Page the lead came from
            $eventSetting = $event->lead ? (MetaPixelSetting::forLead($event->lead) ?? $pixelSetting) : $pixelSetting;
            $eventToken = $eventSetting->getDecryptedAccessToken() ?: $accessToken;

            $success = $this->dispatch($event, $eventToken, $eventSetting->test_event_code);
            if ($success) $retried++;
        }

        return $retried;
    }
}