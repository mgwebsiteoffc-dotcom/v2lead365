<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\Organization;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * AI creative for click-to-WhatsApp ads: ad copy variations (headline, primary
 * text, description, WhatsApp welcome message) and a matching square image.
 *
 * Provider resolution mirrors the AI auto-responder: the platform Gemini key
 * from config('whatify.gemini.*') is used first; if the installation has none,
 * a workspace that configured an AI agent with its own Gemini key can still
 * generate. Billing is decided by the caller (controller) from the token
 * counts returned here.
 */
class AiCreativeService
{
    protected string $apiUrl;

    protected ?string $apiKey;

    protected string $textModel;

    protected string $imageModel;

    public function __construct()
    {
        $this->apiUrl = rtrim((string) config('whatify.gemini.api_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $this->apiKey = config('whatify.gemini.api_key') ?: null;
        $this->textModel = (string) (config('whatify.gemini.generation_model') ?: GeminiService::LATEST_GENERATION_MODEL);
        $this->imageModel = (string) (config('whatify.gemini.image_model') ?: 'gemini-2.5-flash-image');
    }

    public function isAvailable(?Organization $organization = null): bool
    {
        return $this->resolveKey($organization) !== null;
    }

    /**
     * Estimated platform cost of one copy generation / one image, in wallet
     * currency. Zero when the installation did not configure token prices.
     */
    public function estimateCopyCost(int $promptTokens, int $completionTokens): float
    {
        $raw = ($promptTokens / 1000) * (float) config('whatify.gemini.cost_per_1k_input_tokens', 0)
            + ($completionTokens / 1000) * (float) config('whatify.gemini.cost_per_1k_output_tokens', 0);

        return $this->applyMarkup($raw);
    }

    public function estimateImageCost(): float
    {
        return $this->applyMarkup((float) config('whatify.gemini.image_cost', 0));
    }

    /**
     * @param  array{brand?: string, product?: string, audience?: string, goal?: string, tone?: string, offer?: string, language?: string, notes?: string}  $brief
     * @return array{success: bool, variations?: array<int, array{headline: string, primary_text: string, description: string, welcome_message: string, image_prompt: string}>, error?: string, prompt_tokens?: int, completion_tokens?: int}
     */
    public function generateCopy(array $brief, ?Organization $organization = null): array
    {
        $key = $this->resolveKey($organization);
        if (!$key) {
            return ['success' => false, 'error' => 'AI creative is not configured for this Lead365 workspace (no Gemini API key).'];
        }

        $brand = trim((string) ($brief['brand'] ?? ''));
        $product = trim((string) ($brief['product'] ?? ''));
        if ($product === '') {
            return ['success' => false, 'error' => 'Tell the AI what you are advertising first.'];
        }

        $system = <<<TXT
            You are a senior performance marketer writing click-to-WhatsApp ad creatives for small businesses.
            Reply with ONLY a JSON object, no markdown fences, in exactly this shape:
            {"variations":[{"headline":"","primary_text":"","description":"","welcome_message":"","image_prompt":""}]}
            Rules:
            - Exactly 3 variations with different angles: (1) offer-led, (2) benefit-led, (3) urgency or social-proof-led.
            - headline: maximum 40 characters, sentence case, no ALL CAPS, no clickbait, no exaggerated claims.
            - primary_text: 60 to 125 characters, simple words, one clear benefit, and a soft call to action to message on WhatsApp. No emojis, no hashtags, no personal-attribute references (health, finances, body), no "guaranteed" or "free" unless the brief says so.
            - description: up to 30 characters with one concrete detail (price, offer, location or timing); leave empty if nothing fits.
            - welcome_message: the text pre-filled in the customer's WhatsApp composer after they tap the ad. One short polite sentence in the customer's voice, maximum 80 characters, mentioning what they want (e.g. "Hi, I'm interested in the weekend batch. Please share details.").
            - image_prompt: a text-to-image brief for a square, photorealistic ad image that shows the product or the result for the customer; natural light, clean composition, no text, no logos of other brands, 1 to 2 sentences.
            - Keep the brand name exactly as given. Write everything in the requested language (default English). Never invent prices, discounts, certifications or ratings that are not in the brief.
            TXT;

        $lines = [
            'Brand/business: ' . ($brand ?: '(not provided)'),
            'What is advertised: ' . $product,
            'Audience: ' . (trim((string) ($brief['audience'] ?? '')) ?: 'general local customers'),
            'Goal: ' . (trim((string) ($brief['goal'] ?? '')) ?: 'start WhatsApp conversations that become leads'),
            'Tone: ' . (trim((string) ($brief['tone'] ?? '')) ?: 'friendly, clear, trustworthy'),
            'Offer / details to use: ' . (trim((string) ($brief['offer'] ?? '')) ?: '(none)'),
            'Language: ' . (trim((string) ($brief['language'] ?? '')) ?: 'English'),
        ];
        if (filled($brief['notes'] ?? null)) {
            $lines[] = 'Extra notes: ' . trim((string) $brief['notes']);
        }

        $result = $this->request(
            "{$this->apiUrl}/models/{$this->textModel}:generateContent",
            [
                'system_instruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => implode("\n", $lines)]]]],
                'generationConfig' => ['temperature' => 0.9, 'responseMimeType' => 'application/json', 'maxOutputTokens' => 2048],
            ],
            $key,
            timeout: 45
        );

        if (!$result['success']) {
            return ['success' => false, 'error' => $result['error']];
        }

        $parsed = $this->parseJson($this->collectText($result['data']));
        $raw = is_array($parsed) ? ($parsed['variations'] ?? []) : [];
        $raw = is_array($raw) ? $raw : [];

        $variations = [];
        foreach ($raw as $variation) {
            if (!is_array($variation)) {
                continue;
            }
            $headline = $this->oneLine($variation['headline'] ?? '');
            $primary = $this->oneLine($variation['primary_text'] ?? '');
            if ($headline === '' || $primary === '') {
                continue;
            }
            $variations[] = [
                'headline' => Str::limit($headline, 70, ''),
                'primary_text' => Str::limit($primary, 400, ''),
                'description' => Str::limit($this->oneLine($variation['description'] ?? ''), 80, ''),
                'welcome_message' => Str::limit($this->oneLine($variation['welcome_message'] ?? ''), 160, ''),
                'image_prompt' => Str::limit(trim((string) ($variation['image_prompt'] ?? '')), 600, ''),
            ];
            if (count($variations) === 3) {
                break;
            }
        }

        if ($variations === []) {
            return ['success' => false, 'error' => 'The AI did not return usable copy. Try again with a more specific brief.'];
        }

        return [
            'success' => true,
            'variations' => $variations,
            'prompt_tokens' => (int) ($result['data']['usageMetadata']['promptTokenCount'] ?? 0),
            'completion_tokens' => (int) ($result['data']['usageMetadata']['candidatesTokenCount'] ?? 0),
        ];
    }

    /**
     * Write a job description for a hiring role: plain English, no emojis,
     * the same sections every time so roles look consistent.
     *
     * @return array{success: bool, description?: string, error?: string, prompt_tokens?: int, completion_tokens?: int}
     */
    public function generateJobDescription(array $brief, ?Organization $organization = null): array
    {
        $key = $this->resolveKey($organization);
        if (!$key) {
            return ['success' => false, 'error' => 'AI writing is not configured for this Lead365 workspace (no Gemini API key). You can still use the template.'];
        }

        $title = trim((string) ($brief['title'] ?? ''));
        if ($title === '') {
            return ['success' => false, 'error' => 'Enter a role title first.'];
        }

        $system = <<<TXT
            You are an HR writer for small and mid-sized Indian businesses.
            Write ONE job description in plain, simple English that a small-business owner can post as-is.
            Reply with ONLY a JSON object, no markdown fences, in exactly this shape:
            {"description":""}
            Rules for description:
            - Plain text with these headings on their own line: "About the role", "What you will do", "What we are looking for", "Pay and benefits", "How to apply".
            - About the role: 2 short sentences. What you will do: 5 bullet lines starting with "- ". What we are looking for: 5 bullet lines starting with "- ".
            - Pay and benefits: one or two lines using the salary given; if no salary is given, write "Salary: as per experience and market standards." Never invent numbers.
            - How to apply: one line asking the candidate to share name, phone and a short note about their experience.
            - No emojis, no hashtags, no exaggerated claims, no company names other than the one given. Maximum 220 words.
            TXT;

        $lines = [
            'Role title: ' . $title,
            'Department: ' . (trim((string) ($brief['department'] ?? '')) ?: '(not specified)'),
            'Location: ' . (trim((string) ($brief['location'] ?? '')) ?: '(not specified)'),
            'Employment type: ' . (trim((string) ($brief['employment_type'] ?? '')) ?: 'Full-time'),
            'Salary: ' . (trim((string) ($brief['salary'] ?? '')) ?: '(not specified)'),
            'Company: ' . (trim((string) ($brief['company'] ?? '')) ?: '(a small business in India)'),
            'Notes from the employer: ' . (trim((string) ($brief['notes'] ?? '')) ?: '(none)'),
        ];

        $result = $this->request(
            "{$this->apiUrl}/models/{$this->textModel}:generateContent",
            [
                'system_instruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => implode("\n", $lines)]]]],
                'generationConfig' => ['temperature' => 0.6, 'responseMimeType' => 'application/json', 'maxOutputTokens' => 1024],
            ],
            $key,
            timeout: 45
        );

        if (!$result['success']) {
            return ['success' => false, 'error' => $result['error']];
        }

        $text = trim($this->collectText($result['data']));
        $parsed = $this->parseJson($text);
        $description = trim((string) (is_array($parsed) ? ($parsed['description'] ?? '') : $text));
        $description = Str::limit(strip_tags($description), 4000, '');

        if ($description === '') {
            return ['success' => false, 'error' => 'The AI did not return a job description. Try again or use the template.'];
        }

        return [
            'success' => true,
            'description' => $description,
            'prompt_tokens' => (int) ($result['data']['usageMetadata']['promptTokenCount'] ?? 0),
            'completion_tokens' => (int) ($result['data']['usageMetadata']['candidatesTokenCount'] ?? 0),
        ];
    }

    /**
     * Generate a square ad image. Optionally uses an uploaded brand asset
     * (logo / product photo stored on the public disk) as a visual reference.
     *
     * @return array{success: bool, path?: string, url?: string, error?: string, prompt_tokens?: int, completion_tokens?: int}
     */
    public function generateImage(string $prompt, ?string $referencePath = null, ?Organization $organization = null, string $aspectRatio = '1:1'): array
    {
        $key = $this->resolveKey($organization);
        if (!$key) {
            return ['success' => false, 'error' => 'AI image generation is not configured for this Lead365 workspace (no Gemini API key).'];
        }

        $prompt = trim($prompt);
        if ($prompt === '') {
            return ['success' => false, 'error' => 'Describe the image you want first.'];
        }

        $parts = [];

        if ($referencePath && Storage::disk('public')->exists($referencePath)) {
            $mime = $this->mimeFor($referencePath);
            if ($mime) {
                $parts[] = ['inlineData' => ['mimeType' => $mime, 'data' => base64_encode(Storage::disk('public')->get($referencePath))]];
                $prompt .= ' Use the attached image as the brand reference: keep its colours, product look and logo exactly consistent; do not add any text.';
            }
        }

        $parts[] = ['text' => $prompt . ' Photorealistic advertising photograph, square 1:1 composition, natural light, no text, no watermark.'];

        $result = $this->request(
            "{$this->apiUrl}/models/{$this->imageModel}:generateContent",
            [
                'contents' => [['role' => 'user', 'parts' => $parts]],
                'generationConfig' => [
                    'responseModalities' => ['TEXT', 'IMAGE'],
                    'imageConfig' => ['aspectRatio' => in_array($aspectRatio, ['1:1', '4:5', '4:3', '16:9', '9:16'], true) ? $aspectRatio : '1:1'],
                ],
            ],
            $key,
            timeout: 120,
            retries: 0
        );

        if (!$result['success']) {
            return ['success' => false, 'error' => $result['error']];
        }

        $data = $this->collectImage($result['data']);
        if ($data === null) {
            return ['success' => false, 'error' => 'The AI returned no image. Try a shorter, more concrete prompt.'];
        }

        $bytes = base64_decode($data, true);
        if ($bytes === false || strlen($bytes) < 64) {
            return ['success' => false, 'error' => 'The AI returned an unreadable image. Please try again.'];
        }

        $folder = $organization ? 'whatsapp-ads/' . $organization->id : 'whatsapp-ads';
        $path = $folder . '/' . Str::uuid() . '.png';

        Storage::disk('public')->put($path, $bytes);

        return [
            'success' => true,
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
            'prompt_tokens' => (int) ($result['data']['usageMetadata']['promptTokenCount'] ?? 0),
            'completion_tokens' => (int) ($result['data']['usageMetadata']['candidatesTokenCount'] ?? 0),
        ];
    }

    /* ===================================================================
     |  Internals
     |===================================================================*/

    protected function resolveKey(?Organization $organization): ?string
    {
        if (!empty($this->apiKey)) {
            return $this->apiKey;
        }

        if ($organization) {
            try {
                $agent = AiAgent::query()
                    ->where('provider', 'gemini')
                    ->where('use_own_key', true)
                    ->whereNotNull('gemini_api_key')
                    ->whereHas('user', fn ($query) => $query->where('organization_id', $organization->id))
                    ->first();

                if ($agent?->gemini_api_key) {
                    return (string) $agent->gemini_api_key;
                }
            } catch (Throwable $e) {
                Log::channel('ai')->warning('AI creative: could not read workspace Gemini key', ['error' => $e->getMessage()]);
            }
        }

        return null;
    }

    protected function applyMarkup(float $raw): float
    {
        if ($raw <= 0) {
            return 0.0;
        }

        return round($raw * (1 + (float) config('whatify.gemini.markup_percentage', 50) / 100), 4);
    }

    protected function request(string $url, array $payload, string $key, int $timeout = 45, int $retries = 2): array
    {
        try {
            $pending = Http::withHeaders(['x-goog-api-key' => $key])->timeout($timeout);

            if ($retries > 0) {
                $pending = $pending->retry($retries, 1000);
            }

            $response = $pending->post($url, $payload);
            $body = $response->json();

            Log::channel('ai')->info('Gemini creative call', [
                'url' => preg_replace('#^(https?://[^/]+).*#', '$1/…', $url),
                'status_code' => $response->status(),
                'success' => $response->successful(),
                'prompt_tokens' => $body['usageMetadata']['promptTokenCount'] ?? null,
                'completion_tokens' => $body['usageMetadata']['candidatesTokenCount'] ?? null,
            ]);

            if ($response->successful() && is_array($body)) {
                if (isset($body['promptFeedback']['blockReason'])) {
                    return ['success' => false, 'error' => 'The prompt was blocked by the AI safety filter (' . $body['promptFeedback']['blockReason'] . '). Rephrase it and try again.', 'data' => $body];
                }

                return ['success' => true, 'data' => $body];
            }

            $error = is_array($body) ? ($body['error']['message'] ?? 'Unknown error') : 'Unknown error';

            // Retired model name in .env (e.g. gemini-2.0-flash) → one retry with the current model.
            if ($retryUrl = GeminiService::retiredModelRetryUrl($url, $response->status(), is_string($error) ? $error : null)) {
                Log::channel('ai')->warning('Gemini model retired — retrying with the current model', ['url' => $url, 'retry_url' => $retryUrl]);

                return $this->request($retryUrl, $payload, $key, $timeout, $retries);
            }

            Log::channel('ai')->warning('Gemini creative error', ['error' => $error]);

            return ['success' => false, 'error' => $error, 'data' => is_array($body) ? $body : null];
        } catch (Throwable $e) {
            Log::channel('ai')->error('Gemini creative request failed', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage(), 'data' => null];
        }
    }

    protected function collectText(array $data): string
    {
        $parts = $data['candidates'][0]['content']['parts'] ?? [];
        $text = '';
        foreach ((array) $parts as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $text .= $part['text'];
            }
        }

        return trim($text);
    }

    protected function collectImage(array $data): ?string
    {
        $parts = $data['candidates'][0]['content']['parts'] ?? [];
        foreach ((array) $parts as $part) {
            $inline = $part['inlineData'] ?? $part['inline_data'] ?? null;
            if (is_array($inline) && !empty($inline['data']) && is_string($inline['data'])) {
                return $inline['data'];
            }
        }

        return null;
    }

    protected function parseJson(string $text): ?array
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        $decoded = json_decode($text, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Strip markdown fences / leading prose and retry with the outermost braces.
        if (preg_match('/\{.*\}/s', $text, $match)) {
            $decoded = json_decode($match[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    protected function oneLine(mixed $value): string
    {
        $value = is_scalar($value) ? (string) $value : '';

        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }

    protected function mimeFor(string $path): ?string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => null,
        };
    }
}
