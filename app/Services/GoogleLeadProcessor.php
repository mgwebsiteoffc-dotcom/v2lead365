<?php

namespace App\Services;

use App\Models\GoogleAdsIntegration;
use App\Models\GoogleAdsSyncLog;
use App\Models\Lead;
use App\Notifications\NewLeadNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class GoogleLeadProcessor
{
    public function __construct(
        protected GoogleAdsService $google,
        protected LeadService $leadService
    ) {}

    /**
     * Import one Google lead (webhook JSON or API submission row).
     * Returns [Lead|null, 'created'|'duplicate'|'skipped'|'failed'].
     *
     * @return array{0: ?Lead, 1: string}
     */
    public function importLead(GoogleAdsIntegration $integration, array $payload): array
    {
        $googleLeadId = (string) ($payload['lead_id'] ?? '');
        $formId = isset($payload['form_id']) ? (string) $payload['form_id'] : null;

        if ($googleLeadId === '') {
            return [null, 'skipped'];
        }

        if (!$integration->isFormSelected($formId)) {
            $this->google->log('info', 'Lead skipped: form not selected', ['form_id' => $formId]);
            return [null, 'skipped'];
        }

        $existing = Lead::where('google_lead_id', $googleLeadId)->first();
        if ($existing) {
            return [$existing, 'duplicate'];
        }

        $parsed = $this->google->parseLeadPayload($payload, $integration);

        $tags = ['google_ad'];
        if (!empty($parsed['source_campaign'])) $tags[] = $parsed['source_campaign'];
        $parsed['tags'] = $tags;
        $parsed['priority'] = $this->determinePriority($parsed);

        try {
            $lead = $this->leadService->createLead($integration->organization_id, $parsed);

            // createLead() merges into an existing lead when phone/email already exists —
            // make sure that lead is still linked to this Google lead / click id.
            $updates = [];
            if (empty($lead->google_lead_id)) $updates['google_lead_id'] = $googleLeadId;
            if (empty($lead->gclid) && !empty($parsed['gclid'])) $updates['gclid'] = $parsed['gclid'];
            if ($updates) $lead->update($updates);

            if ($lead->wasRecentlyCreated) {
                $this->notifyTeam($lead, $integration);
            }

            $this->google->log('info', 'Lead imported', [
                'lead_id' => $lead->id,
                'google_lead_id' => $googleLeadId,
                'created' => $lead->wasRecentlyCreated,
            ]);

            return [$lead, $lead->wasRecentlyCreated ? 'created' : 'duplicate'];
        } catch (\Throwable $e) {
            $this->google->log('error', 'Failed to create lead from Google data', [
                'organization_id' => $integration->organization_id,
                'google_lead_id' => $googleLeadId,
                'exception' => get_class($e) . ': ' . $e->getMessage(),
                'at' => $e->getFile() . ':' . $e->getLine(),
            ]);
            return [null, 'failed'];
        }
    }

    /**
     * Webhook entry point (called from the queue).
     */
    public function processWebhookLead(int $integrationId, array $payload): ?Lead
    {
        $integration = GoogleAdsIntegration::where('id', $integrationId)->where('is_active', true)->first();
        if (!$integration) {
            Log::warning('Google webhook lead: integration not found/active', ['id' => $integrationId]);
            return null;
        }

        [$lead, $result] = $this->importLead($integration, $payload);

        if ($result === 'created') {
            $integration->increment('total_leads_synced');

            GoogleAdsSyncLog::create([
                'organization_id' => $integration->organization_id,
                'google_ads_integration_id' => $integration->id,
                'type' => 'webhook',
                'leads_fetched' => 1,
                'leads_created' => 1,
                'form_ids' => !empty($payload['form_id']) ? [(string) $payload['form_id']] : null,
                'status' => 'completed',
            ]);
        }

        return $lead;
    }

    /**
     * Pull submissions from the Google Ads API (backfill / safety net).
     */
    public function syncLeads(
        GoogleAdsIntegration $integration,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?array $formIds = null,
        string $type = 'manual'
    ): array {
        $start = microtime(true);

        $from = $dateFrom ? Carbon::parse($dateFrom)->startOfDay() : null;
        $to = $dateTo ? Carbon::parse($dateTo)->endOfDay() : null;

        $log = GoogleAdsSyncLog::create([
            'organization_id' => $integration->organization_id,
            'google_ads_integration_id' => $integration->id,
            'type' => $dateFrom || $dateTo ? 'date_range' : $type,
            'date_from' => $from,
            'date_to' => $to,
            'form_ids' => $formIds ?: $integration->selected_form_ids,
            'status' => 'running',
        ]);

        $fetched = $created = $updated = $skipped = 0;

        try {
            $submissions = $this->google->getLeadFormSubmissions($integration, $from, $to);

            if ($submissions === null) {
                throw new \RuntimeException($this->google->lastError ?? 'Could not fetch lead form submissions.');
            }

            $filter = array_map('strval', $formIds ?: []);

            foreach ($submissions as $payload) {
                if ($filter && !in_array((string) ($payload['form_id'] ?? ''), $filter, true)) continue;

                $fetched++;
                [, $result] = $this->importLead($integration, $payload);

                match ($result) {
                    'created' => $created++,
                    'duplicate' => $updated++,
                    default => $skipped++,
                };
            }

            $integration->update([
                'last_sync_at' => now(),
                'total_leads_synced' => $integration->total_leads_synced + $created,
                'status' => 'connected',
                'last_error' => null,
            ]);

            $log->update([
                'leads_fetched' => $fetched,
                'leads_created' => $created,
                'leads_updated' => $updated,
                'leads_skipped' => $skipped,
                'status' => 'completed',
                'duration_seconds' => (int) (microtime(true) - $start),
            ]);

            return $this->result(true, "{$created} new leads imported, {$updated} already existed, {$skipped} skipped out of {$fetched} fetched.", $fetched, $created, $updated, $skipped, $start);
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'leads_fetched' => $fetched,
                'leads_created' => $created,
                'duration_seconds' => (int) (microtime(true) - $start),
            ]);

            $this->google->log('error', 'Sync failed', ['integration_id' => $integration->id, 'error' => $e->getMessage()]);

            return $this->result(false, 'Sync failed: ' . $e->getMessage(), $fetched, $created, $updated, $skipped, $start);
        }
    }

    protected function determinePriority(array $data): string
    {
        $custom = count($data['custom_fields'] ?? []);

        if ($custom >= 3) return 'hot';
        if ($custom >= 1) return 'warm';
        if (!empty($data['email']) && !empty($data['phone'])) return 'warm';

        return 'normal';
    }

    protected function notifyTeam(Lead $lead, GoogleAdsIntegration $integration): void
    {
        try {
            $integration->organization->users()
                ->whereIn('role', ['admin', 'manager'])
                ->where('is_active', true)
                ->get()
                ->each(fn ($u) => $u->notify(new NewLeadNotification($lead)));
        } catch (\Throwable $e) {
            Log::error('Failed to notify team about new Google lead', ['error' => $e->getMessage()]);
        }
    }

    protected function result(bool $ok, string $message, int $fetched, int $created, int $updated, int $skipped, float $start): array
    {
        return [
            'success' => $ok,
            'message' => $message,
            'fetched' => $fetched,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'duration' => round(microtime(true) - $start, 2),
        ];
    }
}
