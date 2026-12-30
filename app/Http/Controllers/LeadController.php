<?php

namespace App\Http\Controllers;

use App\Http\Requests\BulkLeadRequest;
use App\Http\Requests\LeadRequest;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\User;
use App\Services\LeadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function __construct(
        protected LeadService $leadService
    ) {}

    /**
     * Display lead listing
     */
    public function index(Request $request): View
    {
        $orgId = $this->organizationId();
        $restrictToSelf = $this->isRestrictedLeadRole();
        $currentUserId = auth()->id();

        $filters = $request->only([
            'search', 'source', 'stage_id', 'priority',
            'assigned_to', 'tag', 'date_from', 'date_to',
            'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term',
            'sort', 'direction',
        ]);

        if ($restrictToSelf && !empty($filters['assigned_to'])) {
            $allowedAssigneeValues = ['unassigned', (string) $currentUserId, $currentUserId];
            if (!in_array($filters['assigned_to'], $allowedAssigneeValues, true)) {
                $filters['assigned_to'] = (string) $currentUserId;
            }
        }

        $leads = $this->leadService->getLeads($orgId, $filters, 25, auth()->user());

        $stages = PipelineStage::where('organization_id', $orgId)
            ->orderBy('position')
            ->get();

        $teamMembers = $this->getVisibleLeadTeamMembers();

        $sources = [
            'meta_ad' => 'Meta Ad',
            'google_ad' => 'Google Ad',
            'whatsapp' => 'WhatsApp Enquiry',
            'magicbricks' => 'MagicBricks',
            'justdial' => 'JustDial',
            'facebook_ad' => 'Facebook Ad',
            'instagram_ad' => 'Instagram Ad',
            'entry_popup' => 'Entry Popup',
            'exit_popup' => 'Exit Popup',
            'lead_form' => 'Lead Form',
            'manual' => 'Manual',
            'import' => 'Imported',
        ];

        return view('leads.index', compact('leads', 'stages', 'teamMembers', 'sources', 'filters', 'restrictToSelf'));
    }

    /**
     * Show create lead form
     */
    public function create(): View
    {
        $orgId = $this->organizationId();

        $stages = PipelineStage::where('organization_id', $orgId)
            ->orderBy('position')
            ->get();

        $teamMembers = $this->getVisibleLeadTeamMembers();

        return view('leads.create', compact('stages', 'teamMembers') + $this->businessFieldVariables());
    }

    /** Drop blank business-field values so custom_fields only holds what was typed. */
    protected function cleanBusinessFields(array $data): array
    {
        if (array_key_exists('custom_fields', $data)) {
            $data['custom_fields'] = is_array($data['custom_fields'])
                ? array_filter($data['custom_fields'], fn ($v) => is_string($v) && trim($v) !== '')
                : [];
        }

        return $data;
    }

    /** Extra lead fields configured for this organisation (Settings → Business fields). */
    protected function businessFieldVariables(): array
    {
        $organization = $this->organizationId() ? \App\Models\Organization::find($this->organizationId()) : null;
        $industries = app(\App\Services\IndustryService::class);

        return [
            'businessFields' => $industries->customLeadFields($organization),
            'fieldLabels' => $industries->leadFieldLabels($organization),
        ];
    }

    /**
     * Store a new lead
     */
    public function store(LeadRequest $request): RedirectResponse
    {
        try {
            $data = $request->validated();
            $data['source'] = $data['source'] ?? 'manual';
            $data = $this->cleanBusinessFields($data);
            $this->validateAssignedUserSelection($data['assigned_to'] ?? null);

            if ($this->isRestrictedLeadRole() && array_key_exists('assigned_to', $data)) {
                $data['assigned_to'] = auth()->id();
            }

            $lead = $this->leadService->createLead(
                $this->organizationId(),
                $data,
                auth()->id()
            );

            return redirect()->route('leads.show', $lead)
                ->with('success', $lead->wasRecentlyCreated
                    ? 'Lead created successfully!'
                    : 'A lead with this phone/email already exists. Your details and notes were added to it.');
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Display lead detail
     */
    public function show(Lead $lead): View
    {
        $this->authorizeLeadAccess($lead);
        $this->autoAssignToAgentIfUnassigned($lead);

        $restrictToSelf = $this->isRestrictedLeadRole();

        $lead->loadCount(['tasks', 'meetings', 'followUps', 'callLogs', 'notes', 'salesDocuments', 'serviceJobs', 'bookings']);

        // WhatsApp conversation for this lead: the one stored on the lead when it came from
        // WhatsApp, otherwise the organisation's conversation with the same phone number.
        $conversation = $lead->linkedConversation();
        if (! $conversation && $lead->phone) {
            $digits = substr(preg_replace('/\D+/', '', (string) $lead->phone), -10);
            if (strlen($digits) >= 8) {
                $conversation = \App\Models\Conversation::whereIn('user_id', \App\Models\User::where('organization_id', $lead->organization_id)->pluck('id'))
                    ->whereHas('contact', fn ($q) => $q->where('phone', 'like', '%' . $digits))
                    ->orderByDesc('last_message_at')
                    ->first();
            }
        }

        $lead->load([
            'stage',
            'assignedUser',
            'createdBy',
            'activities' => fn($q) => $q->with('user')->latest()->take(50),
            'followUps' => fn($q) => $q->with('user')->latest('scheduled_at')->take(20),
        ]);

        $stages = PipelineStage::where('organization_id', $this->organizationId())
            ->orderBy('position')
            ->get();

        $teamMembers = $this->getVisibleLeadTeamMembers();

        return view('leads.show', compact('lead', 'stages', 'teamMembers', 'conversation') + ['fieldLabels' => $this->businessFieldVariables()['fieldLabels']]);
    }

    /**
     * Show edit lead form
     */
    public function edit(Lead $lead): View
    {
        $this->authorizeLeadAccess($lead);

        $stages = PipelineStage::where('organization_id', $this->organizationId())
            ->orderBy('position')
            ->get();

        $teamMembers = $this->getVisibleLeadTeamMembers();

        return view('leads.edit', compact('lead', 'stages', 'teamMembers') + $this->businessFieldVariables());
    }

    /**
     * Update a lead
     */
    public function update(LeadRequest $request, Lead $lead): RedirectResponse
    {
        $this->authorizeLeadAccess($lead);
        $this->autoAssignToAgentIfUnassigned($lead);

        $data = $this->cleanBusinessFields($request->validated());
        if ($this->isRestrictedLeadRole()) {
            unset($data['assigned_to']); // agents can't change the assignee
        } else {
            $this->validateAssignedUserSelection($data['assigned_to'] ?? null);
        }

        $this->leadService->updateLead($lead, $data, auth()->id());

        return redirect()->route('leads.show', $lead)
            ->with('success', 'Lead updated successfully!');
    }

    /**
     * Delete a lead
     */
    public function destroy(Lead $lead): RedirectResponse
    {
        abort_if($this->isRestrictedLeadRole(), 403, 'Agents cannot delete leads.');

        $this->authorizeLeadAccess($lead);

        $this->leadService->deleteLead($lead);

        return redirect()->route('leads.index')
            ->with('success', 'Lead deleted successfully.');
    }

    /**
     * Bulk actions on leads
     */
    public function bulkAction(BulkLeadRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $orgId = $this->organizationId();
        $isRestricted = $this->isRestrictedLeadRole();

        if ($isRestricted && in_array($data['action'] ?? null, ['delete', 'assign'], true)) {
            abort(403, 'Agents cannot delete or reassign leads.');
        }

        $visibleLeadIds = Lead::whereIn('id', $data['lead_ids'])
            ->where('organization_id', $orgId);

        $this->leadService->applyVisibilityScope($visibleLeadIds, auth()->user());
        $data['lead_ids'] = $visibleLeadIds->pluck('id')->all();

        if (empty($data['lead_ids'])) {
            return back()->withErrors(['error' => 'No valid leads selected for this action.']);
        }

        if ($isRestricted && ($data['action'] ?? null) === 'assign') {
            $data['assigned_to'] = auth()->id();
        }

        if (($data['action'] ?? null) === 'assign') {
            $this->validateAssignedUserSelection($data['assigned_to'] ?? null);
        }

        switch ($data['action']) {
            case 'delete':
                $count = $this->leadService->bulkDelete($data['lead_ids'], $orgId);
                $message = "{$count} leads deleted.";
                break;

            case 'move_stage':
                $count = $this->leadService->bulkUpdate(
                    $data['lead_ids'],
                    ['pipeline_stage_id' => $data['pipeline_stage_id']],
                    $orgId,
                    auth()->id()
                );
                $message = "{$count} leads moved.";
                break;

            case 'assign':
                $count = $this->leadService->bulkUpdate(
                    $data['lead_ids'],
                    ['assigned_to' => $data['assigned_to']],
                    $orgId,
                    auth()->id()
                );
                $message = "{$count} leads assigned.";
                break;

            case 'archive':
                $count = $this->leadService->bulkUpdate(
                    $data['lead_ids'],
                    ['is_archived' => true],
                    $orgId,
                    auth()->id()
                );
                $message = "{$count} leads archived.";
                break;

            case 'update_priority':
                $count = $this->leadService->bulkUpdate(
                    $data['lead_ids'],
                    ['priority' => $data['priority']],
                    $orgId,
                    auth()->id()
                );
                $message = "{$count} leads updated.";
                break;

            default:
                $message = 'Unknown action.';
        }

        return back()->with('success', $message);
    }

    /**
     * Add note/activity to a lead
     */
    public function addNote(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeLeadAccess($lead);
        $this->autoAssignToAgentIfUnassigned($lead);

        $request->validate([
            'type' => 'required|in:note,call,whatsapp,email,meeting',
            'content' => 'required|string|max:5000',
        ]);

        $this->leadService->logActivity(
            $lead,
            auth()->id(),
            $request->input('type'),
            $request->input('content')
        );

        // Update last contacted
        if (in_array($request->type, ['call', 'whatsapp', 'email', 'meeting'])) {
            $lead->update(['last_contacted_at' => now()]);
        }

        return back()->with('success', 'Activity added.');
    }

    /**
     * Quick update lead stage (AJAX/redirect)
     */
    public function updateStage(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeLeadAccess($lead);
        $this->autoAssignToAgentIfUnassigned($lead);

        $request->validate([
            'pipeline_stage_id' => 'required|exists:pipeline_stages,id',
            'lost_reason' => 'nullable|string|max:255',
        ]);

        $this->leadService->moveLeadToStage(
            $lead,
            $request->pipeline_stage_id,
            auth()->id(),
            $request->lost_reason
        );

        return back()->with('success', 'Lead status updated.');
    }

    /**
     * Quick assign lead
     */
    public function assign(Request $request, Lead $lead): RedirectResponse
    {
        abort_if($this->isRestrictedLeadRole(), 403, 'Agents cannot reassign leads.');

        $this->authorizeLeadAccess($lead);

        $request->validate([
            'assigned_to' => 'nullable|exists:users,id',
        ]);

        $assignTo = $request->assigned_to;
        if ($this->isRestrictedLeadRole()) {
            $assignTo = auth()->id();
        }

        $this->validateAssignedUserSelection($assignTo);

        $this->leadService->assignLead($lead, $assignTo, auth()->id());

        return back()->with('success', 'Lead assigned.');
    }

    /**
     * Show import page
     */
    public function importForm(): View
    {
        return view('leads.import');
    }

    /**
     * Export leads to CSV
     */
    public function export(Request $request)
    {
        $orgId = $this->organizationId();
        $currentUser = auth()->user();

        // Reuse the exact filters the list page supports so a filtered view can be exported
        $filters = $request->only([
            'search', 'source', 'stage_id', 'priority', 'assigned_to', 'tag', 'date_from', 'date_to',
            'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term',
        ]);

        $leadsQuery = Lead::where('organization_id', $orgId)
            ->with(['stage', 'assignedUser'])
            ->where('is_archived', false)
            ->latest();

        $this->leadService->applyVisibilityScope($leadsQuery, $currentUser);
        $this->leadService->applyFilters($leadsQuery, $filters);

        $leads = $leadsQuery->get();

        $filename = 'leads_export_' . now()->format('Y_m_d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($leads) {
            $file = fopen('php://output', 'w');

            // CSV Header
            fputcsv($file, [
                'Name', 'Phone', 'Email', 'City', 'Source',
                'Stage', 'Priority', 'Deal Value', 'Assigned To',
                'Tags', 'UTM Source', 'UTM Medium', 'UTM Campaign', 'UTM Content', 'UTM Term',
                'Created At', 'Last Contacted',
            ]);

            foreach ($leads as $lead) {
                fputcsv($file, [
                    $lead->name,
                    $lead->phone,
                    $lead->email,
                    $lead->city,
                    $lead->source_label,
                    $lead->stage?->name,
                    $lead->priority,
                    $lead->deal_value,
                    $lead->assignedUser?->name,
                    is_array($lead->tags) ? implode(', ', $lead->tags) : '',
                    $lead->utm_source, $lead->utm_medium, $lead->utm_campaign, $lead->utm_content, $lead->utm_term,
                    $lead->created_at?->format('d/m/Y H:i'),
                    $lead->last_contacted_at?->format('d/m/Y H:i'),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Ensure lead belongs to user's organization
     */
    protected function authorizeLeadAccess(Lead $lead): void
    {
        if (!$this->leadService->canAccessLead($lead, auth()->user(), $this->organizationId())) {
            abort(403, 'Unauthorized.');
        }
    }

    protected function isRestrictedLeadRole(): bool
    {
        return auth()->user()?->role === 'agent';
    }

    protected function autoAssignToAgentIfUnassigned(Lead $lead): void
    {
        if (!$this->isRestrictedLeadRole()) {
            return;
        }

        if (is_null($lead->assigned_to)) {
            $this->leadService->assignLead($lead, auth()->id(), auth()->id());
            $lead->refresh();
        }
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

    protected function validateAssignedUserSelection($assignedTo): void
    {
        if ($assignedTo === null || $assignedTo === '') {
            return;
        }

        $assignedTo = (int) $assignedTo;
        $allowedUserIds = $this->getVisibleLeadTeamMembers()
            ->pluck('id')
            ->map(fn ($userId) => (int) $userId)
            ->all();

        if (!in_array($assignedTo, $allowedUserIds, true)) {
            throw ValidationException::withMessages([
                'assigned_to' => $this->assignedUserValidationMessage(),
            ]);
        }
    }

    protected function assignedUserValidationMessage(): string
    {
        return match (auth()->user()?->role) {
            'agent' => 'Agents can only assign leads to themselves.',
            'manager' => 'Managers can only assign leads to active agents in their organization.',
            default => 'Please choose an active team member in your organization.',
        };
    }
}