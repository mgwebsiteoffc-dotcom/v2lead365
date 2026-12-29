<?php

namespace App\Http\Controllers;

use App\Models\AssignmentRule;
use App\Models\EscalationEvent;
use App\Models\Lead;
use App\Models\RepAvailability;
use App\Services\SpeedToLeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** "Speed-to-Lead & Smart Routing" settings, ladder simulation, rules and availability. */
class SpeedToLeadController extends Controller
{
    public function __construct(protected SpeedToLeadService $routing) {}

    public function index(): View
    {
        $owner = $this->owner();
        $me = auth()->user();
        $settings = $this->routing->settings($owner);
        $reps = $this->routing->reps($owner);

        $availability = $reps->mapWithKeys(fn ($rep) => [$rep->id => RepAvailability::for($rep)]);
        $waiting = $reps->mapWithKeys(fn ($rep) => [$rep->id => $this->routing->waitingCount($rep->id)]);

        $leads = Lead::query()
            ->when($owner->organization_id, fn ($q) => $q->where('organization_id', $owner->organization_id))
            ->whereNotNull('lead_score')
            ->orderByDesc('lead_score')
            ->limit(10)
            ->get();

        // Catch up ladders whose next step is due (needed on the sync queue driver).
        $this->routing->tickAll($owner->id);

        $events = EscalationEvent::where('user_id', $owner->id)->latest()->limit(15)->get();

        return view('speed-to-lead.index', [
            'settings' => $settings,
            'reps' => $reps,
            'availability' => $availability,
            'waiting' => $waiting,
            'rules' => AssignmentRule::where('user_id', $owner->id)->orderBy('type')->orderByDesc('priority')->get(),
            'leads' => $leads,
            'events' => $events,
            'myAvailability' => $me->id !== $owner->id ? RepAvailability::for($me) : null,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $settings = $this->routing->settings($this->owner());

        $validated = $request->validate([
            'enabled' => 'sometimes|boolean',
            'rep_minutes' => 'required|integer|min:1,max:120',
            'manager_minutes' => 'required|integer|min:2,max:240',
            'owner_minutes' => 'required|integer|min:5,max:480',
            'manager_phone' => 'nullable|string|max:32',
            'owner_auto_reply' => 'sometimes|boolean',
            'owner_auto_reply_text' => 'nullable|string|max:500',
            'smart_assignment' => 'sometimes|boolean',
            'language_match' => 'sometimes|boolean',
            'area_routing' => 'sometimes|boolean',
            'workload_limit' => 'required|integer|min:1,max:20',
        ]);

        $settings->fill([
            'enabled' => $request->boolean('enabled'),
            'rep_minutes' => (int) $validated['rep_minutes'],
            'manager_minutes' => (int) $validated['manager_minutes'],
            'owner_minutes' => (int) $validated['owner_minutes'],
            'manager_phone' => $validated['manager_phone'] ?: null,
            'owner_auto_reply' => $request->boolean('owner_auto_reply'),
            'owner_auto_reply_text' => $validated['owner_auto_reply_text'] ?: SpeedToLeadService::DEFAULT_AUTO_REPLY,
            'smart_assignment' => $request->boolean('smart_assignment'),
            'language_match' => $request->boolean('language_match'),
            'area_routing' => $request->boolean('area_routing'),
            'workload_limit' => (int) $validated['workload_limit'],
        ])->save();

        return back()->with('success', 'Speed-to-lead settings saved.');
    }

    public function storeRule(Request $request): RedirectResponse
    {
        $owner = $this->owner();

        $validated = $request->validate([
            'type' => 'required|in:language,area',
            'match_value' => 'required|string|max:64',
            'rep_user_id' => 'required|integer|exists:users,id',
        ]);

        abort_unless($this->routing->reps($owner)->contains('id', (int) $validated['rep_user_id']), 403);

        AssignmentRule::create([
            'user_id' => $owner->id,
            'type' => $validated['type'],
            'match_value' => $validated['match_value'],
            'rep_user_id' => (int) $validated['rep_user_id'],
            'priority' => (int) AssignmentRule::where('user_id', $owner->id)->max('priority') + 1,
        ]);

        return back()->with('success', 'Assignment rule added.');
    }

    public function destroyRule(AssignmentRule $rule): RedirectResponse
    {
        abort_if($rule->user_id !== $this->owner()->id, 403);
        $rule->delete();

        return back()->with('success', 'Assignment rule removed.');
    }

    /** Rep marks themselves busy / available for hot leads. */
    public function availability(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:available,busy,off',
            'minutes' => 'nullable|integer|min:5,max:480',
        ]);

        $me = auth()->user();
        $availability = RepAvailability::for($me);
        $availability->update([
            'status' => $validated['status'],
            'until' => $validated['status'] === 'available' ? null : (! empty($validated['minutes']) ? now()->addMinutes((int) $validated['minutes']) : null),
        ]);

        return back()->with('success', 'Your availability is now ' . ucfirst($validated['status']) . '.');
    }

    /** Live simulation: run the ladder on a real lead with accelerated timings. */
    public function simulate(Request $request): JsonResponse
    {
        $owner = $this->owner();

        $validated = $request->validate(['lead_id' => 'required|integer']);

        $lead = Lead::when($owner->organization_id, fn ($q) => $q->where('organization_id', $owner->organization_id))->findOrFail($validated['lead_id']);

        // Close any earlier simulation on this lead so the demo always restarts clean.
        EscalationEvent::where('lead_id', $lead->id)->where('simulated', true)->where('status', 'waiting')->update(['status' => 'resolved', 'resolved_at' => now(), 'resolved_by' => 'reset']);

        $event = $this->routing->start($lead, null, true);

        if (! $event) {
            return response()->json(['ok' => false, 'error' => 'Could not start the simulation — this lead has no organisation owner.'], 422);
        }

        return response()->json(['ok' => true, 'event' => $this->eventPayload($event->fresh())]);
    }

    public function simulateResolve(EscalationEvent $event): JsonResponse
    {
        abort_if($event->user_id !== $this->owner()->id, 403);

        $this->routing->resolve($event->lead, 'simulation');

        return response()->json(['ok' => true, 'event' => $this->eventPayload($event->fresh())]);
    }

    public function status(EscalationEvent $event): JsonResponse
    {
        abort_if($event->user_id !== $this->owner()->id, 403);

        // The sync queue driver cannot delay jobs — escalate here when due.
        $this->routing->tick($event->fresh());

        return response()->json(['event' => $this->eventPayload($event->fresh())]);
    }

    protected function eventPayload(EscalationEvent $event): array
    {
        return [
            'id' => $event->id,
            'level' => $event->level,
            'status' => $event->status,
            'rep' => $event->rep?->name,
            'lead' => $event->lead?->name,
            'rep_notified_at' => $event->rep_notified_at?->toIso8601String(),
            'manager_notified_at' => $event->manager_notified_at?->toIso8601String(),
            'owner_notified_at' => $event->owner_notified_at?->toIso8601String(),
            'resolved_at' => $event->resolved_at?->toIso8601String(),
            'simulated' => (bool) $event->simulated,
            'manager_in' => $event->simulated ? 12 : max(1, (int) $this->routing->settings($this->owner())->manager_minutes) * 60,
            'owner_in' => $event->simulated ? 30 : max(1, (int) $this->routing->settings($this->owner())->owner_minutes) * 60,
        ];
    }

    protected function owner()
    {
        return auth()->user()->getBusinessOwner() ?? auth()->user();
    }
}
