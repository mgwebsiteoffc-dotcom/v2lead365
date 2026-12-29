<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Message;
use App\Models\PipelineStage;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Rep-priority scoring for the Hot leads queue.
 *
 * Hot / Warm / Cold buckets (0–100) computed from signals Lead365 already
 * has: how recently the lead replied on WhatsApp, whether they are waiting
 * for a reply right now, the manual priority, how far they have moved through
 * the pipeline, where they came from and how complete their contact details
 * are. Every point carries a short reason so a rep can see *why* a lead is
 * ranked where it is.
 */
class LeadScoringService
{
    public const HOT = 70;

    public const WARM = 40;

    /** Sources where the lead raised a hand (ads, portals, a WhatsApp message). */
    protected array $highIntentSources = [
        'meta_ad', 'google_ad', 'facebook_ad', 'instagram_ad', 'whatsapp', 'magicbricks', 'justdial',
    ];

    /** Captured on the site, slightly less intent. */
    protected array $mediumIntentSources = ['lead_form', 'entry_popup', 'exit_popup'];

    /** @var array<int, array<int, int>> organization id → [stage id => position] */
    protected array $stagePositions = [];

    /** @var bool|null cached — whether the intent-signal table exists on this install */
    protected ?bool $signalsTable = null;

    public function label(?int $score): string
    {
        $score = (int) ($score ?? 0);

        return $score >= self::HOT ? 'hot' : ($score >= self::WARM ? 'warm' : 'cold');
    }

    /**
     * Score a lead. $context may carry preloaded conversation signals so a
     * page of leads can be scored without one query per lead:
     *   last_message    ?Message  newest message in the linked conversation
     *   last_inbound    ?Message  newest message from the lead
     *   last_activity_at  Carbon|string|null  newest lead activity
     *
     * @return array{score: int, label: string, reasons: array<int, string>}
     */
    public function score(Lead $lead, array $context = []): array
    {
        $lead->loadMissing('stage');

        /** @var ?Message $lastMessage */
        $lastMessage = $context['last_message'] ?? null;
        /** @var ?Message $lastInbound */
        $lastInbound = $context['last_inbound'] ?? null;

        $score = 20;
        $reasons = [];
        $now = now();

        // How recently the lead themselves wrote to us.
        if ($lastInbound?->created_at) {
            $hours = (int) $lastInbound->created_at->diffInHours($now);

            if ($hours < 24) {
                $score += 30;
                $reasons[] = 'Replied on WhatsApp in the last 24 hours';
            } elseif ($hours < 72) {
                $score += 15;
                $reasons[] = 'Replied in the last 3 days';
            }
        }

        // The lead is waiting for a reply right now — the most actionable state.
        if ($lastMessage && $lastMessage->direction === 'inbound') {
            $score += 15;
            $reasons[] = 'Waiting for your reply';
        }

        // What the team already flagged.
        $score += match ($lead->priority) {
            'hot' => 25,
            'warm' => 10,
            'cold' => -10,
            default => 0,
        };
        if ($lead->priority === 'hot') {
            $reasons[] = 'Marked hot';
        } elseif ($lead->priority === 'cold') {
            $reasons[] = 'Marked cold';
        }

        // Progress through the open pipeline stages.
        $stage = $lead->stage;
        if ($stage instanceof PipelineStage && ! $stage->is_won && ! $stage->is_lost) {
            $positions = $this->stagePositions((int) $lead->organization_id);
            $max = $positions ? max($positions) : 0;

            if ($max > 0) {
                $points = (int) round(15 * (($positions[$stage->id] ?? 0) / $max));

                if ($points > 0) {
                    $score += $points;
                    $reasons[] = 'In stage "' . $stage->name . '"';
                }
            }
        }

        // Where the lead came from.
        if (in_array($lead->source, $this->highIntentSources, true)) {
            $score += 10;
            $reasons[] = 'Came from ' . $lead->source_label;
        } elseif (in_array($lead->source, $this->mediumIntentSources, true)) {
            $score += 5;
            $reasons[] = 'Came from ' . $lead->source_label;
        }

        // Contact completeness and value.
        if ($lead->phone) {
            $score += 5;
            $reasons[] = 'Phone number on file';
        }
        if ($lead->email) {
            $score += 5;
            $reasons[] = 'Email on file';
        }
        if ((float) $lead->deal_value > 0) {
            $score += 5;
            $reasons[] = 'Deal value set';
        }

        // Any recent touch at all (activity, call, WhatsApp message).
        $touches = collect([
            $this->toDate($context['last_activity_at'] ?? null),
            $this->toDate($lead->last_contacted_at),
            $this->toDate($lastInbound?->created_at),
        ])->filter();

        if ($touches->isNotEmpty()) {
            $days = (int) $touches->max()->diffInDays($now);

            if ($days < 3) {
                $score += 10;
                $reasons[] = 'Active in the last 3 days';
            } elseif ($days > 14) {
                $score -= 20;
                $reasons[] = 'No contact for over 2 weeks';
            }
        }

        if ($lead->created_at && $lead->created_at->diffInDays($now) > 30 && ! $lastInbound) {
            $score -= 10;
            $reasons[] = 'Older than 30 days, never replied';
        }

        // Intent signals logged on the lead (clicks, downloads, flow completions…).
        if ($this->signalsTable ??= Schema::hasTable('lead_signals')) {
            $signalPoints = app(IntentSignalService::class)->totalForLead($lead);

            if ($signalPoints !== 0) {
                $score += $signalPoints;
                $reasons[] = 'Intent signals ' . ($signalPoints > 0 ? '+' : '') . $signalPoints . ' (clicks, downloads, replies)';
            }
        }

        $score = max(0, min(100, $score));

        return ['score' => $score, 'label' => $this->label($score), 'reasons' => $reasons];
    }

    /**
     * Score and persist on the lead (only writes when something changed, and
     * without touching updated_at so lead lists keep their ordering).
     *
     * @return array{score: int, label: string, reasons: array<int, string>}
     */
    public function scoreAndStore(Lead $lead, array $context = []): array
    {
        $result = $this->score($lead, $context);

        $lead->forceFill([
            'lead_score' => $result['score'],
            'score_reasons' => $result['reasons'],
            'scored_at' => $lead->scored_at ?: now(),
        ]);

        $originalReasons = $lead->getOriginal('score_reasons');
        $originalReasons = is_string($originalReasons) ? json_decode($originalReasons, true) : $originalReasons;

        if ((int) $lead->getOriginal('lead_score') !== $result['score']
            || ($originalReasons ?? null) !== $result['reasons']
            || empty($lead->getOriginal('scored_at'))) {
            // Query-builder update: no model casts, so the JSON column is encoded by hand.
            Lead::whereKey($lead->id)->update([
                'lead_score' => $result['score'],
                'score_reasons' => json_encode(array_values($result['reasons'])),
                'scored_at' => now(),
            ]);
        }

        return $result;
    }

    /**
     * Conversation signals for a page of leads, keyed by lead id.
     * Four queries in total, regardless of how many leads are on the page.
     *
     * @return Collection<int, array{conversation: Conversation, last_message: ?Message, last_inbound: ?Message}>
     */
    public function conversationContext(Collection $leads): Collection
    {
        $byConversation = [];

        foreach ($leads as $lead) {
            $conversationId = $lead->meta_data['whatsapp']['conversation_id'] ?? null;

            if ($conversationId) {
                $byConversation[(int) $conversationId][] = $lead->id;
            }
        }

        if ($byConversation === []) {
            return collect();
        }

        $conversationIds = array_keys($byConversation);

        $conversations = Conversation::whereIn('id', $conversationIds)
            ->with([
                'contact:id,name,phone,country_code',
                'assignedAgent:id,name',
                'whatsappAccount:id,display_name,phone_number',
            ])
            ->get()
            ->keyBy('id');

        $latestIds = Message::whereIn('conversation_id', $conversationIds)
            ->selectRaw('MAX(id) as id')
            ->groupBy('conversation_id')
            ->pluck('id');
        $latest = Message::whereIn('id', $latestIds)->get()->keyBy('conversation_id');

        $latestInboundIds = Message::whereIn('conversation_id', $conversationIds)
            ->where('direction', 'inbound')
            ->selectRaw('MAX(id) as id')
            ->groupBy('conversation_id')
            ->pluck('id');
        $latestInbound = Message::whereIn('id', $latestInboundIds)->get()->keyBy('conversation_id');

        $context = collect();

        foreach ($byConversation as $conversationId => $leadIds) {
            $conversation = $conversations->get($conversationId);

            if (! $conversation) {
                continue;
            }

            foreach ($leadIds as $leadId) {
                $context->put($leadId, [
                    'conversation' => $conversation,
                    'last_message' => $latest->get($conversationId),
                    'last_inbound' => $latestInbound->get($conversationId),
                ]);
            }
        }

        return $context;
    }

    /** Newest activity per lead, keyed by lead id (one query). */
    public function activityTimes(Collection $leads): Collection
    {
        return Activity::whereIn('lead_id', $leads->pluck('id'))
            ->selectRaw('lead_id, MAX(created_at) as last_activity_at')
            ->groupBy('lead_id')
            ->pluck('last_activity_at', 'lead_id');
    }

    /** Open (neither won nor lost) stage positions for the organization. */
    protected function stagePositions(int $organizationId): array
    {
        if (! array_key_exists($organizationId, $this->stagePositions)) {
            $this->stagePositions[$organizationId] = PipelineStage::where('organization_id', $organizationId)
                ->where('is_won', false)
                ->where('is_lost', false)
                ->orderBy('position')
                ->pluck('position', 'id')
                ->map(fn ($position) => (int) $position)
                ->all();
        }

        return $this->stagePositions[$organizationId];
    }

    protected function toDate(mixed $value): ?Carbon
    {
        if ($value instanceof Carbon) {
            return $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value);
        }

        return is_string($value) && $value !== '' ? Carbon::parse($value) : null;
    }
}
