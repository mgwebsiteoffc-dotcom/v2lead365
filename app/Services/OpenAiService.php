<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** OpenAI (ChatGPT) — chat completions and Whisper transcription. */
class OpenAiService
{
    public function __construct(protected ?string $apiKey = null, protected ?string $model = null) {}

    public function key(): string
    {
        return (string) ($this->apiKey ?? config('whatify.openai.api_key'));
    }

    public function hasKey(): bool
    {
        return $this->key() !== '';
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{success: bool, text: ?string, prompt_tokens: int, completion_tokens: int, error_message?: string}
     */
    public function chat(array $messages, float $temperature = 0.3, bool $json = false, ?string $model = null): array
    {
        if (! $this->hasKey()) {
            return $this->missing();
        }

        try {
            $payload = [
                'model' => $model ?: ($this->model ?: config('whatify.openai.chat_model')),
                'messages' => $messages,
                'temperature' => $temperature,
            ];

            if ($json) {
                $payload['response_format'] = ['type' => 'json_object'];
            }

            $response = Http::withToken($this->key())
                ->acceptJson()
                ->timeout(90)
                ->retry(1, 1500)
                ->post(rtrim(config('whatify.openai.api_url'), '/') . '/chat/completions', $payload);

            if (! $response->successful()) {
                Log::channel('ai')->warning('OpenAI chat error', ['status' => $response->status(), 'body' => $response->json()]);

                return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0, 'error_message' => $response->json('error.message', 'OpenAI request failed')];
            }

            $data = $response->json();

            return [
                'success' => isset($data['choices'][0]['message']['content']),
                'text' => $data['choices'][0]['message']['content'] ?? null,
                'prompt_tokens' => $data['usage']['prompt_tokens'] ?? 0,
                'completion_tokens' => $data['usage']['completion_tokens'] ?? 0,
            ];
        } catch (\Throwable $e) {
            Log::channel('ai')->error('OpenAI chat failed', ['error' => $e->getMessage()]);

            return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0, 'error_message' => $e->getMessage()];
        }
    }

    /**
     * Whisper transcription of an audio file (mp3 / mp4 / mpeg / mpga / m4a / wav / webm).
     *
     * @return array{success: bool, text: ?string, prompt_tokens: int, completion_tokens: int, error_message?: string}
     */
    public function transcribe(string $audio, string $filename, string $language = ''): array
    {
        if (! $this->hasKey()) {
            return $this->missing();
        }

        try {
            $request = Http::withToken($this->key())
                ->acceptJson()
                ->timeout(180)
                ->attach('file', $audio, $filename);

            $response = $request->post(rtrim(config('whatify.openai.api_url'), '/') . '/audio/transcriptions', array_filter([
                'model' => config('whatify.openai.transcription_model', 'whisper-1'),
                'language' => in_array($language, ['en', 'hi'], true) ? $language : null,
                'response_format' => 'text',
            ]));

            if (! $response->successful()) {
                Log::channel('ai')->warning('OpenAI transcription error', ['status' => $response->status(), 'body' => $response->json()]);

                return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0, 'error_message' => is_array($response->json()) ? ($response->json('error.message') ?? 'Transcription failed') : 'Transcription failed'];
            }

            $text = is_string($response->body()) ? trim($response->body()) : (string) ($response->json('text') ?? '');
            $text = str_starts_with($text, '"') ? (json_decode($text, true) ?? $text) : $text;

            return ['success' => $text !== '', 'text' => $text !== '' ? $text : null, 'prompt_tokens' => 0, 'completion_tokens' => 0];
        } catch (\Throwable $e) {
            Log::channel('ai')->error('OpenAI transcription failed', ['error' => $e->getMessage()]);

            return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0, 'error_message' => $e->getMessage()];
        }
    }

    /**
     * Embeddings for knowledge-base chunks (one request per text; returns
     * a parallel list, [] for any text that failed). Only OpenAI has an
     * embeddings endpoint among the three providers.
     *
     * @param  array<int, string>  $texts
     * @return array<int, array<int, float>>
     */
    public function embedBatch(array $texts, ?string $model = null): array
    {
        if (! $this->hasKey() || $texts === []) {
            return [];
        }

        $model ??= (string) config('whatify.openai.embedding_model', 'text-embedding-3-small');
        $out = [];

        foreach (array_values($texts) as $i => $text) {
            try {
                $response = Http::withToken($this->key())
                    ->acceptJson()
                    ->timeout(60)
                    ->post(rtrim($this->apiUrl, '/') . '/embeddings', [
                        'model' => $model,
                        'input' => mb_substr($text, 0, 8000),
                    ]);

                $out[$i] = $response->successful() ? ($response->json('data.0.embedding') ?? []) : [];
            } catch (\Throwable) {
                $out[$i] = [];
            }
        }

        return $out;
    }

    protected function missing(): array
    {
        return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0, 'error_message' => 'ChatGPT (OpenAI) is not configured (no OPENAI_API_KEY).'];
    }
}
