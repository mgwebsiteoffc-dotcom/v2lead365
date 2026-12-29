<?php

namespace App\Services;

use App\Jobs\EscalateHotLeadJob;
use App\Models\AiQualificationSettings;
use App\Models\AssignmentRule;
use App\Models\EscalationEvent;
use App\Models\EscalationSetting;
use App\Models\Lead;
use App\Models\RepAvailability;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Speed-to-Lead & Smart Routing (prototype V2).
 *
 * When a lead turns hot the AI has already replied; this service makes sure a
 * human follows up before the intent cools:
 *   level 1  the assigned rep is notified immediately
 *   level 2  no reply after N minutes → manager alerted, next rep offered
 *   level 3  no reply after M minutes → owner alerted (+ optional WhatsApp to the lead)
 * Replying to the lead (hot queue or inbox) resolves the event.
 */
class SpeedToLeadService
{
    public const DEFAULT_AUTO_REPLY = 'Hi {name}, our team will call you shortly. Thank you for your patience!';

    public function __construct(protected NotificationService $notifications) {}

    public function settings(User $owner): EscalationSetting
    {
        return EscalationSetting::firstOrCreate(['user_id' => $owner->id], [
            'enabled' => true, 'owner_auto_reply' => true, 'owner_auto_reply_text' => self::DEFAULT_AUTO_REPLY,
            'smart_assignment' => true, 'language_match' => true, 'area_routing' => true,
        ]);
    }

    /** Reps that can take leads for this owner (organisation members, not the owner). */
    public function reps(User $owner): Collection
    {
        return User::where('organization_id', $owner->organization_id)
            ->where('id', '!=', $owner->id)
            ->whereIn('role', ['agent', 'manager', 'admin'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /** Number of hot leads currently waiting on a rep. */
    public function waitingCount(?int $repId): int
    {
        if (! $repId) {
            return 0;
        }

        return EscalationEvent::where('rep_user_id', $repId)->where('status', 'waiting')->count();
    }

    public function isAvailable(User $rep): bool
    {
        $availability = RepAvailability::for($rep);

        if ($availability->until && $availability->until->isPast()) {
            $availability->update(['status' => 'available', 'until' => null]);
        }

        return $availability->status === 'available';
    }

    /**
     * Pick the rep most likely to close this lead: language / area rules first,
     * then workload and availability, then round-robin by whoever has the
     * fewest waiting hot leads.
     */
    public function pickRep(Lead $lead, User $owner, ?Collection $reps = null): ?User
    {
        $reps ??= $this->reps($owner);

        if ($reps->isEmpty()) {
            return null;
        }

        $settings = $this->settings($owner);
        $rules = AssignmentRule::where('user_id', $owner->id)->where('enabled', true)->orderByDesc('priority')->get();
        $meta = is_array($lead->meta_data) ? $lead->meta_data : [];
        $language = strtolower((string) ($meta['language'] ?? $meta['ai']['language'] ?? ''));
        $city = strtolower(trim((string) $lead->city));

        if ($settings->smart_assignment) {
            foreach ($rules as $rule) {
                if ($rule->type === 'language' && ! $settings->language_match) {
                    continue;
                }
                if ($rule->type === 'area' && ! $settings->area_routing) {
                    continue;
                }

                $match = strtolower($rule->match_value);
                $hit = $rule->type === 'language'
                    ? ($language !== '' && str_contains($language, $match))
                    : ($city !== '' && ($city === $match || str_contains($city, $match)));

                if ($hit) {
                    $rep = $reps->firstWhere('id', $rule->rep_user_id);
                    if ($rep && $this->canTake($rep, $settings)) {
                        return $rep;
                    }
                }
            }
        }

        // Workload + availability, then round-robin by fewest waiting.
        return $reps
            ->filter(fn (User $rep) => $this->canTake($rep, $settings))
            ->sortBy(fn (User $rep) => $this->waitingCount($rep->id) + ($rep->id % 7) * 0.01)
            ->first();
    }

    protected function canTake(User $rep, EscalationSetting $settings): bool
    {
        return $this->isAvailable($rep) && $this->waitingCount($rep->id) < max(1, (int) $settings->workload_limit);
    }

    /** Start the ladder for a lead that just became hot. */
    public function start(Lead $lead, ?User $rep = null, bool $simulated = false): ?EscalationEvent
    {
        $owner = $this->ownerOf($lead);

        if (! $owner) {
            return null;
        }

        $settings = $this->settings($owner);

        if (! $settings->enabled && ! $simulated) {
            return null;
        }

        if (! $simulated && EscalationEvent::where('lead_id', $lead->id)->where('status', 'waiting')->exists()) {
            return EscalationEvent::where('lead_id', $lead->id)->where('status', 'waiting')->latest()->first();
        }

        $rep ??= $lead->assigned_to ? User::find($lead->assigned_to) : null;
        $rep ??= $this->pickRep($lead, $owner);

        $event = EscalationEvent::create([
            'lead_id' => $lead->id,
            'user_id' => $owner->id,
            'rep_user_id' => $rep?->id,
            'level' => 1,
            'status' => 'waiting',
            'simulated' => $simulated,
            'rep_notified_at' => now(),
        ]);

        if ($rep) {
            $lead->forceFill(['assigned_to' => $rep->id])->save();
            $this->notify($rep, '🔥 Hot lead waiting', "{$lead->name} is hot (score " . (int) ($lead->lead_score ?? 0) . ") and needs a reply now.", $lead);
        }

        // Delayed jobs only work with a real queue worker. With the default
        // `sync` driver Laravel ignores ->delay() and escalates the whole ladder
        // at once, so those installations rely on tick() (called whenever the
        // ladder is polled or the page is opened) instead.
        if (config('queue.default') !== 'sync') {
            [$m2, $m3] = $this->delays($event, $settings);

            EscalateHotLeadJob::dispatch($event, 2)->delay(now()->addSeconds($m2))->onQueue('default');
            EscalateHotLeadJob::dispatch($event, 3)->delay(now()->addSeconds($m3))->onQueue('default');
        }

        return $event;
    }

    /** @return array{0: int, 1: int} seconds until the manager / owner step */
    protected function delays(EscalationEvent $event, EscalationSetting $settings): array
    {
        // Accelerated timings (12 s / 30 s) for the live simulation; real minutes otherwise.
        return $event->simulated
            ? [12, 30]
            : [max(1, (int) $settings->manager_minutes) * 60, max(1, (int) $settings->owner_minutes) * 60];
    }

    /**
     * Advance a waiting event to the steps that are due by now. Safe to call
     * repeatedly: escalate() ignores levels already reached.
     */
    public function tick(?EscalationEvent $event): void
    {
        if (! $event || $event->status !== 'waiting' || ! $event->rep_notified_at) {
            return;
        }

        $owner = $event->user_id ? User::find($event->user_id) : null;

        if (! $owner) {
            return;
        }

        [$m2, $m3] = $this->delays($event, $this->settings($owner));
        $elapsed = now()->getTimestamp() - $event->rep_notified_at->getTimestamp();

        if ($elapsed >= $m3) {
            $this->escalate($event, 2);
            $this->escalate($event->fresh(), 3);
        } elseif ($elapsed >= $m2) {
            $this->escalate($event, 2);
        }
    }

    /** Catch up every waiting event of an organisation (page load / poll). */
    public function tickAll(int $ownerId): void
    {
        EscalationEvent::where('user_id', $ownerId)->where('status', 'waiting')->get()->each(fn ($e) => $this->tick($e));
    }

    public function escalate(?EscalationEvent $event, int $level): void
    {
        if (! $event || $event->status !== 'waiting' || $event->level >= $level) {
            return;
        }

        $owner = $event->user_id ? User::find($event->user_id) : null;
        $lead = $event->lead;

        if (! $owner || ! $lead) {
            return;
        }

        $settings = $this->settings($owner);

        if ($level === 2) {
            $event->forceFill(['level' => 2, 'manager_notified_at' => now()])->save();

            // Re-offer to the next available rep.
            $next = $this->pickRep($lead, $owner, $this->reps($owner)->where('id', '!=', $event->rep_user_id)->values());

            if ($next) {
                $event->forceFill(['rep_user_id' => $next->id])->save();
                $lead->forceFill(['assigned_to' => $next->id])->save();
                $this->notify($next, '🔥 Hot lead re-offered', "{$lead->name} was waiting with no reply — it is yours now.", $lead);
            }

            $managers = User::where('organization_id', $owner->organization_id)->whereIn('role', ['manager', 'admin'])->where('id', '!=', $owner->id)->get();

            foreach ($managers as $manager) {
                $this->notify($manager, 'Hot lead waiting ' . (int) $settings->manager_minutes . ' min', "{$lead->name} has had no reply" . ($event->rep ? ' from ' . $event->rep->name : '') . '. Please nudge.', $lead);
            }

            return;
        }

        if ($level === 3) {
            $event->forceFill(['level' => 3, 'owner_notified_at' => now(), 'status' => 'breached'])->save();
            $this->notify($owner, '⚠️ Hot lead breached the 15-min SLA', "{$lead->name} is still waiting for a human reply.", $lead);

            if ($settings->owner_auto_reply) {
                $this->autoReplyToLead($lead, $owner, $settings);
            }
        }
    }

    /** The rep replied — stop the ladder. */
    public function resolve(Lead $lead, ?string $by = null): void
    {
        EscalationEvent::where('lead_id', $lead->id)->where('status', 'waiting')->update([
            'status' => 'resolved', 'resolved_at' => now(), 'resolved_by' => $by,
        ]);
    }

    /** A human replied on this conversation — stop any ladder for its lead. */
    public function resolveByConversation(int $conversationId, ?string $by = null): void
    {
        try {
            $leadIds = Lead::where('meta_data->whatsapp->conversation_id', (string) $conversationId)->pluck('id')->all();
        } catch (\Throwable) {
            $leadIds = [];
        }

        if ($leadIds === []) {
            return;
        }

        EscalationEvent::whereIn('lead_id', $leadIds)->where('status', 'waiting')->update([
            'status' => 'resolved', 'resolved_at' => now(), 'resolved_by' => $by,
        ]);
    }

    /** Start the ladder when a lead's score crosses the hot threshold. */
    public function startIfHot(Lead $lead, int $previousScore = 0): ?EscalationEvent
    {
        $owner = $this->ownerOf($lead);
        $threshold = $owner ? (int) (AiQualificationSettings::where('user_id', $owner->id)->value('hot_threshold') ?? 70) : 70;
        $score = (int) ($lead->lead_score ?? 0);

        if ($score < $threshold || $previousScore >= $threshold) {
            return null;
        }

        return $this->start($lead);
    }

    /** Keep the lead warm while the team scrambles: WhatsApp from the business number. */
    protected function autoReplyToLead(Lead $lead, User $owner, EscalationSetting $settings): void
    {
        $conversationId = $lead->meta_data['whatsapp']['conversation_id'] ?? null;
        $conversation = $conversationId ? \App\Models\Conversation::with('whatsappAccount', 'contact', 'user')->find($conversationId) : null;

        if (! $conversation?->whatsappAccount || ! $conversation?->contact) {
            return;
        }

        $text = str_replace('{name}', $lead->name ?? 'there', $settings->owner_auto_reply_text ?: self::DEFAULT_AUTO_REPLY);

        try {
            app(MessageService::class)->sendText($conversation->user ?? $owner, $conversation->whatsappAccount, $conversation->contact, $text, 'escalation');
        } catch (\Throwable $e) {
            \Log::warning('Escalation auto-reply not sent: ' . $e->getMessage());
        }
    }

    protected function notify(User $to, string $title, string $message, Lead $lead): void
    {
        $this->notifications->send($to, $title, $message, 'hot_lead', route('leads.hot', ['lead' => $lead->id]), [
            'lead_id' => $lead->id,
            'score' => (int) ($lead->lead_score ?? 0),
        ]);
    }

    protected function ownerOf(Lead $lead): ?User
    {
        if (! $lead->organization_id) {
            return null;
        }

        return User::where('organization_id', $lead->organization_id)->whereIn('role', ['admin', 'manager'])->orderBy('id')->first();
    }
}
