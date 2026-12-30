<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GeminiService
{
    protected string $apiUrl;
    protected ?string $apiKey;
    protected string $embeddingModel;
    protected string $generationModel;

    public function __construct()
    {
        $this->apiUrl = (string) (config('whatify.gemini.api_url') ?: 'https://generativelanguage.googleapis.com/v1beta');
        $this->apiKey = filled($key = config('whatify.gemini.api_key')) ? (string) $key : null;
        $this->embeddingModel = (string) (config('whatify.gemini.embedding_model') ?: self::LATEST_EMBEDDING_MODEL);
        $this->generationModel = (string) (config('whatify.gemini.generation_model') ?: self::LATEST_GENERATION_MODEL);
    }

    /** Current Gemini models. Retired names (gemini-2.0-flash, text-embedding-004…) fall back to these. */
    public const LATEST_GENERATION_MODEL = 'gemini-3.8-flash';
    public const LATEST_EMBEDDING_MODEL = 'gemini-embedding-001';

    /** Google retires model names; the API answers 404 with "no longer available" / "not found". */
    public static function isRetiredModelResponse(int $status, ?string $message): bool
    {
        return $status === 404 && $message !== null && preg_match('/no longer available|not found|is not supported|deprecated/i', $message) === 1;
    }

    /**
     * If `models/<retired>:method` was rejected because the name was retired, return the same
     * URL with the current model. Null when the URL already uses the latest model or the
     * failure has another cause. One retry only, so a bad key never loops.
     */
    public static function retiredModelRetryUrl(string $url, int $status, ?string $message): ?string
    {
        if (!self::isRetiredModelResponse($status, $message) || !preg_match('#/models/([^/:]+)(:(generateContent|embedContent|countTokens))$#', $url, $m)) {
            return null;
        }

        $latest = $m[2] === ':embedContent' ? self::LATEST_EMBEDDING_MODEL : self::LATEST_GENERATION_MODEL;
        if ($m[1] === $latest) {
            return null;
        }

        return Str::replaceLast('/models/' . $m[1] . $m[2], '/models/' . $latest . $m[2], $url);
    }

    /** A Gemini key is configured (platform or override). */
    public function hasKey(?string $override = null): bool
    {
        return filled($override ?: $this->apiKey);
    }

    // ──────────────────────────────────
    // EMBEDDINGS
    // ──────────────────────────────────
    public function embedText(string $text): array
    {
        $url = "{$this->apiUrl}/models/{$this->embeddingModel}:embedContent";

        $result = $this->sendRequest($url, [
            'model' => "models/{$this->embeddingModel}",
            'content' => [
                'parts' => [['text' => $text]],
            ],
        ]);

        return $result['success']
            ? ($result['data']['embedding']['values'] ?? [])
            : [];
    }

    /**
     * Current Gemini embedding models (gemini-embedding-*) don't support
     * the synchronous batchEmbedContents endpoint — only embedContent,
     * countTokens, and the job-based asyncBatchEmbedContent. So batching
     * here just means "embed each one", sequentially via embedContent.
     */
    public function embedBatch(array $texts): array
    {
        return array_map(fn (string $text) => $this->embedText($text), $texts);
    }

    // ──────────────────────────────────
    // GENERATION
    // ──────────────────────────────────
    public function generateReply(
        string $systemPrompt,
        array $contextChunks,
        array $conversationHistory,
        string $userMessage,
        float $temperature = 0.3,
        ?string $apiKeyOverride = null,
        ?string $modelOverride = null
    ): array {
        $url = "{$this->apiUrl}/models/" . ($modelOverride ?: $this->generationModel) . ":generateContent";

        $context = collect($contextChunks)
            ->pluck('content')
            ->map(fn ($text, $i) => ($i + 1) . ". {$text}")
            ->implode("\n\n");

        $fullSystemPrompt = trim($systemPrompt) . "\n\n"
            . "Use ONLY the following knowledge base excerpts to answer the customer. "
            . "If the answer is not contained in these excerpts, respond with exactly: I_DONT_KNOW\n\n"
            . "Knowledge base:\n" . ($context ?: '(no relevant content found)');

        $contents = [];
        foreach ($conversationHistory as $turn) {
            $contents[] = [
                'role' => ($turn['direction'] ?? 'inbound') === 'outbound' ? 'model' : 'user',
                'parts' => [['text' => $turn['content'] ?? '']],
            ];
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $userMessage]]];

        $payload = [
            'system_instruction' => ['parts' => [['text' => $fullSystemPrompt]]],
            'contents' => $contents,
            'generationConfig' => ['temperature' => $temperature],
        ];

        $result = $this->sendRequest($url, $payload, $apiKeyOverride);

        if (!$result['success']) {
            return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0];
        }

        $data = $result['data'];
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

        return [
            'success' => $text !== null,
            'text' => $text,
            'prompt_tokens' => $data['usageMetadata']['promptTokenCount'] ?? 0,
            'completion_tokens' => $data['usageMetadata']['candidatesTokenCount'] ?? 0,
        ];
    }

    /**
     * Free-form generation for rep-assist features (AI-drafted replies), without
     * the "answer only from the knowledge base" rule that generateReply adds.
     * Consecutive turns from the same side are merged so the role sequence
     * stays strictly user → model → user …, which Gemini expects.
     *
     * @param  array<int, array{direction?: string, content?: string}>  $conversationHistory
     * @return array{success: bool, text: ?string, prompt_tokens: int, completion_tokens: int}
     */
    public function complete(
        string $systemPrompt,
        array $conversationHistory,
        string $lastMessage,
        float $temperature = 0.5,
        ?string $apiKeyOverride = null,
        ?string $modelOverride = null
    ): array {
        $url = "{$this->apiUrl}/models/" . ($modelOverride ?: $this->generationModel) . ":generateContent";

        $contents = [];
        $lastRole = null;

        $push = function (string $role, string $text) use (&$contents, &$lastRole): void {
            $text = trim($text);
            if ($text === '') {
                return;
            }
            if ($lastRole === $role) {
                $contents[array_key_last($contents)]['parts'][0]['text'] .= "\n" . $text;

                return;
            }
            $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
            $lastRole = $role;
        };

        foreach ($conversationHistory as $turn) {
            $push(($turn['direction'] ?? 'inbound') === 'outbound' ? 'model' : 'user', (string) ($turn['content'] ?? ''));
        }
        $push('user', $lastMessage);

        $payload = [
            'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => $contents,
            'generationConfig' => ['temperature' => $temperature],
        ];

        $result = $this->sendRequest($url, $payload, $apiKeyOverride);

        if (! $result['success']) {
            return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0];
        }

        $data = $result['data'];
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

        return [
            'success' => $text !== null,
            'text' => $text,
            'prompt_tokens' => $data['usageMetadata']['promptTokenCount'] ?? 0,
            'completion_tokens' => $data['usageMetadata']['candidatesTokenCount'] ?? 0,
        ];
    }

    /**
     * Transcribe a call recording with Gemini's native audio input (mp3 / wav /
     * aac / ogg / flac, inline up to ~20 MB). Returns the verbatim transcript
     * with "Agent:" / "Customer:" speaker labels when the model can tell them apart.
     *
     * @return array{success: bool, text: ?string, prompt_tokens: int, completion_tokens: int, error_message?: string}
     */
    public function transcribe(
        string $audioBase64,
        string $mimeType,
        string $language = 'auto',
        ?string $apiKeyOverride = null,
        ?string $modelOverride = null
    ): array {
        $url = "{$this->apiUrl}/models/" . ($modelOverride ?: $this->generationModel) . ":generateContent";

        $lang = $language === 'auto' ? 'the language(s) actually spoken' : $language;
        $prompt = "Transcribe this sales phone call recording verbatim in {$lang}. "
            . "Label every line with 'Agent:' (the salesperson) or 'Customer:'. "
            . "Keep the original language (Hinglish stays Hinglish), do not translate, do not summarize. "
            . "Output ONLY the transcript lines.";

        $payload = [
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['text' => $prompt],
                    ['inline_data' => ['mime_type' => $mimeType, 'data' => $audioBase64]],
                ],
            ]],
            'generationConfig' => ['temperature' => 0.1],
        ];

        $result = $this->sendRequest($url, $payload, $apiKeyOverride, 120);

        if (! $result['success']) {
            return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0, 'error_message' => $result['error_message'] ?? 'Transcription failed'];
        }

        $data = $result['data'];
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

        return [
            'success' => $text !== null && trim($text) !== '',
            'text' => $text,
            'prompt_tokens' => $data['usageMetadata']['promptTokenCount'] ?? 0,
            'completion_tokens' => $data['usageMetadata']['candidatesTokenCount'] ?? 0,
        ];
    }

    /**
     * Free-form generation that must answer in JSON (responseMimeType set on the
     * model side). Used by Call Intelligence for the structured call summary.
     *
     * @return array{success: bool, text: ?string, prompt_tokens: int, completion_tokens: int}
     */
    public function completeJson(string $systemPrompt, string $userMessage, ?string $apiKeyOverride = null, ?string $modelOverride = null): array
    {
        $url = "{$this->apiUrl}/models/" . ($modelOverride ?: $this->generationModel) . ":generateContent";

        $payload = [
            'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $userMessage]]]],
            'generationConfig' => ['temperature' => 0.2, 'responseMimeType' => 'application/json'],
        ];

        $result = $this->sendRequest($url, $payload, $apiKeyOverride, 60);

        if (! $result['success']) {
            return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0];
        }

        $data = $result['data'];
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

        return [
            'success' => $text !== null,
            'text' => $text,
            'prompt_tokens' => $data['usageMetadata']['promptTokenCount'] ?? 0,
            'completion_tokens' => $data['usageMetadata']['candidatesTokenCount'] ?? 0,
        ];
    }

    // ──────────────────────────────────
    // PRIVATE HELPERS
    // ──────────────────────────────────
    protected function sendRequest(string $url, array $payload, ?string $apiKeyOverride = null, int $timeout = 30): array
    {
        $key = $apiKeyOverride ?: $this->apiKey;

        if (! filled($key)) {
            return ['success' => false, 'error_message' => 'Gemini is not configured (no GEMINI_API_KEY). Add it in Platform Settings → AI providers.', 'data' => null];
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $key])
                ->timeout($timeout)
                ->retry(2, 1000)
                ->post($url, $payload);

            $result = $response->json();

            Log::channel('ai')->info('Gemini API call', [
                'url' => $url,
                'status_code' => $response->status(),
                'success' => $response->successful(),
            ]);

            if ($response->successful()) {
                return ['success' => true, 'data' => $result];
            }

            $message = $result['error']['message'] ?? 'Unknown error';

            // Retired model name in .env (e.g. gemini-2.0-flash) → one retry with the current model.
            if ($retryUrl = self::retiredModelRetryUrl($url, $response->status(), $message)) {
                Log::channel('ai')->warning('Gemini model retired — retrying with the current model', [
                    'url' => $url,
                    'retry_url' => $retryUrl,
                    'error' => $message,
                ]);

                return $this->sendRequest($retryUrl, $payload, $apiKeyOverride, $timeout);
            }

            Log::channel('ai')->warning('Gemini API error', [
                'url' => $url,
                'error' => $message,
            ]);

            return ['success' => false, 'error_message' => $message, 'data' => $result];
        } catch (\Exception $e) {
            Log::channel('ai')->error('Gemini request failed', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'error_message' => $e->getMessage(), 'data' => null];
        }
    }
}
