<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Message;
use App\Models\PipelineStage;
use App\Services\HotLeadDraftService;
use App\Services\LeadScoringService;
use App\Services\MessageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Hot leads — the rep's "needs you now" queue.
 *
 * Lists every open lead that has a WhatsApp conversation (or was marked hot),
 * ranked hottest first, with the conversation, the AI-drafted reply and a
 * one-tap send on the same screen. Kraya-style: the rep never leaves this
 * page to answer a lead.
 */
class HotLeadController extends Controller
{
    /** Upper bound on leads scored per page view; SMB pipelines stay well below this. */
    protected int $candidateLimit = 1000;

    public function __construct(
        protected LeadScoringService $scoring,
        protected HotLeadDraftService $drafts,
        protected MessageService $messages,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $orgId = $this->organizationId();
        $restricted = $user->role === 'agent';

        $leads = Lead::query()
            ->where('organization_id', $orgId)
            ->where('is_archived', false)
            ->whereHas('stage', fn ($q) => $q->where('is_won', false)->where('is_lost', false))
            ->when($restricted, fn ($q) => $q->where(fn ($q2) => $q2->whereNull('assigned_to')->orWhere('assigned_to', $user->id)))
            ->where(fn ($q) => $q->where('priority', 'hot')->orWhereNotNull('meta_data->whatsapp->conversation_id'))
            ->with(['stage:id,name,color,position', 'assignedUser:id,name'])
            ->when($this->scoringReady(), fn ($q) => $q->orderByDesc('lead_score'))
            ->orderByDesc('updated_at')
            ->limit($this->candidateLimit)
            ->get();

        $this->enrich($leads);

        $label = (string) $request->query('label', 'all');
        $waitingOnly = $request->boolean('waiting');
        $search = trim((string) $request->query('q', ''));
        $source = (string) $request->query('source', '');

        $counts = [
            'all' => $leads->count(),
            'waiting' => $leads->where('waiting', true)->count(),
            'hot' => $leads->filter(fn (Lead $l) => $l->lead_score >= LeadScoringService::HOT)->count(),
            'warm' => $leads->filter(fn (Lead $l) => $l->lead_score >= LeadScoringService::WARM && $l->lead_score < LeadScoringService::HOT)->count(),
            'cold' => $leads->filter(fn (Lead $l) => $l->lead_score < LeadScoringService::WARM)->count(),
        ];

        $filtered = $leads
            ->when($label === 'hot', fn (Collection $c) => $c->filter(fn (Lead $l) => $l->lead_score >= LeadScoringService::HOT))
            ->when($label === 'warm', fn (Collection $c) => $c->filter(fn (Lead $l) => $l->lead_score >= LeadScoringService::WARM && $l->lead_score < LeadScoringService::HOT))
            ->when($label === 'cold', fn (Collection $c) => $c->filter(fn (Lead $l) => $l->lead_score < LeadScoringService::WARM))
            ->when($waitingOnly, fn (Collection $c) => $c->where('waiting', true))
            ->when($source !== '', fn (Collection $c) => $c->where('source', $source))
            ->when($search !== '', fn (Collection $c) => $c->filter(function (Lead $l) use ($search) {
                $haystack = strtolower($l->name . ' ' . $l->phone . ' ' . $l->email . ' ' . $l->city);

                return str_contains($haystack, strtolower($search));
            }));

        $ranked = $filtered->sortByDesc(fn (Lead $l) => [
            $l->getAttribute('waiting') ? 1 : 0,
            (int) $l->lead_score,
            $l->getAttribute('last_inbound')?->created_at?->getTimestamp() ?? $l->created_at?->getTimestamp() ?? 0,
        ])->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 25;
        $items = $ranked->forPage($page, $perPage)->values();
        $paginator = new LengthAwarePaginator($items, $ranked->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        // Detail pane: the requested lead, or the first on the page.
        $selected = $request->query('lead') ? $leads->firstWhere('id', (int) $request->query('lead')) : null;
        $selected ??= $items->first();

        $timeline = collect();
        $windowOpen = false;
        $lastInboundAt = null;

        if ($selected) {
            $selected->loadMissing(['stage:id,name,color,position', 'assignedUser:id,name']);

            /** @var Conversation|null $conversation */
            $conversation = $selected->getAttribute('conversation');
            $timeline = $this->timeline($selected, $conversation);

            $lastInboundAt = $selected->getAttribute('last_inbound')?->created_at;
            $windowOpen = (bool) ($lastInboundAt?->gt(now()->subHours(24)));
        }

        $stages = PipelineStage::where('organization_id', $orgId)->orderBy('position')->get(['id', 'name']);
        $sources = [
            'meta_ad' => 'Meta Ad', 'google_ad' => 'Google Ad', 'facebook_ad' => 'Facebook Ad', 'instagram_ad' => 'Instagram Ad',
            'whatsapp' => 'WhatsApp', 'magicbricks' => 'MagicBricks', 'justdial' => 'JustDial',
            'lead_form' => 'Lead Form', 'entry_popup' => 'Entry Popup', 'exit_popup' => 'Exit Popup', 'manual' => 'Manual', 'import' => 'Imported',
        ];

        $aiReady = app(\App\Services\AiProviderService::class)->isConfigured();

        return view('leads.hot', compact(
            'paginator', 'counts', 'selected', 'timeline', 'windowOpen', 'lastInboundAt',
            'stages', 'sources', 'label', 'waitingOnly', 'search', 'source', 'restricted', 'aiReady'
        ));
    }

    /** AI-draft the next reply for a lead (JSON, for the composer). */
    public function draft(Request $request, Lead $lead): JsonResponse
    {
        $this->authorizeLead($lead);

        $conversation = $lead->linkedConversation()?->loadMissing(['whatsappAccount', 'contact']);

        if (! $conversation || ! $conversation->whatsappAccount || ! $conversation->contact) {
            return response()->json(['ok' => false, 'error' => 'This lead has no WhatsApp conversation to draft a reply for.'], 422);
        }

        $result = $this->drafts->draft($lead, $conversation, $request->user());

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    /** Send the rep's reply on WhatsApp and bring the lead's record up to date. */
    public function reply(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeLead($lead);

        $data = $request->validate(['message' => 'required|string|max:4096']);

        $user = $request->user();
        $conversation = $lead->linkedConversation()?->loadMissing(['whatsappAccount', 'contact']);

        if (! $conversation || ! $conversation->whatsappAccount || ! $conversation->contact) {
            return back()->with('error', 'This lead has no WhatsApp conversation to reply on.');
        }

        $message = $this->messages->sendText(
            $conversation->user ?? $user,
            $conversation->whatsappAccount,
            $conversation->contact,
            $data['message'],
            $user->name
        );

        // A human replied — stop the speed-to-lead ladder for this lead.
        if (\Illuminate\Support\Facades\Schema::hasTable('escalation_events')) {
            app(\App\Services\SpeedToLeadService::class)->resolve($lead, $user->name);
        }

        if (! $message) {
            return back()->with('error', 'The message could not be sent. Check your wallet balance and monthly message limit.');
        }

        if ($message->status === 'failed') {
            return back()->with('error', 'WhatsApp did not accept the message' . ($message->error_message ? ': ' . $message->error_message : '.'));
        }

        $updates = [
            'current_handler' => 'human',
            'unread_count' => 0,
            'last_message' => $data['message'],
            'last_message_at' => now(),
            'status' => $conversation->status === 'resolved' ? 'open' : $conversation->status,
        ];

        // Replying to an unassigned chat claims it for the rep, as the inbox does.
        if ($conversation->assigned_agent_id === null && $user->role === 'agent') {
            $updates['assigned_agent_id'] = $user->id;
        }

        $conversation->update($updates);

        Activity::create([
            'organization_id' => $lead->organization_id,
            'lead_id' => $lead->id,
            'user_id' => $user->id,
            'type' => 'whatsapp',
            'content' => 'WhatsApp reply sent: ' . Str::limit($data['message'], 300, '…'),
            'meta' => ['message_id' => $message->id, 'conversation_id' => $conversation->id],
        ]);

        Lead::whereKey($lead->id)->update(['last_contacted_at' => now()]);

        return redirect()->route('leads.hot', array_merge(
            $request->only(['label', 'waiting', 'q', 'source']),
            ['lead' => $lead->id]
        ))->with('success', 'Reply sent on WhatsApp.');
    }

    /** Move the lead to another stage without leaving the queue. */
    public function stage(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeLead($lead);

        $data = $request->validate(['pipeline_stage_id' => 'required|integer']);

        $stage = PipelineStage::whereKey($data['pipeline_stage_id'])
            ->where('organization_id', $this->organizationId())
            ->firstOrFail();

        Lead::whereKey($lead->id)->update(['pipeline_stage_id' => $stage->id]);

        Activity::create([
            'organization_id' => $lead->organization_id,
            'lead_id' => $lead->id,
            'user_id' => $request->user()->id,
            'type' => 'status_change',
            'content' => 'Stage changed to "' . $stage->name . '" from the Hot leads queue',
            'meta' => ['from' => $lead->pipeline_stage_id, 'to' => $stage->id],
        ]);

        return back()->with('success', 'Stage updated.');
    }

    /**
     * Score every lead and attach its conversation signals:
     * waiting (last message is from the lead), last_message, last_inbound, conversation.
     */
    protected function enrich(Collection $leads): void
    {
        $context = $this->scoring->conversationContext($leads);
        $activityTimes = $this->scoring->activityTimes($leads);

        foreach ($leads as $lead) {
            $signals = $context->get($lead->id, []);
            $inputs = [
                'last_message' => $signals['last_message'] ?? null,
                'last_inbound' => $signals['last_inbound'] ?? null,
                'last_activity_at' => $activityTimes->get($lead->id),
            ];

            if ($this->scoringReady()) {
                $this->scoring->scoreAndStore($lead, $inputs);
            } else {
                // Migration not run yet: score in memory so the page still works.
                $lead->setAttribute('lead_score', $this->scoring->score($lead, $inputs)['score']);
            }

            /** @var ?Message $lastMessage */
            $lastMessage = $signals['last_message'] ?? null;

            $lead->setAttribute('conversation', $signals['conversation'] ?? null);
            $lead->setAttribute('last_message', $lastMessage);
            $lead->setAttribute('last_inbound', $signals['last_inbound'] ?? null);
            $lead->setAttribute('waiting', $lastMessage !== null && $lastMessage->direction === 'inbound');
        }
    }

    /** WhatsApp messages and lead activities, oldest first. */
    protected function timeline(Lead $lead, ?Conversation $conversation): Collection
    {
        $items = collect();

        if ($conversation) {
            $messages = Message::where('conversation_id', $conversation->id)
                ->whereNotNull('content')
                ->where('content', '!=', '')
                ->orderBy('created_at', 'desc')
                ->limit(80)
                ->get();

            foreach ($messages as $message) {
                $items->push((object) [
                    'kind' => $message->direction === 'inbound' ? 'inbound' : 'outbound',
                    'time' => $message->created_at,
                    'text' => (string) $message->content,
                    'by' => $message->is_bot_response ? 'AI agent' : ($message->sent_by ?: 'Team'),
                    'status' => $message->status,
                ]);
            }
        }

        $activities = Activity::where('lead_id', $lead->id)
            ->orderBy('created_at', 'desc')
            ->limit(40)
            ->get();

        foreach ($activities as $activity) {
            $items->push((object) [
                'kind' => 'activity',
                'time' => $activity->created_at,
                'text' => (string) $activity->content,
                'type' => $activity->type,
            ]);
        }

        return $items->sortBy('time')->values();
    }

    /** The score columns exist only after the lead_score migration has run. */
    protected function scoringReady(): bool
    {
        static $ready = null;

        return $ready ??= Schema::hasColumn('leads', 'lead_score');
    }

    protected function authorizeLead(Lead $lead): void
    {
        abort_unless((int) $lead->organization_id === $this->organizationId(), 404);

        $user = auth()->user();

        if ($user->role === 'agent' && $lead->assigned_to !== null && (int) $lead->assigned_to !== (int) $user->id) {
            abort(403, 'This lead is assigned to another agent.');
        }
    }
}
