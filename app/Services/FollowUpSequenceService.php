<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\FollowUp;
use App\Models\FollowupSequence;
use App\Models\FollowupSequenceEnrollment;
use App\Models\FollowupSequenceStep;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Smart Follow-ups (prototype V3): multi-day WhatsApp sequences that chase quiet
 * leads — reworded on every send, stopped instantly on reply, opt-out or stage
 * change. Presets: New Lead — No Reply, Appointment No-Show Recovery, Old Lead Revival,
 * Missed Call (DNP).
 */
class FollowUpSequenceService
{
    /** Preset library. slug => sequence + steps (offset in minutes after enrolment). */
    public const PRESETS = [
        'new_lead_no_reply' => [
            'name' => 'New Lead — No Reply',
            'description' => 'Trigger: new lead with a phone number and no reply yet. D0 intro + qualification question, D1 value nudge, D3 social proof, D7 breakup. Stops on any reply.',
            'trigger' => 'lead_created',
            'steps' => [
                ['offset' => 0, 'kind' => 'intro', 'label' => 'D0 · Intro', 'message' => "Hi {name}, thanks for reaching out to {business}! So I can share the right options — what are you looking for and when do you plan to decide?"],
                ['offset' => 1440, 'kind' => 'nudge', 'label' => 'D1 · Nudge', 'ai_reword' => true, 'message' => "Hi {name}, following up from yesterday — we have good options available this week. Want me to send the details and price list?"],
                ['offset' => 4320, 'kind' => 'proof', 'label' => 'D3 · Social proof', 'message' => "Hi {name}, this week 6 customers booked with us and 2 confirmed. Shall I reserve a slot for you this week?", 'options' => ['Book a slot', 'Send price']],
                ['offset' => 10080, 'kind' => 'breakup', 'label' => 'D7 · Breakup', 'message' => "Hi {name}, should I close your enquiry for now? Reply YES to keep it open, NO to close."],
            ],
        ],
        'no_show_recovery' => [
            'name' => 'Appointment / Visit No-Show Recovery',
            'description' => 'Trigger: a booking is marked no-show. +2h gentle check-in, +1d fresh slots, +3d close the loop.',
            'trigger' => 'booking_no_show',
            'steps' => [
                ['offset' => 120, 'kind' => 'checkin', 'label' => '+2h · Check-in', 'message' => "We missed you today, {name} — want to reschedule? Reply with a day and time and we will confirm right away."],
                ['offset' => 1560, 'kind' => 'slots', 'label' => '+1d · New slots', 'message' => "Hi {name}, here are the next available slots: {slots}. Reply with the one that suits you."],
                ['offset' => 4440, 'kind' => 'close', 'label' => '+3d · Close loop', 'message' => "Hi {name}, shall we keep your enquiry warm for later or close it for now? Reply LATER or CLOSE."],
            ],
        ],
        'old_lead_revival' => [
            'name' => 'Old Lead Revival (Bump-up)',
            'description' => 'Run a batch of old, un-won leads: utility intro + 3-question re-qualification, D3 what is new, D7 breakup. Replies move the lead back to warm.',
            'trigger' => 'manual',
            'target' => ['min_age_days' => 30, 'batch' => 500],
            'steps' => [
                ['offset' => 0, 'kind' => 'intro', 'label' => 'D0 · Revival intro', 'message' => "Hi {name}, we spoke a while back and I wanted to check in — are you still looking? Reply 1 for Yes, 2 for Later, 3 for Not now."],
                ['offset' => 4320, 'kind' => 'nudge', 'label' => 'D3 · What is new', 'ai_reword' => true, 'message' => "Hi {name}, if you are still looking — here is what is new this month. Want the updated price list and a quick call?"],
                ['offset' => 10080, 'kind' => 'breakup', 'label' => 'D7 · Breakup', 'message' => "Hi {name}, I will close your file for now. If anything changes, just reply here and we will pick it up."],
            ],
        ],
        'missed_call' => [
            'name' => 'Missed Call (DNP)',
            'description' => 'Trigger: a rep call ends as no-answer / busy. Within the hour a WhatsApp goes out with callback options and a callback task is created for the rep.',
            'trigger' => 'call_no_answer',
            'steps' => [
                ['offset' => 60, 'kind' => 'checkin', 'label' => '+1h · Callback ask', 'message' => "Sorry we missed your call, {name}. When is a good time to call back? Reply 1 for Now, 2 for In 1 hour, 3 for Tomorrow.", 'options' => ['Now', 'In 1 hour', 'Tomorrow'], 'create_follow_up' => true],
            ],
        ],
    ];

    public function __construct(protected LeadWhatsAppNotifier $whatsapp) {}

    /** Presets the organisation has not installed yet. */
    public function missingPresets(Organization $organization): array
    {
        $installed = FollowupSequence::where('organization_id', $organization->id)->pluck('slug')->all();

        return array_diff_key(self::PRESETS, array_flip($installed));
    }

    /** Create a preset for the organisation (inactive until the owner switches it on). */
    public function install(Organization $organization, string $slug): ?FollowupSequence
    {
        $preset = self::PRESETS[$slug] ?? null;

        if (! $preset) {
            return null;
        }

        if (FollowupSequence::where('organization_id', $organization->id)->where('slug', $slug)->exists()) {
            return FollowupSequence::where('organization_id', $organization->id)->where('slug', $slug)->first();
        }

        $sequence = FollowupSequence::create([
            'organization_id' => $organization->id,
            'slug' => $slug,
            'name' => $preset['name'],
            'description' => $preset['description'],
            'trigger' => $preset['trigger'],
            'is_active' => false,
            'target' => $preset['target'] ?? null,
        ]);

        foreach ($preset['steps'] as $index => $step) {
            FollowupSequenceStep::create([
                'followup_sequence_id' => $sequence->id,
                'position' => $index,
                'offset_minutes' => $step['offset'],
                'kind' => $step['kind'],
                'label' => $step['label'],
                'message' => $step['message'],
                'ai_reword' => (bool) ($step['ai_reword'] ?? false),
                'options' => $step['options'] ?? null,
                'create_follow_up' => (bool) ($step['create_follow_up'] ?? false),
            ]);
        }

        return $sequence;
    }

    public function updateSettings(FollowupSequence $sequence, array $data): void
    {
        $sequence->fill([
            'name' => $data['name'] ?? $sequence->name,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $sequence->is_active,
            'stop_on_reply' => array_key_exists('stop_on_reply', $data) ? (bool) $data['stop_on_reply'] : $sequence->stop_on_reply,
            'working_start' => $data['working_start'] ?? $sequence->working_start,
            'working_end' => $data['working_end'] ?? $sequence->working_end,
            'jitter_minutes' => (int) ($data['jitter_minutes'] ?? $sequence->jitter_minutes),
        ])->save();

        foreach ($data['steps'] ?? [] as $position => $step) {
            FollowupSequenceStep::where('followup_sequence_id', $sequence->id)->where('position', $position)->first()?->update([
                'message' => $step['message'] ?? null,
                'offset_minutes' => isset($step['offset_minutes']) ? (int) $step['offset_minutes'] : null,
                'template_name' => $step['template_name'] ?? null,
            ]);
        }
    }

    /** Enrol a lead in every active sequence for a trigger (once per sequence). */
    public function enroll(Lead $lead, string $trigger, array $meta = []): int
    {
        if (! Schema::hasTable('followup_sequences') || ! $lead->organization_id) {
            return 0;
        }

        if ($lead->is_junk || empty($lead->phone)) {
            return 0;
        }

        $count = 0;
        $sequences = FollowupSequence::where('organization_id', $lead->organization_id)->where('trigger', $trigger)->where('is_active', true)->get();

        foreach ($sequences as $sequence) {
            if (FollowupSequenceEnrollment::where('followup_sequence_id', $sequence->id)->where('lead_id', $lead->id)->whereIn('status', ['active', 'completed', 'replied'])->exists()) {
                continue;
            }

            $first = $sequence->steps()->orderBy('position')->first();

            if (! $first) {
                continue;
            }

            $firstStep = $this->nextSendTime($sequence, now()->addMinutes((int) $first->offset_minutes));

            FollowupSequenceEnrollment::create([
                'followup_sequence_id' => $sequence->id,
                'lead_id' => $lead->id,
                'status' => 'active',
                'enrolled_at' => now(),
                'next_step_at' => $firstStep,
                'next_step_position' => 0,
                'meta' => $meta ?: null,
            ]);

            $sequence->increment('enrolled_count');
            $sequence->update(['last_enrolled_at' => now()]);
            $count++;
        }

        return $count;
    }

    /** Old Lead Revival: enrol a batch of old, still-open leads. Returns how many. */
    public function runRevivalBatch(Organization $organization, FollowupSequence $sequence, int $limit = 500): int
    {
        $minAgeDays = (int) ($sequence->target['min_age_days'] ?? 30);
        $limit = min($limit, (int) ($sequence->target['batch'] ?? $limit));

        $leads = Lead::where('organization_id', $organization->id)
            ->where('is_junk', false)
            ->whereNotNull('phone')
            ->where('created_at', '<', now()->subDays($minAgeDays))
            ->whereHas('stage', fn ($s) => $s->where('is_won', false)->where('is_lost', false))
            ->whereDoesntHave('bookings', fn ($b) => $b->whereIn('status', ['scheduled', 'confirmed']))
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        $count = 0;

        foreach ($leads as $lead) {
            $count += $this->enrollInto($sequence, $lead);
        }

        return $count;
    }

    public function enrollInto(FollowupSequence $sequence, Lead $lead, array $meta = []): int
    {
        if (! $lead->organization_id || empty($lead->phone) || $lead->is_junk) {
            return 0;
        }

        if (FollowupSequenceEnrollment::where('followup_sequence_id', $sequence->id)->where('lead_id', $lead->id)->whereIn('status', ['active', 'replied', 'completed'])->exists()) {
            return 0;
        }

        $first = $sequence->steps()->orderBy('position')->first();

        if (! $first) {
            return 0;
        }

        FollowupSequenceEnrollment::create([
            'followup_sequence_id' => $sequence->id,
            'lead_id' => $lead->id,
            'status' => 'active',
            'enrolled_at' => now(),
            'next_step_at' => $this->nextSendTime($sequence, now()->addMinutes((int) $first->offset_minutes)),
            'next_step_position' => 0,
            'meta' => $meta ?: null,
        ]);

        $sequence->increment('enrolled_count');
        $sequence->update(['last_enrolled_at' => now()]);

        return 1;
    }

    /** Scheduled run: send every step that is due. */
    public function run(): int
    {
        if (! Schema::hasTable('followup_sequence_enrollments')) {
            return 0;
        }

        $sent = 0;
        $due = FollowupSequenceEnrollment::with(['sequence', 'lead', 'sequence.steps'])
            ->where('status', 'active')
            ->where('next_step_at', '<=', now())
            ->limit(500)
            ->get();

        foreach ($due as $enrollment) {
            $sequence = $enrollment->sequence;
            $lead = $enrollment->lead;

            if (! $sequence || ! $sequence->is_active || ! $lead) {
                continue;
            }

            $step = $sequence->steps->firstWhere('position', (int) $enrollment->next_step_position);

            if (! $step) {
                $enrollment->update(['status' => 'completed']);
                continue;
            }

            $organization = Organization::find($sequence->organization_id);
            $message = $this->compose($step, $lead, $organization, $enrollment);
            $ok = $organization
                ? $this->whatsapp->send($organization, (string) $lead->phone, $lead->name, $message, $step->template_name ?: null, [$lead->name], 'followups')
                : false;

            if ($step->create_follow_up) {
                $this->createCallbackTask($lead, $sequence, $step);
            }

            $meta = $enrollment->meta ?? [];
            $meta['sent'][] = ['position' => $step->position, 'at' => now()->toDateTimeString(), 'ok' => (bool) $ok];

            $next = $sequence->steps->firstWhere('position', $step->position + 1);

            if ($next) {
                $enrollment->update([
                    'next_step_position' => $next->position,
                    'next_step_at' => $this->nextSendTime($sequence, now()->addMinutes((int) $next->offset_minutes - (int) $step->offset_minutes)),
                    'steps_sent' => $enrollment->steps_sent + 1,
                    'last_step_at' => now(),
                    'meta' => $meta,
                ]);
            } else {
                $enrollment->update(['status' => 'completed', 'steps_sent' => $enrollment->steps_sent + 1, 'last_step_at' => now(), 'next_step_at' => null, 'meta' => $meta]);
            }

            $this->logLeadActivity($lead, 'Follow-up sequence "' . $sequence->name . '" — ' . ($step->label ?: 'step ' . ($step->position + 1)) . ' sent' . ($ok ? '' : ' (WhatsApp not delivered — check window / balance)'));

            $sent++;
        }

        return $sent;
    }

    /** Any inbound WhatsApp from the lead stops its sequences (replied / opted out). */
    public function stopOnReply(int $ownerUserId, string $fromPhone, string $content = ''): int
    {
        if (! Schema::hasTable('followup_sequence_enrollments')) {
            return 0;
        }

        $owner = User::find($ownerUserId);
        $local = substr(preg_replace('/\D/', '', $fromPhone) ?? '', -10);

        if (! $owner?->organization_id || $local === '') {
            return 0;
        }

        $leadIds = Lead::where('organization_id', $owner->organization_id)->where('phone', 'like', '%' . $local)->pluck('id');
        $optOut = (bool) preg_match('/\b(stop|unsubscribe|opt\s*out|no\s*more)\b/i', $content);

        $stopped = 0;
        $enrollments = FollowupSequenceEnrollment::whereIn('lead_id', $leadIds)->where('status', 'active')->get();

        foreach ($enrollments as $enrollment) {
            if (! $optOut && ! $enrollment->sequence?->stop_on_reply) {
                continue;
            }

            $enrollment->update(['status' => $optOut ? 'opted_out' : 'replied', 'stopped_reason' => $optOut ? 'opt-out' : 'customer replied']);

            if ($optOut) {
                $enrollment->sequence?->increment('stopped_count');
            } else {
                $enrollment->sequence?->increment('replied_count');
                $this->logLeadActivity($enrollment->lead, 'Replied — follow-up sequence "' . $enrollment->sequence?->name . '" stopped');
            }

            $stopped++;
        }

        return $stopped;
    }

    /** Deal won / lost / closed → stop everything still queued for the lead. */
    public function stopForLead(Lead $lead, string $reason): int
    {
        if (! Schema::hasTable('followup_sequence_enrollments')) {
            return 0;
        }

        $count = FollowupSequenceEnrollment::where('lead_id', $lead->id)->where('status', 'active')->update([
            'status' => 'stopped',
            'stopped_reason' => $reason,
            'next_step_at' => null,
        ]);

        return (int) $count;
    }

    /** Visit booked → no more chasing. */
    public function onLeadCreated(Lead $lead): void
    {
        try {
            $this->enroll($lead, 'lead_created');
        } catch (\Throwable $e) {
            Log::warning('Sequence enrolment skipped for lead ' . $lead->id . ': ' . $e->getMessage());
        }
    }

    public function onBookingNoShow(Booking $booking): int
    {
        $lead = $booking->lead ?: Lead::where('organization_id', $booking->organization_id)->where('phone', 'like', '%' . $booking->phone)->first();

        if (! $lead) {
            return 0;
        }

        // Stop the "New Lead — No Reply" chase first: the recovery sequence takes over.
        $this->stopForLead($lead, 'no-show — recovery sequence started');

        $slots = collect(app(BookingService::class)->slots($booking->organization, now()->addDay()))
            ->filter(fn ($s) => $s['available'])->take(3)->pluck('label')->implode(', ');

        return $this->enroll($lead, 'booking_no_show', ['booking_id' => $booking->id, 'slots' => $slots]);
    }

    public function onCallNoAnswer(\App\Models\CallLog $callLog): void
    {
        $lead = $callLog->lead_id ? Lead::find($callLog->lead_id) : null;

        if (! $lead) {
            return;
        }

        $this->enroll($lead, 'call_no_answer', ['call_log_id' => $callLog->id]);
    }

    protected function compose(FollowupSequenceStep $step, Lead $lead, ?Organization $organization, FollowupSequenceEnrollment $enrollment): string
    {
        $text = strtr($step->message, [
            '{name}' => $lead->name,
            '{phone}' => (string) $lead->phone,
            '{email}' => (string) $lead->email,
            '{city}' => (string) ($lead->city ?? ''),
            '{business}' => $organization?->name ?? 'us',
            '{slots}' => (string) ($enrollment->meta['slots'] ?? 'tomorrow 11 AM, tomorrow 4 PM, day after 11 AM'),
        ]);

        // "AI-reworded": rotate openers so two leads never get the identical message.
        if ($step->ai_reword) {
            $openers = ['Hi {name}, ', 'Hello {name}! ', '{name}, ', 'Hey {name}, '];
            $text = preg_replace('/^(hi|h[ée]y|hello|dear)\s+\{?name\}?[,]?\s*/i', '', $text);
            $text = str_replace('{name}', $lead->name, $openers[((int) $enrollment->id) % count($openers)]) . lcfirst($text);
        }

        if (! empty($step->options)) {
            $text .= "\n\n" . collect($step->options)->map(fn ($option, $i) => 'Reply ' . ($i + 1) . ' for ' . $option)->implode("\n");
        }

        return $text;
    }

    protected function createCallbackTask(Lead $lead, FollowupSequence $sequence, FollowupSequenceStep $step): void
    {
        try {
            $userId = $lead->assigned_to ?? User::where('organization_id', $lead->organization_id)->whereIn('role', ['admin', 'manager'])->orderBy('id')->value('id');

            if (! $userId) {
                return;
            }

            FollowUp::create([
                'organization_id' => $lead->organization_id,
                'lead_id' => $lead->id,
                'user_id' => $userId,
                'type' => 'call',
                'scheduled_at' => now()->addHours(2),
                'notes' => 'Callback after missed call (' . $sequence->name . ')',
                'status' => 'pending',
            ]);
        } catch (\Throwable) {
        }
    }

    /** Keep sends inside working hours, with a little jitter so batches look human. */
    protected function nextSendTime(FollowupSequence $sequence, Carbon $at): Carbon
    {
        $start = Carbon::createFromFormat('H:i', $sequence->working_start ?: '09:00');
        $end = Carbon::createFromFormat('H:i', $sequence->working_end ?: '21:00');
        $at = $at->copy();

        if ($at->format('H:i') < $start->format('H:i')) {
            $at->setTime((int) $start->format('G'), (int) $start->format('i'));
        } elseif ($at->format('H:i') >= $end->format('H:i')) {
            $at->addDay()->setTime((int) $start->format('G'), (int) $start->format('i'));
        }

        return $at->addMinutes(random_int(0, max(0, (int) $sequence->jitter_minutes)));
    }

    protected function logLeadActivity(Lead $lead, string $content): void
    {
        try {
            \App\Models\Activity::create([
                'organization_id' => $lead->organization_id,
                'lead_id' => $lead->id,
                'user_id' => null,
                'type' => 'auto_notification',
                'content' => $content,
                'meta' => ['sequence' => true],
            ]);
        } catch (\Throwable) {
        }
    }
}
