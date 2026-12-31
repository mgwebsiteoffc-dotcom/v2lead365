<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\IntentScoringRule;
use App\Models\Lead;
use App\Models\LeadSignal;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * Intent signals (prototype "Intent Signals — why scores move").
 *
 * A signal the app records (a completed WhatsApp flow, a booked visit, a budget
 * given in chat) is written to lead_signals with the points the owner's rules give it. LeadScoringService folds the signal total
 * into lead_score, so reps always see *why* a lead is Hot on its timeline.
 */
class IntentSignalService
{
    public const MAX_SIGNAL_POINTS = 40;

    public function __construct(protected IndustryService $industries) {}

    /** The owner's rules in preset order, then custom ones — seeded on first use. */
    public function rules(User $owner)
    {
        $this->syncDefaults($owner);

        $order = array_keys($this->industries->intentSignalPreset($this->organization($owner)));

        return IntentScoringRule::where('user_id', $owner->id)->get()
            ->sortBy(fn ($rule) => ($i = array_search($rule->key, $order, true)) === false ? 1000 + $rule->id : $i)
            ->values()
            ->keyBy('key');
    }

    /**
     * Seed the industry preset for owners that have no rules yet, and re-label
     * rules that still carry a pre-industry default label the admin never edited.
     */
    public function syncDefaults(User $owner): void
    {
        $organization = $this->organization($owner);
        $preset = $this->industries->intentSignalPreset($organization) ?: IntentScoringRule::DEFAULTS;
        $hidden = $this->industries->hiddenIntentSignals($organization);
        $existing = IntentScoringRule::where('user_id', $owner->id)->get()->keyBy('key');

        foreach ($preset as $key => $definition) {
            [$label, $points] = $definition;

            if (! $existing->has($key)) {
                if (in_array($key, $hidden, true)) {
                    continue;
                }

                IntentScoringRule::create([
                    'user_id' => $owner->id, 'key' => $key, 'label' => (string) $label, 'points' => (int) $points, 'enabled' => true,
                ]);

                continue;
            }

            $rule = $existing->get($key);
            $legacy = IntentScoringRule::LEGACY_LABELS[$key] ?? null;

            if ($legacy !== null && $rule->label === $legacy && $label !== $legacy) {
                $rule->update(['label' => (string) $label]);
            }
        }
    }

    /**
     * Save points, enabled flags and labels. $labels is key => new label
     * (blank = keep). Rules the admin removed from the list are deleted unless
     * they are part of the industry preset (those are hidden instead).
     */
    public function updateRules(User $owner, array $points, array $enabled, array $labels = [], array $removed = []): void
    {
        $this->syncDefaults($owner);

        foreach (IntentScoringRule::where('user_id', $owner->id)->get() as $rule) {
            if (in_array($rule->key, $removed, true)) {
                $this->removeRule($owner, $rule);

                continue;
            }

            $label = trim((string) ($labels[$rule->key] ?? ''));

            $rule->update([
                'points' => (int) ($points[$rule->key] ?? $rule->points),
                'enabled' => in_array($rule->key, $enabled, true),
                'label' => $label !== '' ? mb_substr($label, 0, 80) : $rule->label,
            ]);
        }
    }

    /** Add a library signal (known key) or a brand-new custom signal. */
    public function addRule(User $owner, string $label, int $points, ?string $key = null): IntentScoringRule
    {
        $organization = $this->organization($owner);
        $library = (array) config('leadflow.intent_signal_library', []);
        $key = $key !== null && isset($library[$key]) ? $key : $this->uniqueKey($owner, $label);
        $label = trim($label) !== '' ? trim($label) : (string) ($library[$key][0] ?? 'Custom signal');
        $points = $points !== 0 ? $points : (int) ($library[$key][1] ?? 0);

        $rule = IntentScoringRule::updateOrCreate(
            ['user_id' => $owner->id, 'key' => $key],
            ['label' => mb_substr($label, 0, 80), 'points' => max(-100, min(100, $points)), 'enabled' => true]
        );

        // Adding a preset signal back means it is no longer hidden.
        $hidden = $this->industries->hiddenIntentSignals($organization);

        if ($organization && in_array($key, $hidden, true)) {
            $settings = is_array($organization->settings) ? $organization->settings : [];
            $settings['intent_signals_hidden'] = array_values(array_diff($hidden, [$key]));
            $organization->forceFill(['settings' => $settings])->save();
        }

        return $rule;
    }

    public function removeRule(User $owner, IntentScoringRule $rule): void
    {
        if ($rule->user_id !== $owner->id) {
            return;
        }

        $organization = $this->organization($owner);

        if ($rule->isCustom() || $organization === null) {
            $rule->delete();

            return;
        }

        // Preset signals are hidden rather than deleted, so syncDefaults() does not bring them back.
        $this->industries->hideIntentSignal($organization, $rule->key);
        $rule->delete();
    }

    protected function uniqueKey(User $owner, string $label): string
    {
        $base = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($label)), '_') ?: 'custom_signal';
        $key = $base;
        $i = 2;

        while (IntentScoringRule::where('user_id', $owner->id)->where('key', $key)->exists() || config('leadflow.intent_signal_library.' . $key) !== null) {
            $key = $base . '_' . $i++;
        }

        return $key;
    }

    protected function organization(User $owner)
    {
        return $owner->organization_id ? \App\Models\Organization::find($owner->organization_id) : null;
    }

    public function pointsFor(User $owner, string $key): int
    {
        $rule = $this->rules($owner)->get($key);

        return $rule && $rule->enabled ? (int) $rule->points : 0;
    }

    /**
     * Log a signal on a lead and refresh its score. $note is shown on the
     * timeline next to the points (e.g. "Downloaded Price-List.pdf").
     */
    public function record(Lead $lead, string $key, ?string $note = null, array $meta = []): ?LeadSignal
    {
        $owner = $lead->organization_id
            ? User::where('organization_id', $lead->organization_id)->whereIn('role', ['admin', 'manager'])->orderBy('id')->first()
            : null;

        $rule = $owner ? $this->rules($owner)->get($key) : null;

        if (! $rule) {
            return null;
        }

        $signal = LeadSignal::create([
            'lead_id' => $lead->id,
            'user_id' => $owner?->id,
            'key' => $key,
            'label' => $rule->label,
            'points' => $rule->enabled ? (int) $rule->points : 0,
            'meta' => array_filter(['note' => $note] + $meta),
        ]);

        try {
            Activity::create([
                'organization_id' => $lead->organization_id,
                'lead_id' => $lead->id,
                'user_id' => $owner?->id,
                'type' => 'auto_notification',
                'content' => ($signal->points >= 0 ? '+' : '') . $signal->points . ' ' . $rule->label . ($note ? ' — ' . $note : ''),
                'meta' => ['signal' => $key, 'points' => $signal->points],
            ]);
        } catch (\Throwable) {
            // A missing activity table must never block lead scoring.
        }

        if (Schema::hasColumn('leads', 'lead_score')) {
            $before = (int) ($lead->lead_score ?? 0);
            $fresh = $lead->fresh();
            app(LeadScoringService::class)->scoreAndStore($fresh);

            if (Schema::hasTable('escalation_events')) {
                app(SpeedToLeadService::class)->startIfHot($fresh, $before);
            }
        }

        return $signal;
    }

    /** Sum of a lead's signal points, clamped so no single event type dominates. */
    public function totalForLead(Lead $lead): int
    {
        $sum = (int) LeadSignal::where('lead_id', $lead->id)->sum('points');

        return max(-self::MAX_SIGNAL_POINTS, min(self::MAX_SIGNAL_POINTS, $sum));
    }
}
