<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\AiConversationLog;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\PlatformNotification;
use Illuminate\Support\Facades\Log;

class AiAutoresponderService
{
    public function __construct(
        protected GeminiService $gemini,
        protected OpenRouterService $openRouter,
        protected AiProviderService $aiProvider,
        protected AiRetrievalService $retrieval,
        protected AiBillingService $billing,
        protected MessageService $messageService,
        protected LeadFactCapture $facts,
    ) {}

    public function respond(AiAgent $agent, Message $inboundMessage): void
    {
        $conversation = $inboundMessage->conversation;
        $contact = $inboundMessage->contact;
        $account = $conversation?->whatsappAccount ?? $agent->whatsappAccount;
        $user = $agent->user;

        if (!$conversation || !$contact || !$account || !$user) {
            return;
        }

        $planOwner = $user->getBusinessOwner() ?? $user;

        if (!($planOwner->getActiveSubscription()?->plan?->ai_agents ?? false)) {
            Log::channel('ai')->info('AI reply skipped: plan does not include AI Agents', [
                'user_id' => $user->id,
                'ai_agent_id' => $agent->id,
            ]);
            return;
        }

        // Prepaid AI wallet: an empty balance means no AI replies (no charge can be made).
        if (! $this->billing->hasBalance($planOwner, 0.01)) {
            $this->disableForLowBalance($agent, $planOwner);
            return;
        }

        $query = $inboundMessage->content ?? '';

        if (trim($query) === '') {
            return;
        }

        // Budget and timeline the lead states in the chat are kept on the lead (never blocks the reply).
        $this->facts->capture($user->organization_id, $contact->phone ?? null, $query);

        if ($this->matchesHandoffKeyword($agent, $query)) {
            $this->handOff($agent, $conversation, $inboundMessage, collect(), $user, $account, $contact, true);
            return;
        }

        $chunks = $this->retrieval->retrieve($agent, $query);
        $topScore = $chunks->first()->relevance_score ?? 0.0;

        if ($chunks->isEmpty() || $topScore < config('whatify.gemini.min_relevance_score', 0.55)) {
            $this->handOff($agent, $conversation, $inboundMessage, $chunks, $user, $account, $contact);
            return;
        }

        $history = $conversation->messages()
            ->latest()
            ->limit(10)
            ->get()
            ->reverse()
            ->map(fn (Message $m) => ['direction' => $m->direction, 'content' => $m->content])
            ->values()
            ->all();

        $usesOpenRouter = $agent->usesOpenRouter();
        $usesOwnGeminiKey = $agent->usesOwnGeminiKey();

        if ($usesOpenRouter) {
            $result = $this->openRouter->generateReply(
                $agent->openrouter_api_key,
                $agent->openrouter_model ?: config('whatify.openrouter.default_model'),
                $agent->system_prompt ?? 'You are a helpful customer support assistant.',
                $chunks->toArray(),
                $history,
                $query,
                (float) $agent->temperature
            ) + ['provider' => 'openrouter'];
        } else {
            $result = $this->aiProvider->generateReply(
                $agent->system_prompt ?? 'You are a helpful customer support assistant.',
                $chunks->toArray(),
                $history,
                $query,
                (float) $agent->temperature,
                $usesOwnGeminiKey ? $agent->gemini_api_key : null,
                $agent->gemini_model
            );

            if (! $usesOwnGeminiKey && ! ($result['success'] ?? false) && ($result['provider'] ?? '') === 'none') {
                // No platform AI key — hand off to a human instead of failing silently.
                $this->handOff($agent, $conversation, $inboundMessage, $chunks, $user, $account, $contact);
                return;
            }
        }

        if (!$result['success'] || !$result['text'] || trim($result['text']) === 'I_DONT_KNOW') {
            $this->handOff($agent, $conversation, $inboundMessage, $chunks, $user, $account, $contact);
            return;
        }

        $promptTokens = $result['prompt_tokens'];
        $completionTokens = $result['completion_tokens'];

        if ($usesOpenRouter || $usesOwnGeminiKey) {
            $cost = (float) config('whatify.ai_byok_flat_fee_per_reply', 0.20);
            $description = $usesOpenRouter
                ? "AI reply via OpenRouter ({$agent->name}) — flat platform fee, client's own API key"
                : "AI reply via own Gemini key ({$agent->name}) — flat platform fee, client's own API key";
        } else {
            $cost = $this->billing->estimateGenerationCost($promptTokens, $completionTokens);
            $markup = (float) config('whatify.gemini.markup_percentage', 50);
            $description = "AI reply ({$agent->name}) — {$promptTokens} prompt + {$completionTokens} completion tokens, incl. {$markup}% platform markup";
        }

        if (!$this->billing->hasBalance($planOwner, $cost)) {
            $this->disableForLowBalance($agent, $planOwner);
            return;
        }

        if ($cost > 0) {
            $transaction = $this->billing->charge(
                $planOwner,
                $cost,
                $description,
                'ai_message',
                $inboundMessage->id,
                ['provider' => $usesOpenRouter ? 'openrouter' : ($result['provider'] ?? 'gemini'), 'model' => $usesOpenRouter ? $agent->openrouter_model : $agent->gemini_model, 'prompt_tokens' => (int) $promptTokens, 'completion_tokens' => (int) $completionTokens, 'byok' => $usesOpenRouter || $usesOwnGeminiKey, 'agent_id' => $agent->id, 'conversation_id' => $conversation->id]
            );

            if (!$transaction) {
                $this->disableForLowBalance($agent, $planOwner);
                return;
            }

            if ($this->billing->balance($planOwner) < (float) config('whatify.ai.low_balance_alert', 10)) {
                $this->disableForLowBalance($agent, $planOwner);
            }
        }

        $reply = $this->messageService->sendMessage(
            $user,
            $account,
            $contact,
            'text',
            ['text' => $result['text']],
            null,
            null,
            'AI Agent',
            true
        );

        $conversation->update(['current_handler' => 'ai_agent']);

        $agent->increment('execution_count');

        AiConversationLog::create([
            'ai_agent_id' => $agent->id,
            'conversation_id' => $conversation->id,
            'message_id' => $inboundMessage->id,
            'reply_message_id' => $reply?->id,
            'retrieved_chunk_ids' => $chunks->pluck('id')->all(),
            'prompt_tokens' => $result['prompt_tokens'],
            'completion_tokens' => $result['completion_tokens'],
            'cost' => $cost,
            'handed_off' => false,
        ]);
    }

    protected function disableForLowBalance(AiAgent $agent, $owner): void
    {
        if ($agent->status !== 'active') {
            return;
        }

        $agent->update(['status' => 'inactive']);

        Conversation::where('user_id', $agent->user_id)
            ->where('current_handler', 'ai_agent')
            ->update(['current_handler' => 'human']);

        $threshold = (float) config('whatify.ai.low_balance_alert', 10);

        PlatformNotification::create([
            'user_id' => $agent->user_id,
            'title' => 'AI agent paused — AI balance too low',
            'message' => "{$agent->name} was automatically paused because your AI balance could not cover the next reply (below "
                . config('whatify.wallet.currency', 'INR') . " {$threshold}). Top up your AI wallet to reactivate it.",
            'type' => 'ai_agent',
            'action_url' => route('ai-wallet.index'),
        ]);

        Log::channel('ai')->warning('AI agent auto-disabled due to low AI wallet balance', [
            'user_id' => $agent->user_id,
            'ai_agent_id' => $agent->id,
            'ai_wallet_balance' => $this->billing->balance($owner),
        ]);
    }

    protected function matchesHandoffKeyword(AiAgent $agent, string $message): bool
    {
        $keywords = $agent->handoff_keywords ?? [];

        if (empty($keywords)) {
            return false;
        }

        $message = mb_strtolower(trim($message));

        foreach ($keywords as $keyword) {
            $keyword = mb_strtolower(trim((string) $keyword));

            // Whole words only: a phrase such as "stop" must not hand off "bus stop" or "stopped".
            if ($keyword !== '' && preg_match('/(?<![\p{L}\p{N}])' . preg_quote($keyword, '/') . '(?![\p{L}\p{N}])/u', $message)) {
                return true;
            }
        }

        return false;
    }

    protected function handOff(
        AiAgent $agent,
        $conversation,
        Message $inboundMessage,
        $chunks,
        $user = null,
        $account = null,
        $contact = null,
        bool $requested = false
    ): void {
        if ($agent->fallback_to_human) {
            $conversation->update(['is_bot_active' => false, 'current_handler' => 'human']);

            if ($user && $account && $contact) {
                $this->messageService->sendMessage(
                    $user,
                    $account,
                    $contact,
                    'text',
                    ['text' => $this->handoffMessage($agent, $requested)],
                    null,
                    null,
                    'AI Agent',
                    true
                );
            }

            PlatformNotification::create([
                'user_id' => $agent->user_id,
                'title' => $requested ? 'Customer requested human agent' : 'AI agent needs help',
                'message' => $requested
                    ? "A customer in your inbox asked to speak with a human."
                    : "The AI agent couldn't confidently answer a customer message and paused itself.",
                'type' => 'ai_agent',
                'action_url' => route('inbox.index'),
            ]);
        }

        AiConversationLog::create([
            'ai_agent_id' => $agent->id,
            'conversation_id' => $conversation->id,
            'message_id' => $inboundMessage->id,
            'retrieved_chunk_ids' => $chunks->pluck('id')->all(),
            'handed_off' => true,
        ]);
    }

    protected function handoffMessage(AiAgent $agent, bool $requested): string
    {
        if ($requested) {
            return "Sure! Connecting you to our support team now.";
        }

        return "{$agent->name} can't help with this — handing the chat over to our support team.";
    }
}
