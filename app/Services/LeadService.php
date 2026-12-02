<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\PipelineStage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\AutomationService;
use App\Services\WebhookService;
use App\Services\MetaConversionsApiService;
use App\Services\MetaStageEventService;
use App\Services\OrganizationSetupService;




class LeadService
{
 public function __construct(
    protected ?AutomationService $automationService = null,
    protected ?WebhookService $webhookService = null,
    protected ?MetaConversionsApiService $capiService = null,
    protected ?MetaStageEventService $stageEventService = null
) {}

    public function applyVisibilityScope(Builder $query, ?User $currentUser): Builder
    {
        if (!$currentUser) {
            return $query;
        }

        if ($currentUser->role === 'agent') {
            $query->where('assigned_to', $currentUser->id);

            return $query;
        }

        if ($currentUser->role === 'manager') {
            $query->where(function (Builder $leadQuery) use ($currentUser) {
                $leadQuery->whereNull('assigned_to')
                    ->orWhere('assigned_to', $currentUser->id)
                    ->orWhereHas('assignedUser', function (Builder $userQuery) {
                        $userQuery->where('role', 'agent');
                    });
            });
        }

        return $query;
    }

    public function canAccessLead(Lead $lead, ?User $currentUser, int $organizationId): bool
    {
        if (!$currentUser || $lead->organization_id !== $organizationId) {
            return false;
        }

        if ($currentUser->role === 'agent') {
            return (int) $lead->assigned_to === $currentUser->id;
        }

        if ($currentUser->role === 'manager') {
            if (is_null($lead->assigned_to) || $lead->assigned_to === $currentUser->id) {
                return true;
            }

            return $lead->assignedUser()->where('role', 'agent')->exists();
        }

        return true;
    }

  protected function getActionSource(string $source): string
    {
        return match ($source) {
            'meta_ad', 'facebook_ad', 'instagram_ad', 'google_ad' => 'website',
            'whatsapp' => 'chat',
            'lead_form', 'entry_popup', 'exit_popup', 'floating_widget' => 'website',
            'manual' => 'system_generated',
            default => 'system_generated',
        };
    }
    
    /**
     * Apply the standard lead-list filters (search, source, stage, tag, UTM, dates) to a query.
     * Shared by the leads list and the CSV export so both stay in sync.
     */
    public function applyFilters(Builder $query, array $filters): Builder
    {
        // Search
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        // Filter by source
        if (!empty($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        // Filter by stage
        if (!empty($filters['stage_id'])) {
            $query->where('pipeline_stage_id', $filters['stage_id']);
        }

        // Filter by priority
        if (!empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        // Filter by assigned user
        if (!empty($filters['assigned_to'])) {
            if ($filters['assigned_to'] === 'unassigned') {
                $query->whereNull('assigned_to');
            } else {
                $query->where('assigned_to', $filters['assigned_to']);
            }
        }

        // Filter by tags
        if (!empty($filters['tag'])) {
            $query->whereJsonContains('tags', $filters['tag']);
        }

        // UTM attribution filters (utm tracker)
        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'] as $utmField) {
            if (!empty($filters[$utmField])) {
                $query->where($utmField, $filters[$utmField]);
            }
        }

        // Filter by date range
        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query;
    }

    /**
     * Get leads with filters, search, and pagination
     */
    public function getLeads(
        int $organizationId,
        array $filters = [],
        int $perPage = 25,
        ?User $currentUser = null
    ): LengthAwarePaginator {
        $query = Lead::where('organization_id', $organizationId)
            ->with(['stage', 'assignedUser'])
            ->where('is_archived', false);

        $this->applyVisibilityScope($query, $currentUser);

        $this->applyFilters($query, $filters);

        // Sort
        $sortField = $filters['sort'] ?? 'created_at';
        $sortDir = $filters['direction'] ?? 'desc';
        $allowedSorts = ['created_at', 'name', 'deal_value', 'priority', 'last_contacted_at'];

        if (in_array($sortField, $allowedSorts)) {
            $query->orderBy($sortField, $sortDir);
        } else {
            $query->latest();
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Create a new lead
     */
    public function createLead(int $organizationId, array $data, ?int $userId = null, array $options = []): Lead
    {
        $skipSideEffects = (bool) ($options['skip_side_effects'] ?? false);

        return DB::transaction(function () use ($organizationId, $data, $userId, $skipSideEffects) {
            $organization = Organization::findOrFail($organizationId);

            // Check plan limits
            if (!$organization->canAddLead()) {
                throw new \Exception('Lead limit reached for your current plan. Please upgrade.');
            }

            // Get default stage if not provided
            if (empty($data['pipeline_stage_id'])) {
                $defaultStage = PipelineStage::where('organization_id', $organizationId)
                    ->where('is_default', true)
                    ->first();

                if (!$defaultStage) {
                    $defaultStage = PipelineStage::where('organization_id', $organizationId)
                        ->orderBy('position')
                        ->first();
                }

                // Self-heal: an org with no pipeline stages cannot hold leads
                // (leads.pipeline_stage_id is a required FK). Seed the defaults.
                if (!$defaultStage) {
                    app(OrganizationSetupService::class)
                        ->createPipelineStages($organization, $organization->industry ?: 'other');

                    $defaultStage = PipelineStage::where('organization_id', $organizationId)
                        ->orderBy('position')
                        ->first();
                }

                $data['pipeline_stage_id'] = $defaultStage?->id;
            }

            if (empty($data['pipeline_stage_id'])) {
                throw new \RuntimeException("Organization {$organizationId} has no pipeline stage to attach the lead to.");
            }

            // Format phone
            if (!empty($data['phone'])) {
                $data['phone'] = $this->formatPhone($data['phone']);
            }

            // Check for duplicate phone/email
            $existingLead = $this->findDuplicate($organizationId, $data);
            if ($existingLead) {
                // Update existing lead with new data instead of creating duplicate
                $this->mergeLeadData($existingLead, $data);
                return $existingLead;
            }

            // Create lead
            $lead = Lead::create(array_merge($data, [
                'organization_id' => $organizationId,
                'created_by' => $userId,
            ]));

            // Increment organization lead count
            $organization->increment('leads_count');

            // Create activity
            $this->logActivity($lead, $userId, $this->getSourceActivityType($data['source'] ?? 'manual'),
                'Lead created' . ($data['source'] !== 'manual' ? ' from ' . ($data['source_form_name'] ?? $data['source']) : ''));

            // Fire automations
            if (!$skipSideEffects && $this->automationService) {
                $source = $data['source'] ?? 'manual';

                $this->automationService->runTrigger('lead_created', $lead, [
                    'source' => $source,
                ]);

                if (in_array($source, ['meta_ad', 'facebook_ad', 'instagram_ad'])) {
                    $this->automationService->runTrigger('meta_lead_received', $lead, []);
                }

                if (in_array($source, ['lead_form', 'entry_popup', 'exit_popup', 'floating_widget'])) {
                    $this->automationService->runTrigger('form_submitted', $lead, []);
                }
            }

            // Fire outgoing webhooks
            if (!$skipSideEffects && $this->webhookService) {
                $this->webhookService->fire(
                    'lead.created',
                    $lead->organization_id,
                    $this->webhookService->buildLeadPayload($lead)
                );
            }

            // Fire Meta Conversions API - Lead event
            if (!$skipSideEffects && $this->capiService && ($data['source'] ?? null) !== 'google_ad') {
                \App\Jobs\SendMetaConversionEvent::dispatch(
                    $lead->id,
                    'Lead',
                    ['action_source' => $this->getActionSource($data['source'] ?? 'manual')]
                )->delay(now()->addSeconds(5));
            }

            return $lead;
        });
    }

    /**
     * Update a lead
     */
    public function updateLead(Lead $lead, array $data, ?int $userId = null): Lead
    {
        return DB::transaction(function () use ($lead, $data, $userId) {
            $oldStageId = $lead->pipeline_stage_id;

            // Format phone
            if (!empty($data['phone'])) {
                $data['phone'] = $this->formatPhone($data['phone']);
            }

            $lead->update($data);

            // Log stage change
            if (isset($data['pipeline_stage_id']) && $data['pipeline_stage_id'] != $oldStageId) {
                $oldStage = PipelineStage::find($oldStageId);
                $newStage = PipelineStage::find($data['pipeline_stage_id']);

                $this->logActivity($lead, $userId, 'status_change',
                    'Status changed from "' . ($oldStage->name ?? 'Unknown') . '" to "' . ($newStage->name ?? 'Unknown') . '"',
                    ['old_stage_id' => $oldStageId, 'new_stage_id' => $data['pipeline_stage_id']]
                );

                // Set lost reason if moved to lost stage
                if ($newStage && $newStage->is_lost && !empty($data['lost_reason'])) {
                    $lead->update(['lost_reason' => $data['lost_reason']]);
                }

                // Fire "Lead stage changed" automations (pipeline drag & drop, stage API,
                // lead edit) — once the change is committed so actions see the new stage.
                if ($this->automationService) {
                    $automationService = $this->automationService;
                    $changedLead = $lead;
                    $newStageId = (int) $data['pipeline_stage_id'];
                    $previousStageId = $oldStageId !== null ? (int) $oldStageId : null;
                    $isWon = (bool) ($newStage->is_won ?? false);
                    $isLost = (bool) ($newStage->is_lost ?? false);

                    DB::afterCommit(static function () use ($automationService, $changedLead, $previousStageId, $newStageId, $isWon, $isLost): void {
                        try {
                            $automationService->runTrigger('lead_stage_changed', $changedLead->fresh(), [
                                'old_stage_id' => $previousStageId,
                                'new_stage_id' => $newStageId,
                                'new_stage_is_won' => $isWon,
                                'new_stage_is_lost' => $isLost,
                            ]);
                        } catch (\Throwable $e) {
                            Log::error('lead_stage_changed automation failed', [
                                'lead_id' => $changedLead->id,
                                'new_stage_id' => $newStageId,
                                'exception' => get_class($e) . ': ' . $e->getMessage(),
                            ]);
                        }
                    });
                }
            }

            return $lead->fresh();
        });
    }

    /**
     * Move lead to a different pipeline stage
     */
    // public function moveLeadToStage(Lead $lead, int $stageId, ?int $userId = null, ?string $lostReason = null): Lead
    // {
    //     return $this->updateLead($lead, [
    //         'pipeline_stage_id' => $stageId,
    //         'lost_reason' => $lostReason,
    //     ], $userId);

    //       // Fire stage change automation
    //     if ($this->automationService) {
    //         $this->automationService->runTrigger('lead_stage_changed', $lead, [
    //             'old_stage_id' => $oldStageId,
    //             'new_stage_id' => $stageId,
    //             'new_stage_is_won' => $newStage?->is_won,
    //             'new_stage_is_lost' => $newStage?->is_lost,
    //         ]);
    //     }
        
    //         // Fire CAPI for stage change
    //         if ($this->capiService) {
    //             $newStage = PipelineStage::find($stageId);
    //             if ($newStage) {
    //                 $metaEvent = $this->capiService->getEventForStage(
    //                     $newStage,
    //                     $lead->organization_id
    //                 );

    //                 if ($metaEvent) {
    //                     $options = [];
    //                     if ($newStage->is_won) {
    //                         $options['value'] = $lead->deal_value;
    //                     }

    //                     \App\Jobs\SendMetaConversionEvent::dispatch(
    //                         $lead->id,
    //                         $metaEvent,
    //                         $options
    //                     )->delay(now()->addSeconds(5));
    //                 }
    //             }
    //         }
    // }
    
    
        public function moveLeadToStage(Lead $lead, int $stageId, ?int $userId = null, ?string $lostReason = null): Lead
    {
        $oldStageId = $lead->pipeline_stage_id;
        $oldStage = PipelineStage::find($oldStageId);
        $newStage = PipelineStage::find($stageId);

        // Update lead
        $lead = $this->updateLead($lead, [
            'pipeline_stage_id' => $stageId,
            'lost_reason' => $lostReason,
        ], $userId);

        // Fire Meta Conversions API event for stage change
        if ($this->stageEventService && $newStage && $oldStageId != $stageId) {
            try {
                \App\Jobs\SendStageMetaEvent::dispatch(
                    $lead->id,
                    $newStage->id,
                    $oldStageId
                )->delay(now()->addSeconds(3));
            } catch (\Exception $e) {
                Log::error("Failed to dispatch stage CAPI event", ['error' => $e->getMessage()]);
            }
        }

        // Offline Conversion Import: push mapped stage to Google Ads
        if ($newStage && $oldStageId != $stageId && $lead->gclid && $newStage->google_event_enabled) {
            try {
                \App\Jobs\SendGoogleConversionEvent::dispatch($lead->id, $newStage->id)
                    ->delay(now()->addSeconds(3));
            } catch (\Exception $e) {
                Log::error("Failed to dispatch Google OCI event", ['error' => $e->getMessage()]);
            }
        }

        return $lead;
    }

    /**
     * Assign lead to a user
     */
    public function assignLead(Lead $lead, ?int $assignToUserId, ?int $assignedByUserId = null): Lead
    {
        return DB::transaction(function () use ($lead, $assignToUserId, $assignedByUserId) {
            $lead->update(['assigned_to' => $assignToUserId]);

            $assignedUser = $assignToUserId ? \App\Models\User::find($assignToUserId) : null;

            $this->logActivity($lead, $assignedByUserId, 'assignment',
                $assignedUser
                    ? 'Lead assigned to ' . $assignedUser->name
                    : 'Lead unassigned',
                ['assigned_to' => $assignToUserId]
            );

            return $lead;
        });
    }

    /**
     * Delete (soft) a lead
     */
    public function deleteLead(Lead $lead): bool
    {
        $lead->organization->decrement('leads_count');
        return $lead->delete();
    }

    /**
     * Archive a lead
     */
    public function archiveLead(Lead $lead): Lead
    {
        $lead->update(['is_archived' => true]);
        return $lead;
    }

    /**
     * Bulk update leads
     */
    public function bulkUpdate(array $leadIds, array $data, int $organizationId, ?int $userId = null): int
    {
        $query = Lead::whereIn('id', $leadIds)
            ->where('organization_id', $organizationId);

        $count = $query->count();

        if (isset($data['pipeline_stage_id'])) {
            $leads = $query->get();
            foreach ($leads as $lead) {
                $this->moveLeadToStage($lead, $data['pipeline_stage_id'], $userId);
            }
        } elseif (isset($data['assigned_to'])) {
            $leads = $query->get();
            foreach ($leads as $lead) {
                $this->assignLead($lead, $data['assigned_to'], $userId);
            }
        } else {
            $query->update($data);
        }

        return $count;
    }

    /**
     * Bulk delete leads
     */
    public function bulkDelete(array $leadIds, int $organizationId): int
    {
        $count = Lead::whereIn('id', $leadIds)
            ->where('organization_id', $organizationId)
            ->count();

        Lead::whereIn('id', $leadIds)
            ->where('organization_id', $organizationId)
            ->delete();

        Organization::find($organizationId)?->decrement('leads_count', $count);

        return $count;
    }

    /**
     * Get dashboard stats
     */
    public function getDashboardStats(int $organizationId, ?User $currentUser = null): array
    {
        $today = now()->startOfDay();
        $weekStart = now()->startOfWeek();
        $monthStart = now()->startOfMonth();

        $baseQuery = Lead::where('organization_id', $organizationId)
            ->where('is_archived', false);

        $this->applyVisibilityScope($baseQuery, $currentUser);

        $todayLeads = (clone $baseQuery)->whereDate('created_at', $today)->count();
        $weekLeads = (clone $baseQuery)->where('created_at', '>=', $weekStart)->count();
        $monthLeads = (clone $baseQuery)->where('created_at', '>=', $monthStart)->count();
        $totalActive = (clone $baseQuery)->count();

        // Won leads
        $wonStageIds = PipelineStage::where('organization_id', $organizationId)
            ->where('is_won', true)
            ->pluck('id');

        $wonCount = (clone $baseQuery)->whereIn('pipeline_stage_id', $wonStageIds)->count();
        $wonValue = (clone $baseQuery)->whereIn('pipeline_stage_id', $wonStageIds)->sum('deal_value');

        $conversionRate = $totalActive > 0 ? round(($wonCount / $totalActive) * 100, 1) : 0;

        // Source breakdown
        $sourceBreakdown = (clone $baseQuery)
            ->select('source', DB::raw('count(*) as count'))
            ->groupBy('source')
            ->pluck('count', 'source')
            ->toArray();

        // Stage breakdown — scoped to the same visibility as the user
        $stageBreakdown = PipelineStage::where('organization_id', $organizationId)
            ->withCount(['leads' => function ($q) use ($currentUser) {
                $q->where('is_archived', false);
                $this->applyVisibilityScope($q, $currentUser);
            }])
            ->orderBy('position')
            ->get()
            ->map(function ($stage) {
                return [
                    'name' => $stage->name,
                    'color' => $stage->color,
                    'count' => $stage->leads_count,
                ];
            })->toArray();

        // Recent leads
        $recentLeads = (clone $baseQuery)
            ->with(['stage', 'assignedUser'])
            ->latest()
            ->take(10)
            ->get();

        return [
            'today_leads' => $todayLeads,
            'week_leads' => $weekLeads,
            'month_leads' => $monthLeads,
            'total_active' => $totalActive,
            'won_count' => $wonCount,
            'won_value' => $wonValue,
            'conversion_rate' => $conversionRate,
            'source_breakdown' => $sourceBreakdown,
            'stage_breakdown' => $stageBreakdown,
            'recent_leads' => $recentLeads,
        ];
    }

    /**
     * Find duplicate lead by phone or email
     */
    protected function findDuplicate(int $organizationId, array $data): ?Lead
    {
        $query = Lead::where('organization_id', $organizationId);

        if (!empty($data['phone'])) {
            $existing = (clone $query)->where('phone', $data['phone'])->first();
            if ($existing) return $existing;
        }

        if (!empty($data['email'])) {
            $existing = (clone $query)->where('email', $data['email'])->first();
            if ($existing) return $existing;
        }

        return null;
    }

    /**
     * Merge data into existing lead
     */
    protected function mergeLeadData(Lead $lead, array $newData): void
    {
        $updateData = [];

        // Only fill empty fields
        if (empty($lead->email) && !empty($newData['email'])) {
            $updateData['email'] = $newData['email'];
        }
        if (empty($lead->city) && !empty($newData['city'])) {
            $updateData['city'] = $newData['city'];
        }
        if (empty($lead->deal_value) && !empty($newData['deal_value'])) {
            $updateData['deal_value'] = $newData['deal_value'];
        }

        // Keep the notes typed/received with the duplicate: append to existing notes
        $newNotes = trim((string) ($newData['notes'] ?? ''));
        if ($newNotes !== '' && !str_contains((string) $lead->notes, $newNotes)) {
            $updateData['notes'] = trim(($lead->notes ? $lead->notes . "\n\n" : '') . '[' . now()->format('d M Y, h:i A') . '] ' . $newNotes);
        }

        // Merge custom fields
        if (!empty($newData['custom_fields'])) {
            $existing = $lead->custom_fields ?? [];
            $updateData['custom_fields'] = array_merge($existing, $newData['custom_fields']);
        }

        // Merge tags
        if (!empty($newData['tags'])) {
            $existing = $lead->tags ?? [];
            $updateData['tags'] = array_unique(array_merge($existing, $newData['tags']));
        }

        if (!empty($updateData)) {
            $lead->update($updateData);
        }

        // Log duplicate activity
        $this->logActivity($lead, null, 'note',
            'Duplicate lead captured from ' . ($newData['source'] ?? 'unknown') . '. Data merged.');
    }

    /**
     * Log activity for a lead
     */
    public function logActivity(Lead $lead, ?int $userId, string $type, string $content, ?array $meta = null): Activity
    {
        return Activity::create([
            'organization_id' => $lead->organization_id,
            'lead_id' => $lead->id,
            'user_id' => $userId,
            'type' => $type,
            'content' => $content,
            'meta' => $meta,
        ]);
    }

    /**
     * Format phone number
     */
    protected function formatPhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($phone, '91') && strlen($phone) === 12) {
            $phone = substr($phone, 2);
        }
        if (str_starts_with($phone, '0') && strlen($phone) === 11) {
            $phone = substr($phone, 1);
        }

        return $phone;
    }

    /**
     * Get activity type based on source
     */
    protected function getSourceActivityType(string $source): string
    {
        return match ($source) {
            'meta_ad', 'facebook_ad', 'instagram_ad' => 'meta_lead_captured',
            'google_ad' => 'google_lead_captured',
            'whatsapp' => 'whatsapp',
            'lead_form' => 'form_captured',
            'entry_popup', 'exit_popup', 'floating_widget' => 'widget_captured',
            default => 'note',
        };
    }
}