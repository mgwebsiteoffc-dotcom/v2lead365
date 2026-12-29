<?php

namespace App\Services;

use App\Jobs\ProcessCallRecordingJob;
use App\Models\Activity;
use App\Models\AiAgent;
use App\Models\CallIntelligenceSetting;
use App\Models\CallLog;
use App\Models\CallTranscript;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Call Intelligence (prototype V3): recording → transcript → AI summary with
 * commitments, objections, sentiment and the next action. Works with any
 * telephony provider that leaves a recording_url on the call log (Exotel,
 * Knowlarity, Mcube, manual uploads); providers that already send a transcript
 * skip straight to the summary.
 */
class CallIntelligenceService
{
    public const MAX_AUDIO_BYTES = 15 * 1024 * 1024; // inline payload limit (~20 MB) with headroom

    public function __construct(
        protected GeminiService $gemini,
        protected AiProviderService $aiProvider,
        protected AiBillingService $billing,
    ) {}

    public function settings(Organization $organization): CallIntelligenceSetting
    {
        return CallIntelligenceSetting::firstOrCreate(['organization_id' => $organization->id], CallIntelligenceSetting::DEFAULTS);
    }

    public function updateSettings(Organization $organization, array $data): CallIntelligenceSetting
    {
        $settings = $this->settings($organization);

        $settings->fill([
            'auto_process' => (bool) ($data['auto_process'] ?? false),
            'language' => in_array($data['language'] ?? '', ['auto', 'en', 'hi', 'hi-en', 'en-hi'], true) ? $data['language'] : 'auto',
            'create_follow_ups' => (bool) ($data['create_follow_ups'] ?? false),
            'keywords' => array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', (string) ($data['keywords'] ?? '')) ?? []))),
        ])->save();

        return $settings->refresh();
    }

    /** Queue analysis for a finished call with a recording (once per call log). */
    public function enqueue(CallLog $callLog, bool $force = false): ?CallTranscript
    {
        if (! Schema::hasTable('call_transcripts') || ! $callLog->organization_id) {
            return null;
        }

        $existing = CallTranscript::where('call_log_id', $callLog->id)->first();

        if ($existing && ! $force) {
            return $existing;
        }

        $transcript = $existing ?? new CallTranscript(['call_log_id' => $callLog->id]);
        $transcript->fill([
            'organization_id' => $callLog->organization_id,
            'lead_id' => $callLog->lead_id,
            'status' => 'pending',
            'error' => null,
        ])->save();

        ProcessCallRecordingJob::dispatch($transcript->id)->onQueue('default');

        return $transcript;
    }

    /** Called when a call log is saved: auto-enqueue when the workspace wants it. */
    public function onCallLogSaved(CallLog $callLog): void
    {
        if (! Schema::hasTable('call_transcripts') || ! $callLog->organization_id) {
            return;
        }

        if ($callLog->status !== 'completed' || empty($callLog->recording_url)) {
            return;
        }

        $organization = Organization::find($callLog->organization_id);

        if (! $organization || ! $this->settings($organization)->auto_process) {
            return;
        }

        $this->enqueue($callLog);
    }

    /** Download → transcribe → summarise. Runs inside the queue job. */
    public function process(CallTranscript $transcript): CallTranscript
    {
        $callLog = $transcript->callLog;

        if (! $callLog) {
            return $this->fail($transcript, 'Call log missing');
        }

        $organization = Organization::find($transcript->organization_id);
        $settings = $organization ? $this->settings($organization) : new CallIntelligenceSetting(CallIntelligenceSetting::DEFAULTS);
        [$apiKey, $model, $ownKey] = $this->resolveAi($organization);

        $transcript->update(['status' => 'transcribing', 'attempts' => $transcript->attempts + 1, 'error' => null]);
        $promptTokens = 0;
        $completionTokens = 0;

        try {
            // 1. Transcript — reuse a provider-supplied one when the webhook carried it.
            $text = $this->providerTranscript($callLog);

            if ($text === null) {
                if (empty($callLog->recording_url)) {
                    return $this->fail($transcript, 'No recording URL on this call', 'no_recording');
                }

                [$audio, $mime] = $this->download($callLog->recording_url);

                $transcript->update(['status' => 'transcribing']);
                $result = $this->aiProvider->transcribe($audio, $mime, $settings->language, $ownKey ? $apiKey : null, $model);

                if (! ($result['success'] ?? false) || empty($result['text'])) {
                    return $this->fail($transcript, $result['error_message'] ?? 'Transcription returned nothing');
                }

                $text = $result['text'];
                $promptTokens += (int) $result['prompt_tokens'];
                $completionTokens += (int) $result['completion_tokens'];
            }

            $transcript->update(['transcript' => $text, 'status' => 'summarizing']);

            // 2. Structured summary.
            $summary = $this->summarize($text, $callLog->lead, $settings->keywords ?? [], $apiKey, $model);
            $promptTokens += (int) ($summary['_prompt_tokens'] ?? 0);
            $completionTokens += (int) ($summary['_completion_tokens'] ?? 0);
            unset($summary['_prompt_tokens'], $summary['_completion_tokens']);

            // 3. Cost (wallet) — flat fee for own keys, token cost otherwise.
            $owner = $organization ? User::where('organization_id', $organization->id)->whereIn('role', ['admin', 'manager'])->orderBy('id')->first() : null;
            $cost = $ownKey ? (float) config('whatify.ai_byok_flat_fee_per_reply', 0.20) : $this->billing->estimateGenerationCost($promptTokens, $completionTokens);

            if ($owner && $this->billing->hasBalance($owner, $cost)) {
                $this->billing->charge($owner, $cost, 'Call Intelligence — ' . ($ownKey ? 'flat fee, own API key' : "{$promptTokens} prompt + {$completionTokens} completion tokens") . ' (' . $callLog->formatted_duration . ' call)', 'ai_call', $transcript->id, ['provider' => $result['provider'] ?? ($summary['provider'] ?? 'gemini'), 'prompt_tokens' => (int) $promptTokens, 'completion_tokens' => (int) $completionTokens, 'byok' => $ownKey, 'call_log_id' => $callLog->id]);
            }

            $transcript->update([
                'summary' => $summary,
                'sentiment' => $summary['sentiment'] ?? null,
                'score' => isset($summary['score']) ? max(0, min(100, (int) $summary['score'])) : null,
                'language' => $settings->language,
                'model' => $model,
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'cost' => $cost,
                'status' => 'done',
                'processed_at' => now(),
            ]);

            $this->applyToLead($transcript, $callLog, $settings);
        } catch (\Throwable $e) {
            Log::channel('ai')->warning('Call Intelligence failed', ['call_transcript_id' => $transcript->id, 'error' => $e->getMessage()]);

            $this->fail($transcript, $e->getMessage());
        }

        return $transcript->refresh();
    }

    protected function fail(CallTranscript $transcript, string $error, string $status = 'failed'): CallTranscript
    {
        $transcript->update(['status' => $status, 'error' => Str::limit($error, 190)]);

        return $transcript->refresh();
    }

    public function retry(CallTranscript $transcript): void
    {
        $transcript->update(['status' => 'pending', 'error' => null]);
        ProcessCallRecordingJob::dispatch($transcript->id)->onQueue('default');
    }

    /** Backfill: queue analysis for recent recorded calls of the workspace. */
    public function backfill(Organization $organization, int $limit = 200): int
    {
        $count = 0;
        $logs = CallLog::where('organization_id', $organization->id)
            ->where('status', 'completed')
            ->whereNotNull('recording_url')
            ->whereDoesntHave('transcript')
            ->latest()
            ->limit($limit)
            ->get();

        foreach ($logs as $log) {
            $this->enqueue($log);
            $count++;
        }

        return $count;
    }

    /** Objection intelligence: most common objections + keyword mentions across analysed calls. */
    public function insights(Organization $organization): array
    {
        $rows = CallTranscript::where('organization_id', $organization->id)->where('status', 'done')->latest()->limit(500)->get();

        $objections = [];
        $keywords = [];
        $sentiments = ['positive' => 0, 'neutral' => 0, 'negative' => 0];
        $interest = ['hot' => 0, 'warm' => 0, 'cold' => 0];
        $scoreSum = 0;
        $scored = 0;

        foreach ($rows as $row) {
            $summary = $row->summary ?? [];
            $sentiments[$summary['sentiment'] ?? 'neutral'] = ($sentiments[$summary['sentiment'] ?? 'neutral'] ?? 0) + 1;
            $interest[$summary['interest_level'] ?? 'cold'] = ($interest[$summary['interest_level'] ?? 'cold'] ?? 0) + 1;

            if ($row->score !== null) {
                $scoreSum += $row->score;
                $scored++;
            }

            foreach ($summary['objections'] ?? [] as $objection) {
                $key = is_array($objection) ? (string) ($objection['text'] ?? '') : (string) $objection;
                $key = Str::lower(trim($key));

                if ($key !== '') {
                    $objections[$key] = ($objections[$key] ?? 0) + 1;
                }
            }

            foreach ($summary['keywords'] ?? [] as $keyword) {
                $keywords[(string) $keyword] = ($keywords[(string) $keyword] ?? 0) + 1;
            }
        }

        arsort($objections);
        arsort($keywords);

        return [
            'objections' => array_slice($objections, 0, 6, true),
            'keywords' => array_slice($keywords, 0, 6, true),
            'sentiments' => $sentiments,
            'interest' => $interest,
            'avg_score' => $scored ? (int) round($scoreSum / $scored) : null,
            'analysed' => $rows->count(),
        ];
    }

    protected function summarize(string $transcript, ?Lead $lead, array $keywords, ?string $apiKey, ?string $model): array
    {
        $keywordList = $keywords ? implode(', ', $keywords) : 'none';
        $leadContext = $lead ? "Lead: {$lead->name}. Source: {$lead->source}. Budget field: " . ($lead->deal_value ?: 'unknown') . '.' : '';

        $system = "You are a sales call analyst for an Indian SMB CRM. Read the transcript and answer with strict JSON only (no markdown). "
            . "Fields: "
            . '"ai_summary": 2-3 plain sentences in the language the customer spoke (Hinglish if the call was Hinglish), '
            . '"sentiment": "positive" | "neutral" | "negative", '
            . '"interest_level": "hot" | "warm" | "cold", '
            . '"score": integer 0-100 (buying intent: budget + timeline + specific questions + agreed next step), '
            . '"commitments": array of {"who": "agent"|"customer", "what": string, "when": "YYYY-MM-DD" or null}, '
            . '"objections": array of short strings (price, location, timing, competitor, decision-maker, financing…), '
            . '"keywords": array of the watched terms that were mentioned (case-insensitive), '
            . '"next_action": {"action": string, "due_date": "YYYY-MM-DD", "owner": "agent"|"customer"}, '
            . '"budget_mentioned": string or null, "timeline_mentioned": string or null. '
            . "Watched terms: {$keywordList}. {$leadContext}";

        $result = $apiKey
            ? $this->gemini->completeJson($system, "Transcript:\n" . Str::limit($transcript, 24000), $apiKey, $model)
            : $this->aiProvider->completeJson($system, "Transcript:\n" . Str::limit($transcript, 24000));

        if (! ($result['success'] ?? false)) {
            throw new \RuntimeException('AI summary failed — ' . ($result['error_message'] ?? 'no response'));
        }

        $parsed = $this->parseJson($result['text']);

        if (! $parsed) {
            throw new \RuntimeException('AI summary was not valid JSON');
        }

        $parsed['_prompt_tokens'] = $result['prompt_tokens'];
        $parsed['_completion_tokens'] = $result['completion_tokens'];

        return $parsed;
    }

    protected function parseJson(?string $text): ?array
    {
        if (! $text) {
            return null;
        }

        $text = trim(preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $text) ?? $text);
        $decoded = json_decode($text, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        // Tolerate a JSON object embedded in prose.
        if (preg_match('/\{.*\}/s', $text, $m) && is_array($decoded = json_decode($m[0], true))) {
            return $decoded;
        }

        return null;
    }

    /** Summary → lead timeline, intent signal and a rep task for the next action. */
    protected function applyToLead(CallTranscript $transcript, CallLog $callLog, CallIntelligenceSetting $settings): void
    {
        $lead = $transcript->lead_id ? Lead::find($transcript->lead_id) : ($callLog->lead_id ? Lead::find($callLog->lead_id) : null);
        $summary = $transcript->summary ?? [];
        $orgId = $transcript->organization_id;

        try {
            $lines = [];

            if (! empty($summary['ai_summary'])) {
                $lines[] = $summary['ai_summary'];
            }

            foreach ($summary['commitments'] ?? [] as $commitment) {
                $who = ucfirst((string) ($commitment['who'] ?? 'agent'));
                $lines[] = "Commitment ({$who}): " . ($commitment['what'] ?? '') . (! empty($commitment['when']) ? ' by ' . $commitment['when'] : '');
            }

            if (! empty($summary['next_action']['action'])) {
                $lines[] = 'Next action: ' . $summary['next_action']['action'] . (! empty($summary['next_action']['due_date']) ? ' (' . $summary['next_action']['due_date'] . ')' : '');
            }

            Activity::create([
                'organization_id' => $orgId,
                'lead_id' => $lead?->id,
                'user_id' => $callLog->user_id,
                'type' => 'call',
                'content' => 'AI call summary (' . $callLog->formatted_duration . '): ' . implode(' · ', array_filter($lines)),
                'meta' => ['call_transcript_id' => $transcript->id, 'call_log_id' => $callLog->id, 'score' => $transcript->score, 'sentiment' => $transcript->sentiment],
            ]);
        } catch (\Throwable) {
        }

        if ($lead && $transcript->score !== null && $transcript->score >= 70 && Schema::hasTable('lead_signals')) {
            try {
                app(IntentSignalService::class)->record($lead, 'budget_stated', 'Hot call — ' . ($summary['ai_summary'] ?? 'high buying intent'), ['call_transcript_id' => $transcript->id]);
            } catch (\Throwable) {
            }
        }

        if ($lead && $settings->create_follow_ups && ! empty($summary['next_action']['action'])) {
            try {
                $userId = $callLog->user_id ?: $lead->assigned_to
                    ?: User::where('organization_id', $orgId)->whereIn('role', ['admin', 'manager'])->orderBy('id')->value('id');

                if ($userId) {
                    FollowUp::create([
                        'organization_id' => $orgId,
                        'lead_id' => $lead->id,
                        'user_id' => $userId,
                        'type' => 'call',
                        'scheduled_at' => ! empty($summary['next_action']['due_date']) ? \Carbon\Carbon::parse($summary['next_action']['due_date'])->setTime(11, 0) : now()->addDay()->setTime(11, 0),
                        'notes' => 'From call: ' . $summary['next_action']['action'],
                        'status' => 'pending',
                    ]);
                }
            } catch (\Throwable) {
            }
        }
    }

    /** The org's AI agent decides provider/key/model; falls back to the platform Gemini key. */
    protected function resolveAi(?Organization $organization): array
    {
        $agent = $organization
            ? AiAgent::where('user_id', User::where('organization_id', $organization->id)->whereIn('role', ['admin', 'manager'])->orderBy('id')->value('id'))->where('provider', 'gemini')->orderBy('id')->first()
            : null;

        if ($agent && $agent->provider === 'gemini' && $agent->use_own_key && $agent->gemini_api_key) {
            return [$agent->gemini_api_key, $agent->gemini_model ?: null, true];
        }

        return [null, $agent?->gemini_model ?: null, false];
    }

    protected function providerTranscript(CallLog $callLog): ?string
    {
        $data = $callLog->provider_data ?? [];
        $candidates = ['transcript', 'Transcript', 'transcription', 'recording_transcript', 'conversation_transcript'];

        foreach ($candidates as $key) {
            $value = $data[$key] ?? null;

            if (is_string($value) && trim($value) !== '') {
                return $value;
            }

            if (is_array($value) && isset($value[0]['text'])) {
                return collect($value)->pluck('text')->implode("\n");
            }
        }

        return null;
    }

    /** @return array{0: string, 1: string} [base64 audio, mime type] */
    protected function download(string $url): array
    {
        $response = Http::timeout(90)->retry(1, 2000)->get($url);

        if (! $response->successful()) {
            throw new \RuntimeException('Could not download the recording (HTTP ' . $response->status() . ')');
        }

        $body = $response->body();

        if (strlen($body) > self::MAX_AUDIO_BYTES) {
            throw new \RuntimeException('Recording is larger than 15 MB — transcribe it from your telephony panel');
        }

        if (strlen($body) < 500) {
            throw new \RuntimeException('Recording file is empty or not a valid audio file');
        }

        $mime = strtolower((string) ($response->header('Content-Type') ?? ''));
        $mime = explode(';', $mime)[0] ?: '';

        if (! in_array($mime, ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav', 'audio/aac', 'audio/ogg', 'audio/flac', 'application/octet-stream'], true)) {
            $mime = 'audio/mpeg';
        }

        if (str_ends_with(strtolower($url), '.wav')) {
            $mime = 'audio/wav';
        } elseif (str_ends_with(strtolower($url), '.ogg')) {
            $mime = 'audio/ogg';
        } elseif (str_ends_with(strtolower($url), '.flac')) {
            $mime = 'audio/flac';
        }

        return [base64_encode($body), $mime === 'application/octet-stream' ? 'audio/mpeg' : $mime];
    }
}
