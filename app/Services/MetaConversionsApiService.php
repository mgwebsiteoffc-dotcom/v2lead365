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
        $this->apiVersion = config('leadflow.meta.api_version', 'v19.0');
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

        $userData = $this->buildUserData($lead);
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
            'currency' => 'INR',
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
        return $this->buildUserData($lead);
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

        if ($event->event_source_url) {
            $eventPayload['event_source_url'] = $event->event_source_url;
        }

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
     * Build hashed user data from lead (required by Meta)
     */
    protected function buildUserData(Lead $lead): array
    {
        $userData = [];

        // Hash PII data (SHA-256, lowercase, trimmed)
        if (!empty($lead->email)) {
            $userData['em'] = [$this->hash($lead->email)];
        }

        if (!empty($lead->phone)) {
            // Add Indian country code if not present
            $phone = $lead->phone;
            if (!str_starts_with($phone, '+')) {
                $phone = '91' . ltrim($phone, '0');
            }
            $userData['ph'] = [$this->hash($phone)];
        }

        if (!empty($lead->name)) {
            $nameParts = explode(' ', trim($lead->name), 2);
            $userData['fn'] = [$this->hash(strtolower($nameParts[0]))];
            if (isset($nameParts[1])) {
                $userData['ln'] = [$this->hash(strtolower($nameParts[1]))];
            }
        }

        if (!empty($lead->city)) {
            $userData['ct'] = [$this->hash(strtolower(str_replace(' ', '', $lead->city)))];
        }

        if (!empty($lead->state)) {
            $userData['st'] = [$this->hash(strtolower(str_replace(' ', '', $lead->state)))];
        }

        // Country code (India)
        $userData['country'] = [$this->hash('in')];

        // External ID (our lead ID)
        $userData['external_id'] = [$this->hash('lead_' . $lead->id)];

        return $userData;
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
            'currency' => 'INR',
        ];

        // Value (deal amount for purchase events)
        $value = $options['value'] ?? $lead->deal_value;
        if ($value && $value > 0) {
            $customData['value'] = (float) $value;
        }

        // Event-specific custom data
        switch ($eventName) {
            case 'Purchase':
                $customData['value'] = (float) ($value ?? 0);
                $customData['order_id'] = 'LEAD-' . $lead->id;
                break;

            case 'Lead':
                $customData['lead_id'] = $lead->id;
                $customData['source'] = $lead->source;
                if ($lead->source_campaign) {
                    $customData['campaign'] = $lead->source_campaign;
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

        // Add custom fields from lead
        if ($lead->custom_fields) {
            foreach ($lead->custom_fields as $key => $val) {
                if (!empty($val) && is_string($val)) {
                    $customData[$key] = $val;
                }
            }
        }

        // Merge any extra options
        foreach ($options['custom_data'] ?? [] as $k => $v) {
            $customData[$k] = $v;
        }

        return $customData;
    }

    /**
     * Check for duplicate events (within 24 hours)
     */
    protected function isDuplicate(int $leadId, string $eventName): bool
    {
        return MetaConversionEvent::where('lead_id', $leadId)
            ->where('event_name', $eventName)
            ->where('status', 'sent')
            ->where('created_at', '>=', now()->subHours(24))
            ->exists();
    }

    /**
     * SHA-256 hash for PII data (required by Meta)
     */
    protected function hash(string $value): string
    {
        return hash('sha256', strtolower(trim($value)));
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

        foreach ($leads as $lead) {
            // Per-page Pixel override (falls back to the org setting)
            $leadSetting = MetaPixelSetting::forLead($lead) ?? $pixelSetting;
            $leadToken = $leadSetting->getDecryptedAccessToken() ?: $accessToken;

            $event = MetaConversionEvent::create([
                'organization_id' => $organizationId,
                'lead_id' => $lead->id,
                'event_name' => $eventName,
                'event_id' => MetaConversionEvent::generateEventId($eventName, $lead->id, 'retarget'),
                'pixel_id' => $leadSetting->pixel_id,
                'dataset_id' => $leadSetting->dataset_id,
                'user_data' => $this->buildUserData($lead),
                'custom_data' => $this->buildCustomData($lead, $eventName),
                'action_source' => 'system_generated',
                'value' => $lead->deal_value,
                'currency' => 'INR',
                'status' => 'pending',
                'event_time' => now(),
            ]);

            $success = $this->dispatch($event, $leadToken, $leadSetting->test_event_code);

            if ($success) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return ['sent' => $sent, 'skipped' => $skipped, 'failed' => $failed];
    }

    /**
     * Purchase / booking-token event for one lead (prototype V3: "Paid → Won CAPI
     * Purchase — teaches Meta what buyers look like"). Uses the lead's pixel.
     */
    public function sendPurchaseEvent(Lead $lead, float $value, string $currency = 'INR'): bool
    {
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
            'user_data' => $this->buildUserData($lead),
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
            // Retry with the credentials of the Page the lead came from
            $eventSetting = $event->lead ? (MetaPixelSetting::forLead($event->lead) ?? $pixelSetting) : $pixelSetting;
            $eventToken = $eventSetting->getDecryptedAccessToken() ?: $accessToken;

            $success = $this->dispatch($event, $eventToken, $eventSetting->test_event_code);
            if ($success) $retried++;
        }

        return $retried;
    }
}