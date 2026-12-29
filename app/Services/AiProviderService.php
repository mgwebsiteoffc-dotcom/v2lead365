<?php

namespace App\Services;

/**
 * Picks the AI provider for platform (non-BYOK) calls. The super admin configures
 * Gemini, OpenRouter and/or OpenAI keys in Platform Settings; when the preferred
 * provider has no key the next one with a key is used. With no key at all every
 * call fails with a clear message so pages can ask the customer to get in touch.
 */
class AiProviderService
{
    public const NOT_CONFIGURED = 'AI is not enabled on this Lead365 installation yet. Purchase a subscription with AI or contact the Lead365 team to enable it.';

    /** @return array<string, bool> */
    public function availability(): array
    {
        return [
            'gemini' => filled(config('whatify.gemini.api_key')),
            'openrouter' => filled(config('whatify.openrouter.api_key')),
            'openai' => filled(config('whatify.openai.api_key')),
        ];
    }

    public function isConfigured(): bool
    {
        return in_array(true, $this->availability(), true);
    }

    /** @return array{provider: string, key: string, model: ?string}|null */
    public function chatProvider(?string $prefer = null): ?array
    {
        $order = [strtolower((string) ($prefer ?: config('whatify.ai.chat_provider', 'gemini'))), 'gemini', 'openrouter', 'openai'];
        $availability = $this->availability();

        foreach (array_unique($order) as $provider) {
            if ($availability[$provider] ?? false) {
                return [
                    'provider' => $provider,
                    'key' => (string) config("whatify.{$provider}.api_key"),
                    'model' => match ($provider) {
                        'gemini' => config('whatify.gemini.generation_model'),
                        'openrouter' => config('whatify.openrouter.default_model'),
                        default => config('whatify.openai.chat_model'),
                    },
                ];
            }
        }

        return null;
    }

    /** @return array{provider: string, key: string, model: ?string}|null */
    public function transcriptionProvider(): ?array
    {
        $prefer = strtolower((string) config('whatify.ai.transcription_provider', 'auto'));
        // Preferred provider first, then whichever other one has a key.
        $order = $prefer === 'auto' ? ['gemini', 'openai'] : [$prefer, ...array_diff(['gemini', 'openai'], [$prefer])];
        $availability = $this->availability();

        foreach ($order as $provider) {
            if ($availability[$provider] ?? false) {
                return [
                    'provider' => $provider,
                    'key' => (string) config("whatify.{$provider}.api_key"),
                    'model' => $provider === 'openai' ? config('whatify.openai.transcription_model') : config('whatify.gemini.generation_model'),
                ];
            }
        }

        return null;
    }

    /**
     * Free-form chat completion with the platform provider. A Gemini key override
     * (an organisation's own key) always goes straight to Gemini.
     *
     * @param  array<int, array{direction?: string, content?: string}>  $history
     * @return array{success: bool, text: ?string, prompt_tokens: int, completion_tokens: int, provider: string, error_message?: string}
     */
    public function complete(
        string $systemPrompt,
        array $history,
        string $lastMessage,
        float $temperature = 0.4,
        ?string $geminiKey = null,
        ?string $geminiModel = null
    ): array {
        if ($geminiKey) {
            $result = app(GeminiService::class)->complete($systemPrompt, $history, $lastMessage, $temperature, $geminiKey, $geminiModel);

            return $result + ['provider' => 'gemini'];
        }

        $provider = $this->chatProvider();

        if (! $provider) {
            return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0, 'provider' => 'none', 'error_message' => self::NOT_CONFIGURED];
        }

        return $this->run($provider, $systemPrompt, $history, $lastMessage, $temperature, false);
    }

    /**
     * RAG-style reply: system prompt + knowledge chunks + history. Mirrors
     * GeminiService::generateReply() so callers can switch over unchanged.
     *
     * @return array{success: bool, text: ?string, prompt_tokens: int, completion_tokens: int, provider: string, error_message?: string}
     */
    public function generateReply(
        string $systemPrompt,
        array $contextChunks,
        array $history,
        string $userMessage,
        float $temperature = 0.3,
        ?string $geminiKey = null,
        ?string $geminiModel = null
    ): array {
        $context = collect($contextChunks)->pluck('content')->filter()->map(fn ($c) => (string) $c)->values()->all();

        if ($context) {
            $systemPrompt .= "\n\nKnowledge base (use it to answer; say you don't know if it is not covered):\n" . implode("\n---\n", $context);
        }

        return $this->complete($systemPrompt, $history, $userMessage, $temperature, $geminiKey, $geminiModel);
    }

    /**
     * Embeddings for knowledge retrieval: Gemini when it has a key (the
     * default chunk format), otherwise OpenAI. Empty when neither is set.
     *
     * @param  array<int, string>  $texts
     * @return array<int, array<int, float>>
     */
    public function embedBatch(array $texts): array
    {
        if ($texts === []) {
            return [];
        }

        if ($this->availability()['gemini']) {
            return app(GeminiService::class)->embedBatch($texts);
        }

        if ($this->availability()['openai']) {
            return (new OpenAiService((string) config('whatify.openai.api_key')))->embedBatch($texts);
        }

        return [];
    }

    /** Same as complete(), but asks the model for a JSON object. */
    public function completeJson(string $systemPrompt, string $userMessage, ?string $geminiKey = null, ?string $geminiModel = null): array
    {
        if ($geminiKey) {
            $result = app(GeminiService::class)->completeJson($systemPrompt, $userMessage, $geminiKey, $geminiModel);

            return $result + ['provider' => 'gemini'];
        }

        $provider = $this->chatProvider();

        if (! $provider) {
            return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0, 'provider' => 'none', 'error_message' => self::NOT_CONFIGURED];
        }

        return $this->run($provider, $systemPrompt . ' Answer with a single JSON object only — no markdown, no prose.', [], $userMessage, 0.2, true);
    }

    /**
     * Transcribe an audio recording (base64) with the platform transcription provider.
     *
     * @return array{success: bool, text: ?string, prompt_tokens: int, completion_tokens: int, provider: string, error_message?: string}
     */
    public function transcribe(string $audioBase64, string $mimeType, string $language = 'auto', ?string $geminiKey = null, ?string $geminiModel = null): array
    {
        if ($geminiKey || $this->transcriptionProvider()['provider'] === 'gemini') {
            $result = app(GeminiService::class)->transcribe($audioBase64, $mimeType, $language, $geminiKey, $geminiModel);

            return $result + ['provider' => 'gemini'];
        }

        $provider = $this->transcriptionProvider();

        if (! $provider) {
            return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0, 'provider' => 'none', 'error_message' => self::NOT_CONFIGURED];
        }

        $extension = match ($mimeType) {
            'audio/wav', 'audio/x-wav' => 'wav',
            'audio/ogg' => 'ogg',
            'audio/flac' => 'flac',
            'audio/aac' => 'aac',
            default => 'mp3',
        };
        $result = (new OpenAiService($provider['key'], $provider['model']))->transcribe(base64_decode($audioBase64), 'recording.' . $extension, $language);

        return $result + ['provider' => 'openai'];
    }

    protected function run(array $provider, string $systemPrompt, array $history, string $lastMessage, float $temperature, bool $json): array
    {
        $messages = [['role' => 'system', 'content' => $systemPrompt]];

        foreach ($history as $turn) {
            $messages[] = ['role' => ($turn['direction'] ?? 'inbound') === 'outbound' ? 'assistant' : 'user', 'content' => (string) ($turn['content'] ?? '')];
        }

        $messages[] = ['role' => 'user', 'content' => $lastMessage];

        return match ($provider['provider']) {
            'openrouter' => app(OpenRouterService::class)
                ->complete($provider['key'], (string) $provider['model'], $systemPrompt, $history, $lastMessage, $temperature, $json)
                + ['provider' => 'openrouter'],
            'openai' => (new OpenAiService($provider['key'], $provider['model']))
                ->chat($messages, $temperature, $json, $provider['model']) + ['provider' => 'openai'],
            default => app(GeminiService::class)
                ->complete($systemPrompt, $history, $lastMessage, $temperature, null, $provider['model']) + ['provider' => 'gemini'],
        };
    }
}
