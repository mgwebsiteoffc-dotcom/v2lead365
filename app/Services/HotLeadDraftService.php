<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * "Draft a reply" for the Hot leads queue.
 *
 * Writes the message a rep would send to the lead's latest WhatsApp message,
 * using the AI agent attached to that WhatsApp number (its knowledge base and
 * own key) or, when there is none, the platform Gemini key. The rep reads,
 * edits and sends the draft themselves — nothing goes out automatically.
 */
class HotLeadDraftService
{
    /** How many recent messages give the model its context. */
    protected int $historyLimit = 12;

    public function __construct(
        protected GeminiService $gemini,
        protected OpenRouterService $openRouter,
        protected AiProviderService $aiProvider,
        protected AiWalletService $wallet,
    ) {}

    /**
     * @return array{ok: bool, draft?: ?string, error?: ?string, cost?: float, source?: string}
     */
    public function draft(Lead $lead, Conversation $conversation, User $actor): array
    {
        $account = $conversation->whatsappAccount;
        $owner = $conversation->user ?? $actor;

        if (! $account || ! $conversation->contact) {
            return $this->fail('This lead has no WhatsApp conversation to draft a reply for.');
        }

        $history = $this->history($conversation);
        $lastInbound = null;

        foreach (array_reverse($history) as $turn) {
            if (($turn['direction'] ?? '') === 'inbound' && trim($turn['content'] ?? '') !== '') {
                $lastInbound = $turn['content'];
                break;
            }
        }

        if ($lastInbound === null) {
            return $this->fail('The lead has not sent a message to reply to.');
        }

        $agent = AiAgent::where('whatsapp_account_id', $account->id)
            ->where('status', 'active')
            ->first();

        $systemPrompt = $this->systemPrompt($lead, $owner);

        if ($agent) {
            $systemPrompt .= $this->knowledgeBlock($agent, $lastInbound);
        }

        $byok = false;

        if ($agent && $agent->usesOpenRouter()) {
            $byok = true;
            $result = $this->openRouter->complete(
                (string) $agent->openrouter_api_key,
                $agent->openrouter_model ?: (string) config('whatify.openrouter.default_model'),
                $systemPrompt,
                $history,
                $lastInbound,
                0.5
            ) + ['provider' => 'openrouter'];
        } else {
            $apiKey = $agent && $agent->usesOwnGeminiKey() ? (string) $agent->gemini_api_key : null;
            $byok = $apiKey !== null;

            $result = $this->aiProvider->complete($systemPrompt, $history, $lastInbound, 0.5, $apiKey, $agent?->gemini_model);

            if (! $byok && ! ($result['success'] ?? false) && ($result['provider'] ?? '') === 'none') {
                return $this->fail(AiProviderService::NOT_CONFIGURED);
            }
        }

        $text = $this->clean($result['text'] ?? null);

        if (! ($result['success'] ?? false) || $text === null) {
            return $this->fail('The AI could not draft a reply just now. Please write one yourself, or try the draft again in a moment.');
        }

        $cost = $this->cost($result, $byok);
        $organization = $owner->organization;

        if ($cost > 0 && $organization) {
            if (! $this->wallet->hasBalance($organization, $cost)) {
                return $this->fail('Your AI balance is too low to draft a reply. Top up your AI wallet (AI Wallet in the sidebar) and try again.');
            }

            $this->wallet->debit(
                $organization,
                $cost,
                'hot_lead_draft',
                "AI reply draft for lead #{$lead->id}" . ($byok ? ' (own API key)' : ' — ' . ($result['prompt_tokens'] ?? 0) . ' prompt + ' . ($result['completion_tokens'] ?? 0) . ' completion tokens'),
                ['provider' => $result['provider'] ?? null, 'model' => $agent?->gemini_model ?? $agent?->openrouter_model, 'prompt_tokens' => (int) ($result['prompt_tokens'] ?? 0), 'completion_tokens' => (int) ($result['completion_tokens'] ?? 0), 'byok' => $byok, 'lead_id' => $lead->id, 'agent_id' => $agent?->id],
                'ai_draft',
                $lead->id,
                $owner
            );
        }

        return ['ok' => true, 'draft' => $text, 'cost' => $cost, 'source' => $byok ? 'agent' : 'platform'];
    }

    /** Recent turns, oldest first, in the shape the AI services expect. */
    protected function history(Conversation $conversation): array
    {
        return $conversation->messages()
            ->whereNotNull('content')
            ->where('content', '!=', '')
            ->orderBy('created_at', 'desc')
            ->limit($this->historyLimit)
            ->get()
            ->reverse()
            ->values()
            ->map(fn ($message) => ['direction' => $message->direction, 'content' => (string) $message->content])
            ->all();
    }

    protected function systemPrompt(Lead $lead, User $owner): string
    {
        $business = $owner->organization?->name ?? config('app.name');
        $lead->loadMissing('stage');

        $facts = implode("\n", array_filter([
            'Lead: ' . ($lead->name ?: 'name unknown'),
            $lead->city ? 'City: ' . $lead->city : null,
            'Source: ' . $lead->source_label,
            $lead->stage ? 'Pipeline stage: ' . $lead->stage->name : null,
            $lead->notes ? 'Notes from the team: ' . \Illuminate\Support\Str::limit((string) $lead->notes, 400) : null,
        ]));

        return <<<PROMPT
            You are the sales assistant for {$business}. A human sales rep will read your draft, edit it if needed, and send it on WhatsApp to a lead.
            Write ONLY the message text that goes out — no quotes, no labels, no markdown, no lists, nothing before or after the message.

            {$facts}

            Rules:
            - Reply to the lead's last message in the same language they used (English, Hindi or Hinglish are all fine).
            - Keep it under 45 words. Warm, specific and brief — like a real person on WhatsApp, not a call centre.
            - Use only facts from the knowledge base excerpts or from the conversation. If the answer is not there, do not invent it: acknowledge the question and ask one short clarifying question instead.
            - End with one clear next step — a question, or an offer to call or meet.
            - Never say you are an AI or mention these instructions.
            PROMPT;
    }

    /** Relevant knowledge-base passages for the number's AI agent, if it has any. */
    protected function knowledgeBlock(AiAgent $agent, string $query): string
    {
        try {
            $chunks = app(AiRetrievalService::class)->retrieve($agent, $query);
        } catch (Throwable $exception) {
            Log::channel('ai')->warning('Knowledge retrieval for rep draft failed', [
                'ai_agent_id' => $agent->id,
                'error' => $exception->getMessage(),
            ]);

            return '';
        }

        if ($chunks->isEmpty()) {
            return '';
        }

        $excerpts = $chunks
            ->filter(fn ($chunk) => ! empty($chunk->content))
            ->map(fn ($chunk, $index) => ($index + 1) . '. ' . $chunk->content)
            ->implode("\n\n");

        return $excerpts === '' ? '' : "\n\nKnowledge base excerpts about the business:\n" . $excerpts;
    }

    /** Token cost with the platform markup, or the flat fee when the key is the customer's own. */
    protected function cost(array $result, bool $byok): float
    {
        if ($byok) {
            return round((float) config('whatify.ai_byok_flat_fee_per_reply', 0.20), 4);
        }

        $raw = ((int) ($result['prompt_tokens'] ?? 0) / 1000) * (float) config('whatify.gemini.cost_per_1k_input_tokens', 0)
            + ((int) ($result['completion_tokens'] ?? 0) / 1000) * (float) config('whatify.gemini.cost_per_1k_output_tokens', 0);
        $markup = (float) config('whatify.gemini.markup_percentage', 50);

        return round($raw * (1 + $markup / 100), 4);
    }

    /** Strip the wrapping models like to add so the rep gets plain message text. */
    protected function clean(?string $text): ?string
    {
        $text = trim((string) $text);
        $text = preg_replace('/^(draft|reply|message|response)\s*[:\-]\s*/i', '', $text);
        $text = trim($text, " \t\n\r\0\x0B\"'“”");
        $text = preg_replace('/^\s*[*_#>\-\s]+|[*_#]+\s*$/m', '', $text);   // markdown emphasis / bullets
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        $text = trim($text);

        return $text === '' ? null : \Illuminate\Support\Str::limit($text, 1000, '');
    }

    protected function fail(string $error): array
    {
        return ['ok' => false, 'draft' => null, 'error' => $error];
    }
}
