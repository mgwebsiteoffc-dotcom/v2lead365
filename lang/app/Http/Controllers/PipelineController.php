<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\User;
use App\Services\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PipelineController extends Controller
{
    public function __construct(
        protected LeadService $leadService
    ) {}

    /**
     * Show pipeline kanban board
     */
    public function index(Request $request): View
    {
        $orgId = $this->organizationId();
        $restrictToSelf = $this->isRestrictedLeadRole();
        $currentUserId = auth()->id();

        $filters = $request->only(['search', 'source', 'priority', 'assigned_to', 'date_from', 'date_to']);

        if ($restrictToSelf && !empty($filters['assigned_to'])) {
            $allowedAssigneeValues = ['unassigned', (string) $currentUserId, $currentUserId];
            if (!in_array($filters['assigned_to'], $allowedAssigneeValues, true)) {
                $filters['assigned_to'] = (string) $currentUserId;
            }
        }

        $stages = PipelineStage::where('organization_id', $orgId)
            ->orderBy('position')
            ->get();

        // Build base query
        $leadQuery = Lead::where('organization_id', $orgId)
            ->where('is_archived', false)
            ->with(['assignedUser']);

        $this->leadService->applyVisibilityScope($leadQuery, auth()->user());

        // Apply filters
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $leadQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['source'])) {
            $leadQuery->where('source', $filters['source']);
        }

        if (!empty($filters['priority'])) {
            $leadQuery->where('priority', $filters['priority']);
        }

        if (!empty($filters['assigned_to'])) {
            if ($filters['assigned_to'] === 'unassigned') {
                $leadQuery->whereNull('assigned_to');
            } else {
                $leadQuery->where('assigned_to', $filters['assigned_to']);
            }
        }

        if (!empty($filters['date_from'])) {
            $leadQuery->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $leadQuery->whereDate('created_at', '<=', $filters['date_to']);
        }

        // Get leads grouped by stage
        $leads = $leadQuery->latest()->get()->groupBy('pipeline_stage_id');

        // Stage stats
        $stageTotals = [];
        $stageValues = [];
        foreach ($stages as $stage) {
            $stageLeads = $leads->get($stage->id, collect());
            $stageTotals[$stage->id] = $stageLeads->count();
            $stageValues[$stage->id] = $stageLeads->sum('deal_value');
        }

        $teamMembers = $this->getVisibleLeadTeamMembers();

        $sources = [
            'meta_ad' => 'Meta Ad',
            'facebook_ad' => 'Facebook Ad',
            'instagram_ad' => 'Instagram Ad',
            'entry_popup' => 'Entry Popup',
            'exit_popup' => 'Exit Popup',
            'lead_form' => 'Lead Form',
            'manual' => 'Manual',
            'import' => 'Imported',
        ];

        return view('pipeline.index', compact(
            'stages', 'leads', 'stageTotals', 'stageValues',
            'teamMembers', 'sources', 'filters', 'restrictToSelf'
        ));
    }

    /**
     * Move lead to stage via AJAX (drag & drop)
     */
    public function moveLead(Request $request): JsonResponse
    {
        $request->validate([
            'lead_id' => 'required|integer|exists:leads,id',
            'stage_id' => 'required|integer|exists:pipeline_stages,id',
            'position' => 'nullable|integer',
        ]);

        $orgId = $this->organizationId();

        $lead = Lead::where('id', $request->lead_id)
            ->where('organization_id', $orgId)
            ->firstOrFail();

        if (!$this->leadService->canAccessLead($lead, auth()->user(), $orgId)) {
            abort(403);
        }

        if ($this->isRestrictedLeadRole() && is_null($lead->assigned_to)) {
            $this->leadService->assignLead($lead, auth()->id(), auth()->id());
            $lead->refresh();
        }

        $stage = PipelineStage::where('id', $request->stage_id)
            ->where('organization_id', $orgId)
            ->firstOrFail();

        $oldStageId = $lead->pipeline_stage_id;

        if ($oldStageId != $stage->id) {
            $this->leadService->moveLeadToStage($lead, $stage->id, auth()->id());
        }

        // Get updated counts
        $stages = PipelineStage::where('organization_id', $orgId)
            ->orderBy('position')
            ->withCount(['leads' => fn($q) => $q->where('is_archived', false)])
            ->get();

        $stageCounts = [];
        $stageValues = [];
        foreach ($stages as $s) {
            $stageCounts[$s->id] = $s->leads_count;
            $stageValues[$s->id] = Lead::where('organization_id', $orgId)
                ->where('pipeline_stage_id', $s->id)
                ->where('is_archived', false)
                ->sum('deal_value');
        }

        return response()->json([
            'success' => true,
            'message' => 'Lead moved to ' . $stage->name,
            'lead_id' => $lead->id,
            'new_stage_id' => $stage->id,
            'old_stage_id' => $oldStageId,
            'stage_counts' => $stageCounts,
            'stage_values' => $stageValues,
        ]);
    }

    /**
     * Get lead card data for quick view (AJAX)
     */
    public function getLeadCard(Request $request, Lead $lead): JsonResponse
    {
        if (!$this->leadService->canAccessLead($lead, auth()->user(), $this->organizationId())) {
            abort(403);
        }

        $lead->load(['stage', 'assignedUser', 'activities' => fn($q) => $q->latest()->take(5)]);

        return response()->json([
            'success' => true,
            'lead' => [
                'id' => $lead->id,
                'name' => $lead->name,
                'phone' => $lead->phone,
                'email' => $lead->email,
                'city' => $lead->city,
                'source' => $lead->source_label,
                'source_icon' => $lead->source_icon,
                'priority' => $lead->priority,
                'deal_value' => $lead->formatted_deal_value,
                'stage' => $lead->stage?->name,
                'assigned_to' => $lead->assignedUser?->name,
                'tags' => $lead->tags,
                'created_at' => $lead->created_at->diffForHumans(),
                'last_contacted_at' => $lead->last_contacted_at?->diffForHumans(),
                'activities' => $lead->activities->map(fn($a) => [
                    'type_icon' => $a->type_icon,
                    'type_label' => $a->type_label,
                    'content' => $a->content,
                    'created_at' => $a->created_at->diffForHumans(),
                ]),
            ],
        ]);
    }

    protected function isRestrictedLeadRole(): bool
    {
        return auth()->user()?->role === 'agent';
    }

    protected function getVisibleLeadTeamMembers()
    {
        $user = auth()->user();
        $query = User::where('organization_id', $this->organizationId())
            ->where('is_active', true)
            ->orderBy('name');

        if ($user?->role === 'agent') {
            $query->where('id', $user->id);
        } elseif ($user?->role === 'manager') {
            $query->where(function ($teamQuery) use ($user) {
                $teamQuery->where('role', 'agent')
                    ->orWhere('id', $user->id);
            });
        }

        return $query->get();
    }

    /**
     * Manage pipeline stages
     */
    public function stages(): View
    {
        $stages = PipelineStage::where('organization_id', $this->organizationId())
            ->orderBy('position')
            ->withCount(['leads' => fn($q) => $q->where('is_archived', false)])
            ->get();

        return view('pipeline.stages', compact('stages'));
    }

    /**
     * Add new stage
     */
    public function addStage(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'color' => 'required|string|max:7',
        ]);

        $orgId = $this->organizationId();

        $maxPosition = PipelineStage::where('organization_id', $orgId)->max('position') ?? 0;

        PipelineStage::create([
            'organization_id' => $orgId,
            'name' => $request->name,
            'color' => $request->color,
            'position' => $maxPosition + 1,
            'is_won' => $request->boolean('is_won'),
            'is_lost' => $request->boolean('is_lost'),
        ]);

        return back()->with('success', 'Stage added.');
    }

    /**
     * Update stage
     */
    public function updateStage(Request $request, PipelineStage $stage): RedirectResponse
    {
        if ($stage->organization_id !== $this->organizationId()) {
            abort(403);
        }

        $request->validate([
            'name' => 'required|string|max:100',
            'color' => 'required|string|max:7',
        ]);

        $stage->update([
            'name' => $request->name,
            'color' => $request->color,
            'is_won' => $request->boolean('is_won'),
            'is_lost' => $request->boolean('is_lost'),
        ]);

        return back()->with('success', 'Stage updated.');
    }

    /**
     * Delete stage (move leads to another stage)
     */
    public function deleteStage(Request $request, PipelineStage $stage): RedirectResponse
    {
        if ($stage->organization_id !== $this->organizationId()) {
            abort(403);
        }

        $request->validate([
            'move_to_stage_id' => 'required|exists:pipeline_stages,id',
        ]);

        // Move all leads to another stage
        Lead::where('pipeline_stage_id', $stage->id)
            ->update(['pipeline_stage_id' => $request->move_to_stage_id]);

        $stage->delete();

        return back()->with('success', 'Stage deleted and leads moved.');
    }

    /**
     * Reorder stages via AJAX
     */
    public function reorderStages(Request $request): JsonResponse
    {
        $request->validate([
            'stages' => 'required|array',
            'stages.*.id' => 'required|integer|exists:pipeline_stages,id',
            'stages.*.position' => 'required|integer|min:1',
        ]);

        $orgId = $this->organizationId();

        foreach ($request->stages as $stageData) {
            PipelineStage::where('id', $stageData['id'])
                ->where('organization_id', $orgId)
                ->update(['position' => $stageData['position']]);
        }

        return response()->json(['success' => true, 'message' => 'Stages reordered.']);
    }
}