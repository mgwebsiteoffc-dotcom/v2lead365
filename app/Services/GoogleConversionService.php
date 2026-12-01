<?php

namespace App\Services;

use App\Models\GoogleAdsIntegration;
use App\Models\GoogleConversionEvent;
use App\Models\Lead;
use App\Models\PipelineStage;

/**
 * Server-side optimization: pushes CRM stage changes back to Google Ads as
 * Offline Conversion Imports so smart bidding learns from real lead quality.
 */
class GoogleConversionService
{
    public function __construct(protected GoogleAdsService $google) {}

    public function activeIntegration(int $organizationId): ?GoogleAdsIntegration
    {
        return GoogleAdsIntegration::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->where('status', 'connected')
            ->whereNotNull('customer_id')
            ->first();
    }

    /**
     * Whether this lead + stage should produce a Google conversion.
     */
    public function shouldSend(Lead $lead, ?PipelineStage $stage): bool
    {
        return $stage
            && $stage->google_event_enabled
            && !empty($stage->google_conversion_action)
            && !empty($lead->gclid);
    }

    /**
     * Upload the conversion mapped to $stage for $lead.
     * Returns the event row, or null when nothing applies.
     *
     * @throws \RuntimeException on retryable (transport/API) failures
     */
    public function sendForStage(Lead $lead, PipelineStage $stage, bool $auto = true, bool $force = false): ?GoogleConversionEvent
    {
        if (!$this->shouldSend($lead, $stage)) return null;

        $integration = $this->activeIntegration($lead->organization_id);
        if (!$integration) return null;

        $action = $stage->google_conversion_action;

        $event = GoogleConversionEvent::firstOrNew([
            'lead_id' => $lead->id,
            'conversion_action' => $action,
        ]);

        // One conversion per lead per action (Google also dedupes on order_id)
        if ($event->exists && $event->status === 'sent' && !$force) {
            return $event;
        }

        $value = null;
        if ($lead->deal_value && (float) $lead->deal_value > 0) {
            $value = (float) $lead->deal_value * (float) ($stage->google_value_multiplier ?: 1);
        }

        $event->fill([
            'organization_id' => $lead->organization_id,
            'pipeline_stage_id' => $stage->id,
            'conversion_action_name' => $stage->google_conversion_name,
            'gclid' => $lead->gclid,
            'conversion_value' => $value,
            'currency_code' => $lead->currency ?: $integration->currency_code,
            'is_auto_triggered' => $auto,
            'attempts' => ($event->attempts ?? 0) + 1,
        ]);

        $result = $this->google->uploadClickConversion(
            $integration,
            $action,
            $lead->gclid,
            now(),
            $value,
            $event->currency_code,
            'lead-' . $lead->id . '-' . substr(md5($action), 0, 8)
        );

        $event->response = $result['response'] ?: null;

        if ($result['success']) {
            $event->status = 'sent';
            $event->sent_at = now();
            $event->error_message = null;
            $event->save();
            return $event;
        }

        $event->status = 'failed';
        $event->error_message = $result['message'];
        $event->save();

        $this->google->log('error', 'OCI upload failed', [
            'lead_id' => $lead->id,
            'stage' => $stage->name,
            'error' => $result['message'],
        ]);

        // API/transport-level failures are worth retrying; row-level rejections (bad/expired gclid) are not.
        if (empty($result['response'])) {
            throw new \RuntimeException($result['message']);
        }

        return $event;
    }
}
