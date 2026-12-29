<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    protected string $apiUrl;
    protected string $apiKey;
    protected string $embeddingModel;
    protected string $generationModel;

    public function __construct()
    {
        $this->apiUrl = config('whatify.gemini.api_url');
        $this->apiKey = config('whatify.gemini.api_key');
        $this->embeddingModel = config('whatify.gemini.embedding_model');
        $this->generationModel = config('whatify.gemini.generation_model');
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

    // ──────────────────────────────────
    // PRIVATE HELPERS
    // ──────────────────────────────────
    protected function sendRequest(string $url, array $payload, ?string $apiKeyOverride = null): array
    {
        try {
            $response = Http::withHeaders(['x-goog-api-key' => $apiKeyOverride ?: $this->apiKey])
                ->timeout(30)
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

            Log::channel('ai')->warning('Gemini API error', [
                'url' => $url,
                'error' => $result['error']['message'] ?? 'Unknown error',
            ]);

            return ['success' => false, 'error_message' => $result['error']['message'] ?? 'Unknown error', 'data' => $result];
        } catch (\Exception $e) {
            Log::channel('ai')->error('Gemini request failed', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'error_message' => $e->getMessage(), 'data' => null];
        }
    }
}
