<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadSignal;
use App\Services\IntentSignalService;
use App\Services\LeadScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * "Intent Signals — why scores move" (prototype V3): the signal feed, a
 * simulator that fires a signal at a real lead, and the owner-editable rules.
 */
class IntentSignalController extends Controller
{
    public function __construct(
        protected IntentSignalService $signals,
        protected LeadScoringService $scoring,
    ) {}

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $organizationId = $owner->organization_id;

        $leads = Lead::query()
            ->when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->latest()
            ->limit(12)
            ->get();

        $signals = Schema::hasTable('lead_signals')
            ? LeadSignal::query()
                ->when($organizationId, fn ($q) => $q->whereHas('lead', fn ($l) => $l->where('organization_id', $organizationId)))
                ->with('lead:id,name,phone,lead_score')
                ->latest()
                ->limit(30)
                ->get()
            : collect();

        return view('intent-signals.index', [
            'rules' => $this->signals->rules($owner),
            'signals' => $signals,
            'leads' => $leads,
            'hotThreshold' => 70,
        ]);
    }

    public function updateRules(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'points' => 'array',
            'points.*' => 'nullable|integer|min:-100,max:100',
            'enabled' => 'nullable|array',
            'enabled.*' => 'string',
        ]);

        $this->signals->updateRules($this->owner(), $validated['points'] ?? [], $validated['enabled'] ?? []);

        return back()->with('success', 'Scoring rules saved. Every lead is re-scored with the new points the next time it is opened.');
    }

    /** Fire a signal at a lead (simulator). Returns the new score and label. */
    public function simulate(Request $request): JsonResponse
    {
        $owner = $this->owner();
        $organizationId = $owner->organization_id;

        $validated = $request->validate([
            'lead_id' => 'required|integer',
            'key' => 'required|string',
            'note' => 'nullable|string|max:255',
        ]);

        $lead = Lead::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))->findOrFail($validated['lead_id']);

        $signal = $this->signals->record($lead, $validated['key'], $validated['note'] ?? null, ['source' => 'simulator']);

        if (! $signal) {
            return response()->json(['ok' => false, 'error' => 'Unknown signal.'], 422);
        }

        $lead->refresh();
        $score = (int) ($lead->lead_score ?? 0);

        return response()->json([
            'ok' => true,
            'lead' => ['id' => $lead->id, 'name' => $lead->name, 'score' => $score, 'label' => $this->scoring->label($score)],
            'signal' => ['key' => $signal->key, 'label' => $signal->label, 'points' => $signal->points],
            'reasons' => is_string($lead->score_reasons) ? json_decode($lead->score_reasons, true) : ($lead->score_reasons ?? []),
        ]);
    }

    protected function owner()
    {
        return auth()->user()->getBusinessOwner() ?? auth()->user();
    }
}
