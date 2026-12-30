<?php

namespace App\Http\Controllers;

use App\Models\FollowUp;
use App\Models\Lead;
use App\Services\LeadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FollowUpController extends Controller
{
    public function __construct(
        protected LeadService $leadService
    ) {}

    /**
     * List all follow-ups
     */
    public function index(Request $request): View
    {
        $orgId = $this->organizationId();
        $userId = auth()->id();

        $filter = $request->get('filter', 'upcoming');

        // Optional custom date range filter (either end may be omitted)
        $dateFrom = $this->parseDate($request->get('date_from'))?->startOfDay();
        $dateTo = $this->parseDate($request->get('date_to'))?->endOfDay();
        if ($dateFrom && $dateTo && $dateFrom->gt($dateTo)) {
            [$dateFrom, $dateTo] = [$dateTo->copy()->startOfDay(), $dateFrom->copy()->endOfDay()];
        }
        if ($dateFrom || $dateTo) {
            $filter = 'range';
        }

        $query = FollowUp::where('organization_id', $orgId)
            ->with(['lead', 'user']);

        // Filter by current user (agents see only theirs, admins see all)
        if (!auth()->user()->isAdmin()) {
            $query->where('user_id', $userId);
        }

        // Linked from a lead's page: every follow-up for that lead, whatever its date bucket.
        if ($request->filled('lead')) {
            $query->where('lead_id', (int) $request->input('lead'));
            $filter = 'all';
        }

        if ($filter === 'range') {
            if ($dateFrom) {
                $query->where('scheduled_at', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->where('scheduled_at', '<=', $dateTo);
            }
        } elseif ($filter !== 'all') {
            switch ($filter) {
                case 'today':
                    $query->whereDate('scheduled_at', today())->where('status', 'pending');
                    break;
                case 'overdue':
                    $query->where('scheduled_at', '<', now())->where('status', 'pending');
                    break;
                case 'upcoming':
                    $query->where('scheduled_at', '>=', now())->where('status', 'pending');
                    break;
                case 'completed':
                    $query->where('status', 'done');
                    break;
                default:
                    $query->where('status', 'pending');
            }
        }

        $followUps = $query->orderBy('scheduled_at')
            ->paginate(25)
            ->withQueryString();

        // Empty-state copy per filter (kept out of the Blade template: list destructuring
        // inside a @php block is fragile across Blade/PHP versions).
        $rangeLabel = $dateFrom && $dateTo
            ? ($dateFrom->isSameDay($dateTo) ? $dateFrom->format('d M Y') : $dateFrom->format('d M Y') . ' – ' . $dateTo->format('d M Y'))
            : ($dateFrom ? 'from ' . $dateFrom->format('d M Y') : ($dateTo ? 'up to ' . $dateTo->format('d M Y') : ''));
        [$emptyIcon, $emptyTitle] = match ($filter) {
            'overdue' => ['sparkles', 'No overdue follow-ups'],
            'completed' => ['inbox', 'No completed follow-ups yet'],
            'today' => ['calendar', 'No follow-ups for today'],
            'range' => ['calendar', 'No follow-ups ' . $rangeLabel],
            default => ['calendar', 'No upcoming follow-ups'],
        };

        $rangeClass = $filter === 'range' ? 'border-blue-500 ring-1 ring-blue-500' : '';

        return view('follow-ups.index', compact('followUps', 'filter', 'dateFrom', 'dateTo', 'rangeLabel', 'emptyIcon', 'emptyTitle', 'rangeClass'));
    }

    protected function parseDate(?string $value): ?\Illuminate\Support\Carbon
    {
        if (!$value) {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Store a new follow-up
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'lead_id' => 'required|exists:leads,id',
            'type' => 'required|in:call,whatsapp,email,meeting,other',
            'scheduled_at' => 'required|date|after:now',
            'notes' => 'nullable|string|max:1000',
        ]);

        $lead = Lead::findOrFail($request->lead_id);

        if ($lead->organization_id !== $this->organizationId()) {
            abort(403);
        }

        $followUp = FollowUp::create([
            'organization_id' => $this->organizationId(),
            'lead_id' => $request->lead_id,
            'user_id' => auth()->id(),
            'type' => $request->type,
            'scheduled_at' => $request->scheduled_at,
            'notes' => $request->notes,
            'status' => 'pending',
        ]);

        // Update lead's next follow-up
        $lead->update(['next_follow_up_at' => $request->scheduled_at]);

        // Log activity
        $this->leadService->logActivity(
            $lead,
            auth()->id(),
            'follow_up_scheduled',
            ucfirst($request->type) . ' follow-up scheduled for ' . $followUp->scheduled_at->format('d M Y, h:i A')
        );

        return back()->with('success', 'Follow-up scheduled.');
    }

    /**
     * Ensure the current user is allowed to act on this follow-up.
     *
     * Guards against IDOR (OWASP A01 - Broken Access Control): follow-ups must
     * belong to the caller's organization, and non-admins may only touch their
     * own.
     */
    protected function authorizeFollowUp(FollowUp $followUp): void
    {
        if ($followUp->organization_id !== $this->organizationId()) {
            abort(403);
        }

        if (!auth()->user()->isAdmin() && $followUp->user_id !== auth()->id()) {
            abort(403);
        }
    }

    /**
     * Mark follow-up as done
     */
    public function markDone(Request $request, FollowUp $followUp): RedirectResponse
    {
        $this->authorizeFollowUp($followUp);

        $request->validate([
            'outcome' => 'nullable|string|max:1000',
        ]);

        $followUp->update([
            'status' => 'done',
            'completed_at' => now(),
            'outcome' => $request->outcome,
        ]);

        // Log activity
        $this->leadService->logActivity(
            $followUp->lead,
            auth()->id(),
            'follow_up_done',
            ucfirst($followUp->type) . ' follow-up completed' . ($request->outcome ? ': ' . $request->outcome : '')
        );

        return back()->with('success', 'Follow-up marked as done.');
    }

    /**
     * Reschedule follow-up
     */
    public function reschedule(Request $request, FollowUp $followUp): RedirectResponse
    {
        $this->authorizeFollowUp($followUp);

        $request->validate([
            'scheduled_at' => 'required|date|after:now',
        ]);

        $followUp->update([
            'scheduled_at' => $request->scheduled_at,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Follow-up rescheduled.');
    }
}