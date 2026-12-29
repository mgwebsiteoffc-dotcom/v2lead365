<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\MetaConversionEvent;
use App\Models\MetaPixelSetting;
use App\Models\PipelineStage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaStageEventService
{
    protected string $apiVersion;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiVersion = config('leadflow.meta.api_version', 'v19.0');
        $this->baseUrl = config('leadflow.meta.base_url', 'https://graph.facebook.com');
    }

    /**
     * Main method: Fire event when lead moves to a new stage
     */
    public function onStageChange(Lead $lead, PipelineStage $newStage, ?PipelineStage $oldStage = null): ?MetaConversionEvent
    {
        // Check if stage has Meta event enabled
        if (!$newStage->meta_event_enabled || empty($newStage->meta_event_name)) {
            Log::debug("CAPI stage event skipped: stage '{$newStage->name}' has no event mapped");
            return null;
        }

        // Get pixel settings
        $pixelSetting = MetaPixelSetting::forLead($lead);

        if (!$pixelSetting || !$pixelSetting->capi_enabled) {
            Log::debug("CAPI stage event skipped: CAPI not enabled for org {$lead->organization_id}");
            return null;
        }

        $accessToken = $pixelSetting->getDecryptedAccessToken();
        if (!$accessToken) {
            Log::warning("CAPI stage event skipped: no access token");
            return null;
        }

        $eventName = $newStage->meta_event_name;

        // Check for duplicate — don't send same event twice for same lead
        if ($pixelSetting->dedup_enabled && $lead->hasMetaEventSent($eventName)) {
            Log::info("CAPI stage event skipped: '{$eventName}' already sent for lead {$lead->id}");
            return null;
        }

        // Build and send event
        $event = $this->buildAndSendEvent(
            lead: $lead,
            stage: $newStage,
            eventName: $eventName,
            pixelSetting: $pixelSetting,
            accessToken: $accessToken,
            oldStage: $oldStage
        );

        return $event;
    }

    /**
     * Fire event when a new lead is created (if first stage has event mapped)
     */
    public function onLeadCreated(Lead $lead): ?MetaConversionEvent
    {
        $stage = $lead->stage;

        if (!$stage || !$stage->meta_event_enabled || empty($stage->meta_event_name)) {
            return null;
        }

        $pixelSetting = MetaPixelSetting::forLead($lead);

        if (!$pixelSetting || !$pixelSetting->capi_enabled) {
            return null;
        }

        $accessToken = $pixelSetting->getDecryptedAccessToken();
        if (!$accessToken) return null;

        return $this->buildAndSendEvent(
            lead: $lead,
            stage: $stage,
            eventName: $stage->meta_event_name,
            pixelSetting: $pixelSetting,
            accessToken: $accessToken
        );
    }

    /**
     * Send a non-stage signal to Meta for a lead — e.g. "QualifiedLead" when the
     * AI score crosses the owner's hot threshold, or "LeadSpam" when the junk
     * shield blocks it (a negative signal so Meta learns who not to find).
     * Uses the lead's stage for the payload; skipped when CAPI is off.
     */
    public function sendSignalEvent(Lead $lead, string $eventName): ?MetaConversionEvent
    {
        $stage = $lead->stage ?? PipelineStage::where('organization_id', $lead->organization_id)->orderBy('position')->first();

        if (! $stage) {
            return null;
        }

        $pixelSetting = MetaPixelSetting::forLead($lead);

        if (! $pixelSetting || ! $pixelSetting->capi_enabled) {
            return null;
        }

        $accessToken = $pixelSetting->getDecryptedAccessToken();

        if (! $accessToken) {
            return null;
        }

        if ($eventName === 'QualifiedLead' && $this->alreadySent($lead, $eventName)) {
            return null;
        }

        return $this->buildAndSendEvent(lead: $lead, stage: $stage, eventName: $eventName, pixelSetting: $pixelSetting, accessToken: $accessToken);
    }

    protected function alreadySent(Lead $lead, string $eventName): bool
    {
        return MetaConversionEvent::where('lead_id', $lead->id)->where('event_name', $eventName)->where('status', '!=', 'failed')->exists();
    }

    /**
     * Build event payload and send to Meta
     */
    protected function buildAndSendEvent(
        Lead $lead,
        PipelineStage $stage,
        string $eventName,
        MetaPixelSetting $pixelSetting,
        string $accessToken,
        ?PipelineStage $oldStage = null
    ): MetaConversionEvent {
        // Generate unique event ID
        $eventId = 'lf_' . strtolower($eventName) . '_' . $lead->id . '_' . time();

        // Calculate event value
        $eventValue = in_array($eventName, PipelineStage::NEGATIVE_META_EVENTS, true)
            ? 0
            : $stage->calculateEventValue($lead->deal_value);

        // Build user data (hashed PII)
        $userData = $this->buildUserData($lead);

        // Build custom data
        $customData = $this->buildCustomData($lead, $stage, $eventName, $eventValue, $oldStage);

        // Determine action source
        $actionSource = $this->determineActionSource($lead);

        // Create event record
        $event = MetaConversionEvent::create([
            'organization_id' => $lead->organization_id,
            'lead_id' => $lead->id,
            'pipeline_stage_id' => $stage->id,
            'event_name' => $eventName,
            'event_id' => $eventId,
            'pixel_id' => $pixelSetting->pixel_id,
            'dataset_id' => $pixelSetting->dataset_id,
            'user_data' => $userData,
            'custom_data' => $customData,
            'event_source_url' => $lead->landing_page_url,
            'action_source' => $actionSource,
            'value' => $eventValue,
            'currency' => 'INR',
            'status' => 'pending',
            'event_quality' => $stage->event_quality,
            'is_auto_triggered' => true,
            'event_time' => now(),
        ]);

        // Send to Meta API
        $this->sendToMeta($event, $pixelSetting, $accessToken);

        // Record event on lead
        $lead->recordMetaEventSent($eventName);

        return $event;
    }

    /**
     * Send event to Meta Conversions API
     */
    protected function sendToMeta(
        MetaConversionEvent $event,
        MetaPixelSetting $pixelSetting,
        string $accessToken
    ): bool {
        $event->increment('retry_count');

        // Build API payload
        $eventPayload = [
            'event_name' => $event->event_name,
            'event_time' => $event->event_time?->timestamp ?? now()->timestamp,
            'event_id' => $event->event_id,
            'action_source' => $event->action_source,
            'user_data' => $event->user_data,
        ];

        if (!empty($event->custom_data)) {
            $eventPayload['custom_data'] = $event->custom_data;
        }

        if ($event->event_source_url) {
            $eventPayload['event_source_url'] = $event->event_source_url;
        }

        $apiPayload = [
            'data' => [$eventPayload],
            'access_token' => $accessToken,
        ];

        // Add test event code if configured
        if ($pixelSetting->test_event_code) {
            $apiPayload['test_event_code'] = $pixelSetting->test_event_code;
        }

        // Determine endpoint
        $endpoint = $pixelSetting->dataset_id
            ? "/{$pixelSetting->dataset_id}/events"
            : "/{$pixelSetting->pixel_id}/events";

        try {
            Log::info("CAPI sending stage event", [
                'event_name' => $event->event_name,
                'lead_id' => $event->lead_id,
                'stage' => $event->pipeline_stage_id,
                'event_id' => $event->event_id,
            ]);

            $response = Http::timeout(30)
                ->post("{$this->baseUrl}/{$this->apiVersion}{$endpoint}", $apiPayload);

            $responseData = $response->json();

            if ($response->successful()) {
                $event->update([
                    'status' => 'sent',
                    'meta_response' => $responseData,
                    'sent_at' => now(),
                    'error_message' => null,
                ]);

                Log::info("CAPI stage event sent ", [
                    'event_name' => $event->event_name,
                    'lead_id' => $event->lead_id,
                    'events_received' => $responseData['events_received'] ?? 0,
                    'fbtrace_id' => $responseData['fbtrace_id'] ?? null,
                ]);

                return true;
            }

            $errorMsg = $responseData['error']['message'] ?? 'Unknown error';
            $event->update([
                'status' => 'failed',
                'meta_response' => $responseData,
                'error_message' => $errorMsg,
            ]);

            Log::error("CAPI stage event failed ", [
                'event_name' => $event->event_name,
                'error' => $errorMsg,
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
     * Build hashed user data from lead
     */
    protected function buildUserData(Lead $lead): array
    {
        $userData = [];

        if (!empty($lead->email)) {
            $userData['em'] = [$this->hash($lead->email)];
        }

        if (!empty($lead->phone)) {
            $phone = $lead->phone;
            if (!str_starts_with($phone, '+') && !str_starts_with($phone, '91')) {
                $phone = '91' . ltrim($phone, '0');
            }
            $userData['ph'] = [$this->hash($phone)];
        }

        if (!empty($lead->name)) {
            $parts = explode(' ', trim($lead->name), 2);
            $userData['fn'] = [$this->hash(strtolower($parts[0]))];
            if (isset($parts[1])) {
                $userData['ln'] = [$this->hash(strtolower($parts[1]))];
            }
        }

        if (!empty($lead->city)) {
            $userData['ct'] = [$this->hash(strtolower(str_replace(' ', '', $lead->city)))];
        }

        if (!empty($lead->state)) {
            $userData['st'] = [$this->hash(strtolower(str_replace(' ', '', $lead->state)))];
        }

        $userData['country'] = [$this->hash('in')];
        $userData['external_id'] = [$this->hash('leadflow_' . $lead->id)];

        // Add Facebook click tracking data (crucial for matching)
        $trackingData = $lead->getMetaTrackingData();

        if (!empty($trackingData['fbc'])) $userData['fbc'] = $trackingData['fbc'];
        if (!empty($trackingData['fbp'])) $userData['fbp'] = $trackingData['fbp'];
        if (!empty($trackingData['client_ip_address'])) $userData['client_ip_address'] = $trackingData['client_ip_address'];
        if (!empty($trackingData['client_user_agent'])) $userData['client_user_agent'] = $trackingData['client_user_agent'];

        return $userData;
    }

    /**
     * Build custom data for the event
     */
    protected function buildCustomData(
        Lead $lead,
        PipelineStage $stage,
        string $eventName,
        float $eventValue,
        ?PipelineStage $oldStage = null
    ): array {
        $customData = [
            'currency' => 'INR',
            'content_name' => $stage->name,
            'content_category' => $lead->organization?->industry ?? 'other',
        ];

        if ($eventValue > 0) {
            $customData['value'] = $eventValue;
        }

        // Event-specific data
        switch ($eventName) {
            case 'Lead':
                $customData['lead_event_source'] = $lead->source;
                if ($lead->source_campaign) {
                    $customData['content_name'] = $lead->source_campaign;
                }
                break;

            case 'Purchase':
                $customData['content_type'] = 'product';
                $customData['value'] = $lead->deal_value ?? 0;
                $customData['order_id'] = 'DEAL-' . $lead->id;
                $customData['num_items'] = 1;
                break;

            case 'LeadLost':
            case 'LeadSpam':
                if ($lead->lost_reason) {
                    $customData['lost_reason'] = $lead->lost_reason;
                }
                break;

            case 'Schedule':
                $customData['content_type'] = 'service';
                $customData['content_name'] = 'Consultation / Demo';
                break;

            case 'SubmitApplication':
                $customData['content_type'] = 'product';
                $customData['content_name'] = 'Quote / Proposal';
                break;

            case 'InitiateCheckout':
                $customData['content_type'] = 'product';
                if ($lead->deal_value) {
                    $customData['value'] = $lead->deal_value;
                }
                break;
        }

        // Add CRM-specific context
        $customData['crm_lead_id'] = $lead->id;
        $customData['crm_stage'] = $stage->name;
        $customData['crm_priority'] = $lead->priority;

        if ($oldStage) {
            $customData['crm_previous_stage'] = $oldStage->name;
        }

        if ($lead->source_campaign) {
            $customData['crm_campaign'] = $lead->source_campaign;
        }

        // Add UTM data if available
        $utmData = $lead->getUtmData();
        foreach ($utmData as $key => $value) {
            $customData[$key] = $value;
        }

        return $customData;
    }

    /**
     * Determine the best action_source based on how lead was captured
     */
    protected function determineActionSource(Lead $lead): string
    {
        return match ($lead->source) {
            'meta_ad', 'facebook_ad', 'instagram_ad' => 'website',
            'lead_form', 'entry_popup', 'exit_popup', 'floating_widget' => 'website',
            'manual' => 'other',
            'import' => 'system_generated',
            'api' => 'system_generated',
            default => 'system_generated',
        };
    }

    /**
     * SHA-256 hash for PII
     */
    protected function hash(string $value): string
    {
        return hash('sha256', strtolower(trim($value)));
    }

    /**
     * Backfill events for existing leads in a stage
     */
    public function backfillStageEvents(PipelineStage $stage, int $limit = 100): array
    {
        if (!$stage->meta_event_enabled || empty($stage->meta_event_name)) {
            return ['sent' => 0, 'skipped' => 0, 'failed' => 0];
        }

        $pixelSetting = MetaPixelSetting::where('organization_id', $stage->organization_id)->first();

        if (!$pixelSetting || !$pixelSetting->capi_enabled) {
            return ['sent' => 0, 'skipped' => 0, 'failed' => 0];
        }

        $accessToken = $pixelSetting->getDecryptedAccessToken();
        if (!$accessToken) return ['sent' => 0, 'skipped' => 0, 'failed' => 0];

        $leads = Lead::where('organization_id', $stage->organization_id)
            ->where('pipeline_stage_id', $stage->id)
            ->where('is_archived', false)
            ->take($limit)
            ->get();

        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($leads as $lead) {
            if ($lead->hasMetaEventSent($stage->meta_event_name)) {
                $skipped++;
                continue;
            }

            // Per-page Pixel override (falls back to the org setting)
            $leadSetting = MetaPixelSetting::forLead($lead) ?? $pixelSetting;

            $event = $this->buildAndSendEvent(
                lead: $lead,
                stage: $stage,
                eventName: $stage->meta_event_name,
                pixelSetting: $leadSetting,
                accessToken: $leadSetting->getDecryptedAccessToken() ?: $accessToken
            );

            if ($event->status === 'sent') {
                $sent++;
            } else {
                $failed++;
            }

            // Rate limiting: don't hammer Meta API
            usleep(100000); // 100ms between requests
        }

        return ['sent' => $sent, 'skipped' => $skipped, 'failed' => $failed];
    }

    /**
     * Get funnel analytics — how many events sent per stage
     */
    public function getFunnelStats(int $organizationId): array
    {
        $stages = PipelineStage::where('organization_id', $organizationId)
            ->orderBy('position')
            ->get();

        $funnel = [];

        foreach ($stages as $stage) {
            $totalLeads = Lead::where('organization_id', $organizationId)
                ->where('pipeline_stage_id', $stage->id)
                ->where('is_archived', false)
                ->count();

            $eventsSent = MetaConversionEvent::where('organization_id', $organizationId)
                ->where('pipeline_stage_id', $stage->id)
                ->where('status', 'sent')
                ->count();

            $eventsFailed = MetaConversionEvent::where('organization_id', $organizationId)
                ->where('pipeline_stage_id', $stage->id)
                ->where('status', 'failed')
                ->count();

            $funnel[] = [
                'stage_id' => $stage->id,
                'stage_name' => $stage->name,
                'stage_color' => $stage->color,
                'meta_event' => $stage->meta_event_name,
                'event_enabled' => $stage->meta_event_enabled,
                'total_leads' => $totalLeads,
                'events_sent' => $eventsSent,
                'events_failed' => $eventsFailed,
                'sync_rate' => $totalLeads > 0 ? round(($eventsSent / $totalLeads) * 100, 1) : 0,
                'is_won' => $stage->is_won,
                'is_lost' => $stage->is_lost,
            ];
        }

        return $funnel;
    }
}