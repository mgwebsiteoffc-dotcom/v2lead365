<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\MetaIntegration;
use App\Models\MetaSyncLog;
use App\Notifications\NewLeadNotification;
use Illuminate\Support\Facades\Log;

class MetaLeadProcessor
{
    public function __construct(
        protected MetaService $metaService,
        protected LeadService $leadService
    ) {}

    /**
     * Process incoming webhook lead
     */
   public function processWebhookLead(string $pageId, string $metaLeadId, ?string $formId = null): ?Lead
    {
        Log::info("Processing Meta webhook lead", [
            'page_id' => $pageId,
            'meta_lead_id' => $metaLeadId,
            'form_id' => $formId,
        ]);

        $integration = MetaIntegration::where('page_id', $pageId)
            ->where('is_active', true)
            ->first();

        if (!$integration) {
            Log::warning("No active integration found for page", ['page_id' => $pageId]);
            return null;
        }

        // Check if this form is selected for sync
        if ($formId && !$integration->isFormSelected($formId)) {
            Log::info("Webhook lead skipped: form not selected for sync", [
                'form_id' => $formId,
                'selected_forms' => $integration->selected_form_ids,
            ]);
            return null;
        }

        // Check if lead already exists
        $existingLead = Lead::where('meta_lead_id', $metaLeadId)->first();
        if ($existingLead) {
            Log::info("Meta lead already exists", ['meta_lead_id' => $metaLeadId]);
            return $existingLead;
        }

        // Get lead data from Meta
        $pageAccessToken = $this->metaService->getPageAccessToken($integration);
        if (!$pageAccessToken) {
            Log::error("Could not decrypt page access token");
            return null;
        }

        $metaLeadData = $this->metaService->getLeadData($metaLeadId, $pageAccessToken);
        if (!$metaLeadData) {
            Log::error("Could not fetch lead data from Meta");
            return null;
        }

        // Create lead
        $lead = $this->createLeadFromMetaData($integration, $metaLeadData);

        if ($lead) {
            $integration->increment('total_leads_synced');

            // Log the sync
            MetaSyncLog::create([
                'organization_id' => $integration->organization_id,
                'meta_integration_id' => $integration->id,
                'type' => 'webhook',
                'leads_fetched' => 1,
                'leads_created' => 1,
                'form_ids' => $formId ? [$formId] : null,
                'status' => 'completed',
                'duration_seconds' => 0,
            ]);
        }

        return $lead;
    }

    /**
     * Create CRM lead from Meta lead data
     */
    public function createLeadFromMetaData(MetaIntegration $integration, array $metaLeadData): ?Lead
    {
        try {
            $parsedData = $this->metaService->parseLeadFieldData($metaLeadData);

            // Add tags based on campaign
            $tags = ['meta_ad'];
            if (!empty($parsedData['source_campaign'])) {
                $tags[] = $parsedData['source_campaign'];
            }
            $parsedData['tags'] = $tags;

            // Remember which connected Page the lead came from (drives per-page CAPI + reporting)
            $parsedData['source_page_id'] = $integration->page_id;
            $parsedData['meta_data']['page_id'] = $integration->page_id;
            $parsedData['meta_data']['page_name'] = $integration->page_name;

            // Determine priority based on some heuristics
            $parsedData['priority'] = $this->determinePriority($parsedData);

            $lead = $this->leadService->createLead(
                $integration->organization_id,
                $parsedData
            );

            Log::info("Meta lead created in CRM", [
                'lead_id' => $lead->id,
                'meta_lead_id' => $parsedData['meta_lead_id'],
                'name' => $lead->name,
            ]);

            // Send notification to admin/assigned user
            $this->notifyTeam($lead, $integration);

            return $lead;
        } catch (\Throwable $e) {
            $parsed = $parsedData ?? [];
            $this->metaService->log('error', 'Failed to create lead from Meta data', [
                'organization_id' => $integration->organization_id,
                'meta_lead_id' => $metaLeadData['id'] ?? 'unknown',
                'form' => $metaLeadData['form_name'] ?? null,
                'parsed' => [
                    'name' => $parsed['name'] ?? null,
                    'phone' => $parsed['phone'] ?? null,
                    'email' => $parsed['email'] ?? null,
                ],
                'exception' => get_class($e) . ': ' . $e->getMessage(),
                'at' => $e->getFile() . ':' . $e->getLine(),
            ]);
            return null;
        }
    }

    /**
     * Manual sync - pull recent leads from Meta
     */
    public function syncRecentLeads(MetaIntegration $integration, int $limit = 50): array
    {
        $pageAccessToken = $this->metaService->getPageAccessToken($integration);
        if (!$pageAccessToken) {
            return ['success' => false, 'message' => 'Invalid access token', 'imported' => 0, 'skipped' => 0];
        }

        $metaLeads = $this->metaService->getRecentLeads(
            $integration->page_id,
            $pageAccessToken,
            $limit
        );

        $imported = 0;
        $skipped = 0;

        foreach ($metaLeads as $metaLead) {
            $metaLeadId = $metaLead['id'] ?? null;
            if (!$metaLeadId) {
                $skipped++;
                continue;
            }

            // Check if already imported
            if (Lead::where('meta_lead_id', $metaLeadId)->exists()) {
                $skipped++;
                continue;
            }

            $lead = $this->createLeadFromMetaData($integration, $metaLead);
            if ($lead) {
                $imported++;
            } else {
                $skipped++;
            }
        }

        // Update last sync time
        $integration->update(['last_sync_at' => now()]);

        return [
            'success' => true,
            'message' => "{$imported} leads imported, {$skipped} skipped.",
            'imported' => $imported,
            'skipped' => $skipped,
            'total_found' => count($metaLeads),
        ];
    }

    /**
     * Determine lead priority based on data
     */
    protected function determinePriority(array $data): string
    {
        // If they filled more custom fields, they're more engaged
        $customFieldCount = count($data['custom_fields'] ?? []);

        if ($customFieldCount >= 3) return 'hot';
        if ($customFieldCount >= 1) return 'warm';
        if (!empty($data['email']) && !empty($data['phone'])) return 'warm';

        return 'normal';
    }

    /**
     * Notify team about new lead
     */
    protected function notifyTeam(Lead $lead, MetaIntegration $integration): void
    {
        try {
            $admins = $integration->organization->users()
                ->whereIn('role', ['admin', 'manager'])
                ->where('is_active', true)
                ->get();

            foreach ($admins as $admin) {
                $admin->notify(new NewLeadNotification($lead));
            }
        } catch (\Exception $e) {
            Log::error("Failed to notify team about new Meta lead", ['error' => $e->getMessage()]);
        }
    }
    
      /**
     * Sync leads from selected forms with date range
     */
    public function syncLeadsWithDateRange(
        MetaIntegration $integration,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?array $formIds = null,
        int $limit = 500
    ): array {
        $startTime = microtime(true);

        $pageAccessToken = $this->metaService->getPageAccessToken($integration);
        if (!$pageAccessToken) {
            return $this->buildResult('failed', 'Invalid access token', 0, 0, 0, 0, $startTime);
        }

        // Get forms to sync
        $formsToSync = $formIds ?? $integration->selected_form_ids ?? [];

        // If no specific forms selected, get all forms
        if (empty($formsToSync)) {
            $availableForms = $this->metaService->getPageLeadFormsDetailed(
                $integration->page_id,
                $pageAccessToken
            );
            $formsToSync = array_column($availableForms, 'id');
        }

        if (empty($formsToSync)) {
            return $this->buildResult('failed', 'No lead forms found on this page', 0, 0, 0, 0, $startTime);
        }

        $totalFetched = 0;
        $totalCreated = 0;
        $totalUpdated = 0;
        $totalSkipped = 0;

        // Create sync log
        $syncLog = \App\Models\MetaSyncLog::create([
            'organization_id' => $integration->organization_id,
            'meta_integration_id' => $integration->id,
            'type' => $dateFrom || $dateTo ? 'date_range' : 'manual',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'form_ids' => $formsToSync,
            'status' => 'running',
        ]);

        try {
            foreach ($formsToSync as $formId) {
                $leads = $this->metaService->getFormLeads(
                    $formId,
                    $pageAccessToken,
                    $dateFrom,
                    $dateTo,
                    $limit
                );

                $totalFetched += count($leads);

                // Find form name
                $formName = $this->getFormName($formId, $integration);

                foreach ($leads as $metaLead) {
                    $metaLeadId = $metaLead['id'] ?? null;
                    if (!$metaLeadId) {
                        $totalSkipped++;
                        continue;
                    }

                    // Check if already imported
                    $existingLead = \App\Models\Lead::where('meta_lead_id', $metaLeadId)->first();

                    if ($existingLead) {
                        // Update existing lead with any new data
                        $parsedData = $this->metaService->parseLeadFieldData(
                            array_merge($metaLead, ['form_name' => $formName])
                        );
                        $this->mergeExistingLead($existingLead, $parsedData);
                        $totalUpdated++;
                        continue;
                    }

                    // Create new lead
                    $metaLead['form_name'] = $formName;
                    $lead = $this->createLeadFromMetaData($integration, $metaLead);

                    if ($lead) {
                        $totalCreated++;
                    } else {
                        $totalSkipped++;
                    }

                    // Rate limiting
                    if ($totalFetched % 50 === 0) {
                        usleep(100000); // 100ms pause every 50 leads
                    }
                }
            }

            // Update integration
            $integration->update([
                'last_sync_at' => now(),
                'total_leads_synced' => $integration->total_leads_synced + $totalCreated,
            ]);

            // Update sync log
            $syncLog->update([
                'leads_fetched' => $totalFetched,
                'leads_created' => $totalCreated,
                'leads_updated' => $totalUpdated,
                'leads_skipped' => $totalSkipped,
                'status' => 'completed',
                'duration_seconds' => (int)(microtime(true) - $startTime),
            ]);

            $this->metaService->log($totalSkipped > 0 ? 'warning' : 'info', 'Date range sync completed', [
                'organization_id' => $integration->organization_id,
                'integration_id' => $integration->id,
                'forms' => count($formsToSync),
                'fetched' => $totalFetched,
                'created' => $totalCreated,
                'updated' => $totalUpdated,
                'skipped' => $totalSkipped,
            ]);

            return $this->buildResult(
                'success',
                "{$totalCreated} new leads imported, {$totalUpdated} updated, {$totalSkipped} skipped out of {$totalFetched} fetched.",
                $totalFetched, $totalCreated, $totalUpdated, $totalSkipped, $startTime
            );
        } catch (\Exception $e) {
            $syncLog->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'leads_fetched' => $totalFetched,
                'leads_created' => $totalCreated,
                'duration_seconds' => (int)(microtime(true) - $startTime),
            ]);

            Log::error('Date range sync failed', ['error' => $e->getMessage()]);

            return $this->buildResult('failed', 'Sync failed: ' . $e->getMessage(), $totalFetched, $totalCreated, $totalUpdated, $totalSkipped, $startTime);
        }
    }

    /**
     * Merge new data into existing lead
     */
    protected function mergeExistingLead(\App\Models\Lead $lead, array $newData): void
    {
        $updates = [];

        // Only fill empty fields
        if (empty($lead->email) && !empty($newData['email'])) $updates['email'] = $newData['email'];
        if (empty($lead->city) && !empty($newData['city'])) $updates['city'] = $newData['city'];
        if (empty($lead->source_campaign) && !empty($newData['source_campaign'])) $updates['source_campaign'] = $newData['source_campaign'];
        if (empty($lead->source_adset) && !empty($newData['source_adset'])) $updates['source_adset'] = $newData['source_adset'];

        if (!empty($updates)) {
            $lead->update($updates);
        }
    }

    /**
     * Get form name from integration data
     */
    protected function getFormName(string $formId, MetaIntegration $integration): string
    {
        $forms = $integration->available_forms ?? [];
        foreach ($forms as $form) {
            if (($form['id'] ?? '') === $formId) {
                return $form['name'] ?? 'Unknown Form';
            }
        }
        return 'Form ' . substr($formId, -6);
    }

    /**
     * Build result array
     */
    protected function buildResult(
        string $status, string $message,
        int $fetched, int $created, int $updated, int $skipped,
        float $startTime
    ): array {
        return [
            'success' => $status === 'success',
            'status' => $status,
            'message' => $message,
            'fetched' => $fetched,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'duration' => round(microtime(true) - $startTime, 2),
        ];
    }
}