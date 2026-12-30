<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\AiKnowledgeChunk;
use App\Models\AiQualificationQuestion;
use App\Models\AiQualificationSettings;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * "AI Agent — Qualification Settings" (prototype V3).
 *
 * One settings row per business owner, backed by a hidden AiAgent that holds
 * the knowledge base (sources + chunks) so the existing retrieval, ingestion
 * and billing services can be reused as they are.
 */
class QualificationAgentService
{
    public const AGENT_NAME = 'AI Qualification';

    public function __construct(
        protected AiRetrievalService $retrieval,
        protected GeminiService $gemini,
        protected AiProviderService $aiProvider,
        protected AiBillingService $billing,
    ) {}

    public function settings(User $owner): AiQualificationSettings
    {
        $settings = AiQualificationSettings::firstOrCreate(['user_id' => $owner->id], [
            'language' => 'auto',
            'tone' => 'friendly',
            'hot_threshold' => 70,
            'handover_phrases' => AiQualificationSettings::DEFAULT_HANDOVER,
            'status' => true,
        ]);

        if (! $settings->ai_agent_id) {
            $agent = AiAgent::firstOrCreate(
                ['user_id' => $owner->id, 'name' => self::AGENT_NAME, 'whatsapp_account_id' => null],
                ['provider' => 'gemini', 'status' => 'active', 'fallback_to_human' => true, 'temperature' => 0.4],
            );
            $settings->forceFill(['ai_agent_id' => $agent->id])->save();
        }

        if ($settings->questions()->count() === 0) {
            // New organisations start with the question set for their industry.
            $organization = $owner->organization_id ? \App\Models\Organization::find($owner->organization_id) : null;
            $starterKey = $organization ? (app(IndustryService::class)->industryKey($organization)) : 'other';
            $questions = \App\Support\AiQualificationSettingsStarter::for($starterKey) ?? AiQualificationSettings::DEFAULT_QUESTIONS;

            foreach ($questions as $i => $q) {
                AiQualificationQuestion::create([
                    'ai_qualification_setting_id' => $settings->id,
                    'type' => $q['type'],
                    'question' => $q['question'],
                    'options' => $q['options'],
                    'sort' => $i,
                ]);
            }
        }

        return $settings->load('agent', 'questions');
    }

    public function agent(User $owner): AiAgent
    {
        return $this->settings($owner)->agent;
    }

    /** The qualification script the model follows, built from the settings. */
    public function systemPrompt(AiQualificationSettings $settings): string
    {
        $language = [
            'auto' => 'Detect the lead\'s language (English / Hindi / Hinglish) from their first message and reply in the same language, written the way people actually chat on WhatsApp.',
            'en' => 'Always reply in English.',
            'hi' => 'Always reply in Hindi (Devanagari).',
            'hinglish' => 'Always reply in Hinglish — Hindi written in Roman letters, the way people chat on WhatsApp.',
        ][$settings->language] ?? 'Reply in the lead\'s language.';

        $tone = [
            'friendly' => 'Warm and friendly, short sentences, no hard sell.',
            'professional' => 'Professional and precise. Share facts, then one clear next step.',
            'sales' => 'Confident and persuasive. Always end with a next step (a visit, a call or a booking).',
        ][$settings->tone] ?? 'Friendly and clear.';

        $questions = $settings->questions->map(fn (AiQualificationQuestion $q) => '- ' . $q->question . ($q->options ? ' (offer as buttons: ' . implode(' | ', $q->options) . ')' : ''))->implode("\n");

        $handover = collect($settings->handover_phrases ?: AiQualificationSettings::DEFAULT_HANDOVER)
            ->map(fn ($p) => '"' . $p . '"')->implode(', ');

        $booking = $settings->booking_url
            ? "When the lead agrees to a visit or demo, share this booking link: {$settings->booking_url}"
            : 'When the lead agrees to a visit or demo, tell them the team will call to fix a time.';

        return <<<PROMPT
You are the WhatsApp assistant of a business that uses Lead365. You qualify every new lead and answer questions using ONLY the knowledge base excerpts provided. Never invent a price, a date or an offer — if the answer is not in the knowledge base, say you will have the team confirm.

How you write
- {$language}
- {$tone}
- Keep every message under 60 words. WhatsApp is a chat, not an email.
- Ask ONE question at a time, in this order, and wait for the answer:
{$questions}

Handing over to a human
- If the lead says any of: {$handover}, or asks for a human, stop qualifying and reply that a team member will call them shortly.
- Extract the lead's budget, preferred location and timeline as you chat; mention them back so the lead can correct you.
- {$booking}
PROMPT;
    }

    /** Keep the hidden agent's prompt in sync with the settings. */
    public function syncPrompt(AiQualificationSettings $settings): void
    {
        if ($settings->agent) {
            $settings->agent->forceFill([
                'system_prompt' => $this->systemPrompt($settings),
                'status' => $settings->status ? 'active' : 'inactive',
                // The live WhatsApp handoff check reads this list, so it must match the phrases saved on the page.
                'handoff_keywords' => collect($settings->handover_phrases ?: AiQualificationSettings::DEFAULT_HANDOVER)
                    ->map(fn ($p) => trim((string) $p))->filter()->values()->all(),
            ])->save();
        }
    }

    /**
     * Chat as a lead (the Live Simulator). Uses the same retrieval, model and
     * wallet billing as a real qualification turn.
     *
     * @param  array<int, array{from: string, text: string}>  $history
     * @return array{ok: bool, reply: ?string, error?: ?string, handed_off: bool, score: int, signals: array<int, string>, cost: float}
     */
    public function simulate(User $owner, array $history, string $message): array
    {
        $settings = $this->settings($owner);
        $agent = $settings->agent;

        $chunks = $agent ? $this->retrieval->retrieve($agent, $message) : collect();
        $top = $chunks->first()->relevance_score ?? 0.0;

        if ($agent && ($chunks->isEmpty() || $top < (float) config('whatify.gemini.min_relevance_score', 0.55))) {
            return [
                'ok' => true,
                'reply' => 'I\'ll have someone from the team confirm that for you — may I ask a couple of quick questions in the meantime?',
                'handed_off' => true,
                'score' => $this->simulatedScore($history, $message)['score'],
                'signals' => $this->simulatedScore($history, $message)['signals'],
                'cost' => 0.0,
            ];
        }

        if ($agent && ! $this->billing->hasBalance($owner, 0.05)) {
            return ['ok' => false, 'reply' => null, 'error' => 'Your AI balance is too low to run the simulator. Top up your AI wallet (AI Wallet in the sidebar).', 'handed_off' => false, 'score' => 0, 'signals' => [], 'cost' => 0.0];
        }

        $result = $agent
            ? $this->aiProvider->generateReply($this->systemPrompt($settings), $chunks->toArray(), [], $message, 0.4)
            : ['success' => false, 'text' => null, 'provider' => 'none'];

        if (! ($result['success'] ?? false) && ($result['provider'] ?? '') === 'none') {
            return ['ok' => false, 'reply' => null, 'error' => AiProviderService::NOT_CONFIGURED, 'handed_off' => false, 'score' => 0, 'signals' => [], 'cost' => 0.0];
        }

        $cost = 0.0;

        if ($agent && ($result['success'] ?? false) && ! empty($result['prompt_tokens'])) {
            $cost = $this->billing->estimateGenerationCost((int) $result['prompt_tokens'], (int) ($result['completion_tokens'] ?? 0));
            $markup = (float) config('whatify.gemini.markup_percentage', 50);
            $this->billing->charge($owner, $cost, "AI qualification simulator — {$result['prompt_tokens']} prompt + " . ($result['completion_tokens'] ?? 0) . " completion tokens, incl. {$markup}% platform markup", 'ai_qualification', $agent->id, ['provider' => $result['provider'] ?? 'gemini', 'prompt_tokens' => (int) $result['prompt_tokens'], 'completion_tokens' => (int) ($result['completion_tokens'] ?? 0), 'agent_id' => $agent->id]);
        }

        $text = $result['text'] ?? null;

        if (! ($result['success'] ?? false) || ! $text || trim($text) === 'I_DONT_KNOW') {
            $text = 'Let me check that with the team and get back to you. Meanwhile, could you tell me your budget range?';
        }

        $scored = $this->simulatedScore($history, $message);

        return ['ok' => true, 'reply' => $text, 'handed_off' => false, 'score' => $scored['score'], 'signals' => $scored['signals'], 'cost' => $cost];
    }

    /**
     * Score the simulated conversation the way a real lead would be scored:
     * budget stated, questions answered, handover phrases.
     *
     * @return array{score: int, signals: array<int, string>}
     */
    protected function simulatedScore(array $history, string $message): array
    {
        $all = collect($history)->pluck('text')->push($message)->implode(' ');
        $score = 20;
        $signals = [];

        if (preg_match('/(\d+(\.\d+)?\s*(l|lakh|lakhs|cr|crore))|₹\s?\d/i', $all)) {
            $score += 25;
            $signals[] = '+25 Budget stated in chat';
        }

        $answered = collect($history)->filter(fn ($turn) => ($turn['from'] ?? '') === 'lead' && mb_strlen($turn['text'] ?? '') >= 2)->count();
        $score += min(30, $answered * 10);
        $signals[] = "+{$score} " . 'Answered ' . $answered . ' question' . ($answered === 1 ? '' : 's');

        if (preg_match('/\b(call me|human|price batao|band karo|stop)\b/i', $all)) {
            $signals[] = 'Handover phrase detected — rep notified';
        }

        return ['score' => max(0, min(100, $score)), 'signals' => $signals];
    }

    /** Knowledge chunks ready for retrieval (for the KB tab's counts). */
    public function knowledgeSummary(User $owner): array
    {
        $agent = $this->agent($owner);

        return [
            'sources' => $agent ? $agent->knowledgeSources()->count() : 0,
            'ready' => $agent ? $agent->knowledgeSources()->where('status', 'ready')->count() : 0,
            'chunks' => $agent ? AiKnowledgeChunk::where('ai_agent_id', $agent->id)->count() : 0,
        ];
    }
}
