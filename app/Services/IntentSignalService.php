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
 * Every click, download, revisit or reply is written to lead_signals with the
 * points the owner's rules give it. LeadScoringService folds the signal total
 * into lead_score, so reps always see *why* a lead is Hot on its timeline.
 */
class IntentSignalService
{
    public const MAX_SIGNAL_POINTS = 40;

    /** The owner's rules, seeded with the defaults on first use. */
    public function rules(User $owner)
    {
        $this->syncDefaults($owner);

        return IntentScoringRule::where('user_id', $owner->id)->get()->keyBy('key');
    }

    public function syncDefaults(User $owner): void
    {
        $existing = IntentScoringRule::where('user_id', $owner->id)->pluck('key')->all();

        foreach (IntentScoringRule::DEFAULTS as $key => [$label, $points]) {
            if (! in_array($key, $existing, true)) {
                IntentScoringRule::create([
                    'user_id' => $owner->id, 'key' => $key, 'label' => $label, 'points' => $points, 'enabled' => true,
                ]);
            }
        }

    }

    /** $enabled is the list of rule keys that stay switched on. */
    public function updateRules(User $owner, array $points, array $enabled): void
    {
        $this->syncDefaults($owner);

        foreach (IntentScoringRule::where('user_id', $owner->id)->get() as $rule) {
            $rule->update([
                'points' => (int) ($points[$rule->key] ?? $rule->points),
                'enabled' => in_array($rule->key, $enabled, true),
            ]);
        }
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
