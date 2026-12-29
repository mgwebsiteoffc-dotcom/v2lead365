<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadSignal;
use App\Services\IndustryService;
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
        protected IndustryService $industries,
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

        $organization = $owner->organization_id ? \App\Models\Organization::find($owner->organization_id) : null;
        $rules = $this->signals->rules($owner);

        return view('intent-signals.index', [
            'rules' => $rules,
            'signals' => $signals,
            'leads' => $leads,
            'hotThreshold' => 70,
            'industryLabel' => $this->industries->industryLabel($organization),
            'presetKeys' => array_keys($this->industries->intentSignalPreset($organization)),
            'library' => $this->industries->intentSignalLibrary($organization, $rules->keys()->all()),
            'libraryDescriptions' => collect((array) config('leadflow.intent_signal_library'))->map(fn ($d) => (string) ($d[2] ?? ''))->all(),
        ]);
    }

    public function updateRules(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'points' => 'array',
            'points.*' => 'nullable|integer|min:-100,max:100',
            'enabled' => 'nullable|array',
            'enabled.*' => 'string',
            'labels' => 'nullable|array',
            'labels.*' => 'nullable|string|max:80',
            'remove' => 'nullable|array',
            'remove.*' => 'string',
        ]);

        $this->signals->updateRules($this->owner(), $validated['points'] ?? [], $validated['enabled'] ?? [], $validated['labels'] ?? [], $validated['remove'] ?? []);

        return back()->with('success', 'Scoring rules saved. Every lead is re-scored with the new points the next time it is opened.');
    }

    /** Add a signal: a library key (industry-specific) or a custom label. */
    public function storeRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'key' => 'nullable|string|max:64',
            'label' => 'nullable|string|max:80',
            'points' => 'nullable|integer|min:-100,max:100',
        ], [
            'points.min' => 'Points must be between -100 and 100.',
            'points.max' => 'Points must be between -100 and 100.',
        ]);

        $owner = $this->owner();
        $organization = $owner->organization_id ? \App\Models\Organization::find($owner->organization_id) : null;
        $libraryKey = $validated['key'] ?? '';
        $known = $libraryKey !== '' && isset(config('leadflow.intent_signal_library')[$libraryKey]);

        if ($known) {
            // Only library signals that fit this industry can be added by key.
            abort_unless(array_key_exists($libraryKey, $this->industries->intentSignalLibrary($organization, $this->signals->rules($owner)->keys()->all())), 422);
            $rule = $this->signals->addRule($owner, (string) $validated['label'], (int) ($validated['points'] ?? 0), $libraryKey);

            return back()->with('success', '"' . $rule->label . '" added to your intent signals.');
        }

        $label = trim((string) ($validated['label'] ?? ''));

        if ($label === '') {
            return back()->with('error', 'Type a name for the new signal (or pick one from the list).');
        }

        $rule = $this->signals->addRule($owner, $label, (int) ($validated['points'] ?? 0));

        return back()->with('success', '"' . $rule->label . '" added to your intent signals. Fire it from the simulator or from your website / WhatsApp automations.');
    }

    public function destroyRule(\App\Models\IntentScoringRule $rule): RedirectResponse
    {
        abort_if($rule->user_id !== $this->owner()->id, 403);

        $this->signals->removeRule($this->owner(), $rule);

        return back()->with('success', 'Signal removed. ' . ($rule->isCustom() ? '' : 'It is part of your industry preset — add it back anytime from the library below.'));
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
