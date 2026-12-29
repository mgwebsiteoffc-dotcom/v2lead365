<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenRouterService
{
    protected string $apiUrl;

    public function __construct()
    {
        $this->apiUrl = config('whatify.openrouter.api_url');
    }

    /**
     * OpenRouter's model catalog is public (no auth) and changes over time,
     * so it's fetched live and cached rather than hardcoded.
     *
     * @return array<int, array{id: string, label: string}>
     */
    public function listModels(): array
    {
        return Cache::remember('openrouter_models_list', now()->addHours(6), function () {
            try {
                $response = Http::timeout(10)->get("{$this->apiUrl}/models");

                if (!$response->successful()) {
                    return [];
                }

                return collect($response->json('data', []))
                    ->map(fn ($model) => [
                        'id' => $model['id'] ?? null,
                        'label' => trim(($model['name'] ?? $model['id'] ?? '') . (str_ends_with($model['id'] ?? '', ':free') ? ' (free)' : '')),
                    ])
                    ->filter(fn ($model) => !empty($model['id']))
                    ->values()
                    ->all();
            } catch (\Exception $e) {
                Log::channel('ai')->warning('Failed to fetch OpenRouter model list', ['error' => $e->getMessage()]);
                return [];
            }
        });
    }

    public function generateReply(
        string $apiKey,
        string $model,
        string $systemPrompt,
        array $contextChunks,
        array $conversationHistory,
        string $userMessage,
        float $temperature = 0.3
    ): array {
        $context = collect($contextChunks)
            ->pluck('content')
            ->map(fn ($text, $i) => ($i + 1) . ". {$text}")
            ->implode("\n\n");

        $fullSystemPrompt = trim($systemPrompt) . "\n\n"
            . "Use ONLY the following knowledge base excerpts to answer the customer. "
            . "If the answer is not contained in these excerpts, respond with exactly: I_DONT_KNOW\n\n"
            . "Knowledge base:\n" . ($context ?: '(no relevant content found)');

        $messages = [['role' => 'system', 'content' => $fullSystemPrompt]];

        foreach ($conversationHistory as $turn) {
            $messages[] = [
                'role' => ($turn['direction'] ?? 'inbound') === 'outbound' ? 'assistant' : 'user',
                'content' => $turn['content'] ?? '',
            ];
        }

        $messages[] = ['role' => 'user', 'content' => $userMessage];

        $result = $this->sendRequest($apiKey, [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
        ]);

        if (!$result['success']) {
            return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0];
        }

        $data = $result['data'];
        $text = $data['choices'][0]['message']['content'] ?? null;

        return [
            'success' => $text !== null,
            'text' => $text,
            'prompt_tokens' => $data['usage']['prompt_tokens'] ?? 0,
            'completion_tokens' => $data['usage']['completion_tokens'] ?? 0,
        ];
    }

    /**
     * Free-form chat completion for rep-assist features (AI-drafted replies),
     * without the knowledge-base rule added by generateReply().
     *
     * @param  array<int, array{direction?: string, content?: string}>  $conversationHistory
     * @return array{success: bool, text: ?string, prompt_tokens: int, completion_tokens: int}
     */
    public function complete(
        string $apiKey,
        string $model,
        string $systemPrompt,
        array $conversationHistory,
        string $lastMessage,
        float $temperature = 0.5,
        bool $json = false
    ): array {
        $messages = [['role' => 'system', 'content' => $systemPrompt]];
        $lastRole = null;

        $push = function (string $role, string $text) use (&$messages, &$lastRole): void {
            $text = trim($text);
            if ($text === '') {
                return;
            }
            if ($lastRole === $role) {
                $messages[array_key_last($messages)]['content'] .= "\n" . $text;

                return;
            }
            $messages[] = ['role' => $role, 'content' => $text];
            $lastRole = $role;
        };

        foreach ($conversationHistory as $turn) {
            $push(($turn['direction'] ?? 'inbound') === 'outbound' ? 'assistant' : 'user', (string) ($turn['content'] ?? ''));
        }
        $push('user', $lastMessage);

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
        ];

        if ($json) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $result = $this->sendRequest($apiKey, $payload);

        if (! $result['success']) {
            return ['success' => false, 'text' => null, 'prompt_tokens' => 0, 'completion_tokens' => 0];
        }

        $data = $result['data'];
        $text = $data['choices'][0]['message']['content'] ?? null;

        return [
            'success' => $text !== null,
            'text' => $text,
            'prompt_tokens' => $data['usage']['prompt_tokens'] ?? 0,
            'completion_tokens' => $data['usage']['completion_tokens'] ?? 0,
        ];
    }

    protected function sendRequest(string $apiKey, array $payload): array
    {
        try {
            $response = Http::withToken($apiKey)
                ->withHeaders([
                    'HTTP-Referer' => config('app.url'),
                    'X-Title' => config('app.name'),
                ])
                ->timeout(30)
                ->retry(2, 1000)
                ->post("{$this->apiUrl}/chat/completions", $payload);

            $result = $response->json();

            Log::channel('ai')->info('OpenRouter API call', [
                'model' => $payload['model'] ?? null,
                'status_code' => $response->status(),
                'success' => $response->successful(),
            ]);

            if ($response->successful()) {
                return ['success' => true, 'data' => $result];
            }

            Log::channel('ai')->warning('OpenRouter API error', [
                'error' => $result['error']['message'] ?? 'Unknown error',
            ]);

            return ['success' => false, 'error_message' => $result['error']['message'] ?? 'Unknown error', 'data' => $result];
        } catch (\Exception $e) {
            Log::channel('ai')->error('OpenRouter request failed', [
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'error_message' => $e->getMessage(), 'data' => null];
        }
    }
}
