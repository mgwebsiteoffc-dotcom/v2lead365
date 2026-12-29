<?php

namespace App\Services;

use App\Models\AiKnowledgeChunk;
use App\Models\AiKnowledgeSource;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser as PdfParser;

class AiKnowledgeService
{
    protected const MAX_CHUNKS_PER_SOURCE = 300;
    protected const MAX_WEBSITE_PAGES = 15;

    public function __construct(protected GeminiService $gemini, protected AiBillingService $billing) {}

    public function indexSource(AiKnowledgeSource $source): void
    {
        try {
            $text = match ($source->type) {
                'pdf' => $this->extractPdfText($source->file_path ?? ''),
                'website' => $this->extractWebsiteText($source->source_url ?? ''),
                default => $source->content ?? '',
            };
        } catch (\Exception $e) {
            Log::channel('ai')->error('Knowledge source extraction failed', [
                'ai_knowledge_source_id' => $source->id,
                'type' => $source->type,
                'error' => $e->getMessage(),
            ]);

            $source->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
            return;
        }

        $chunks = $source->type === 'faq'
            ? $this->chunkFaq($text)
            : $this->chunkText($text);

        $chunks = array_values(array_filter($chunks, fn (string $c) => trim($c) !== ''));

        if (count($chunks) > self::MAX_CHUNKS_PER_SOURCE) {
            Log::channel('ai')->info('Knowledge source chunk count truncated', [
                'ai_knowledge_source_id' => $source->id,
                'original_chunk_count' => count($chunks),
                'cap' => self::MAX_CHUNKS_PER_SOURCE,
            ]);
            $chunks = array_slice($chunks, 0, self::MAX_CHUNKS_PER_SOURCE);
        }

        if (empty($chunks)) {
            $source->update([
                'status' => 'failed',
                'error_message' => 'No content to index.',
            ]);
            return;
        }

        $owner = $source->aiAgent->user;

        // Estimate the bill for ALL chunks up front so we refuse before spending
        // any Gemini quota, rather than embedding first and finding out too late.
        $estimatedTokens = array_sum(array_map(fn (string $c) => $this->estimateTokenCount($c), $chunks));
        $estimatedCost = $this->billing->estimateEmbeddingCost($estimatedTokens);

        if ($owner && !$this->billing->hasBalance($owner, $estimatedCost)) {
            $source->update([
                'status' => 'failed',
                'error_message' => "Insufficient AI balance to index this content (estimated cost: ₹{$estimatedCost}). Please top up your AI wallet (AI Wallet in the sidebar).",
            ]);
            return;
        }

        $source->chunks()->delete();

        $embeddings = app(AiProviderService::class)->embedBatch($chunks);

        $billedTokens = 0;

        foreach ($chunks as $index => $content) {
            $embedding = $embeddings[$index] ?? [];

            if (empty($embedding)) {
                continue;
            }

            $tokenCount = $this->estimateTokenCount($content);
            $billedTokens += $tokenCount;

            AiKnowledgeChunk::create([
                'ai_knowledge_source_id' => $source->id,
                'ai_agent_id' => $source->ai_agent_id,
                'content' => $content,
                'embedding' => $embedding,
                'token_count' => $tokenCount,
                'chunk_index' => $index,
            ]);
        }

        $indexedCount = $source->chunks()->count();

        // Only charge for chunks that actually got embedded — not for ones
        // Gemini failed on, since no usable result was returned for those.
        if ($owner && $billedTokens > 0) {
            $cost = $this->billing->estimateEmbeddingCost($billedTokens);
            $markup = (float) config('whatify.gemini.markup_percentage', 50);

            $this->billing->charge(
                $owner,
                $cost,
                "AI knowledge indexing ({$source->title}) — {$indexedCount} chunk(s), ~{$billedTokens} embedding tokens, incl. {$markup}% platform markup",
                'ai_indexing',
                $source->id,
                ['provider' => app(AiProviderService::class)->availability()['gemini'] ? 'gemini' : 'openai', 'prompt_tokens' => (int) $billedTokens, 'completion_tokens' => 0, 'agent_id' => $source->ai_agent_id, 'chunks' => $indexedCount]
            );
        }

        $source->update([
            'status' => $indexedCount > 0 ? 'indexed' : 'failed',
            'error_message' => $indexedCount > 0 ? null : 'Embedding generation failed for all chunks.',
            'chunk_count' => $indexedCount,
            'last_indexed_at' => now(),
        ]);
    }

    /**
     * Sentence-aware chunker: groups sentences into ~500-800 token
     * chunks with a small trailing overlap so answers near a chunk
     * boundary aren't lost.
     */
    public function chunkText(string $text, int $targetWords = 550, int $overlapWords = 60): array
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));

        if ($text === '') {
            return [];
        }

        $sentences = preg_split('/(?<=[.!?])\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);

        $chunks = [];
        $current = [];
        $currentWords = 0;

        foreach ($sentences as $sentence) {
            $words = str_word_count($sentence);

            if ($currentWords + $words > $targetWords && !empty($current)) {
                $chunks[] = implode(' ', $current);

                $overlap = [];
                $overlapCount = 0;
                for ($i = count($current) - 1; $i >= 0 && $overlapCount < $overlapWords; $i--) {
                    array_unshift($overlap, $current[$i]);
                    $overlapCount += str_word_count($current[$i]);
                }

                $current = $overlap;
                $currentWords = $overlapCount;
            }

            $current[] = $sentence;
            $currentWords += $words;
        }

        if (!empty($current)) {
            $chunks[] = implode(' ', $current);
        }

        return $chunks;
    }

    /**
     * FAQ content is expected as repeated "Q: ...\nA: ..." blocks.
     * Each Q/A pair becomes its own chunk for precise retrieval.
     */
    public function chunkFaq(string $text): array
    {
        $text = trim($text);

        if ($text === '') {
            return [];
        }

        preg_match_all('/Q:\s*(.+?)\s*A:\s*(.+?)(?=(\n\s*Q:|\z))/is', $text, $matches, PREG_SET_ORDER);

        if (empty($matches)) {
            // Not in "Q:/A:" format — fall back to generic chunking.
            return $this->chunkText($text);
        }

        return array_map(
            fn (array $m) => 'Q: ' . trim($m[1]) . "\nA: " . trim($m[2]),
            $matches
        );
    }

    protected function extractPdfText(string $filePath): string
    {
        if ($filePath === '' || !Storage::disk('local')->exists($filePath)) {
            throw new \RuntimeException('PDF file not found.');
        }

        $parser = new PdfParser();
        $pdf = $parser->parseFile(Storage::disk('local')->path($filePath));

        return $pdf->getText();
    }

    /**
     * Fetches the given URL plus up to MAX_WEBSITE_PAGES-1 same-domain
     * pages linked from it (depth 1), strips boilerplate, and
     * concatenates the readable text for chunking.
     */
    protected function extractWebsiteText(string $url): string
    {
        if ($url === '') {
            throw new \RuntimeException('No URL provided.');
        }

        $baseHost = parse_url($url, PHP_URL_HOST);

        if (!$baseHost) {
            throw new \RuntimeException('Invalid URL.');
        }

        $visited = [];
        $queue = [$url];
        $pages = [];

        while (!empty($queue) && count($pages) < self::MAX_WEBSITE_PAGES) {
            $current = array_shift($queue);
            $key = rtrim($current, '/');

            if (isset($visited[$key])) {
                continue;
            }
            $visited[$key] = true;

            $html = $this->fetchSafely($current);

            if ($html === null) {
                continue;
            }

            [$text, $links] = $this->parseHtml($html, $current);

            if (trim($text) !== '') {
                $pages[] = $text;
            }

            foreach ($links as $link) {
                if (count($queue) + count($pages) >= self::MAX_WEBSITE_PAGES) {
                    break;
                }

                if (parse_url($link, PHP_URL_HOST) === $baseHost && !isset($visited[rtrim($link, '/')])) {
                    $queue[] = $link;
                }
            }
        }

        if (empty($pages)) {
            throw new \RuntimeException('Could not fetch any readable content from this website.');
        }

        return implode("\n\n", $pages);
    }

    /**
     * SSRF guard: only fetches public http(s) hosts, resolves the
     * hostname and rejects private/loopback/link-local/reserved IPs,
     * and validates redirect targets the same way instead of letting
     * the HTTP client follow them blindly.
     */
    protected function fetchSafely(string $url, int $redirectsLeft = 2): ?string
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);

        if (!in_array($scheme, ['http', 'https'], true) || !$host) {
            Log::channel('ai')->warning('Blocked website fetch: invalid scheme/host', ['url' => $url]);
            return null;
        }

        $ip = gethostbyname($host);

        if ($ip === $host || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            Log::channel('ai')->warning('Blocked website fetch: private or unresolvable host', [
                'url' => $url,
                'host' => $host,
            ]);
            return null;
        }

        try {
            $response = Http::withOptions(['allow_redirects' => false])
                ->timeout(15)
                ->get($url);
        } catch (\Exception $e) {
            Log::channel('ai')->warning('Website fetch failed', ['url' => $url, 'error' => $e->getMessage()]);
            return null;
        }

        if (in_array($response->status(), [301, 302, 303, 307, 308], true)) {
            $location = $response->header('Location');
            $absolute = $location ? $this->resolveUrl($location, $url) : null;

            return ($absolute && $redirectsLeft > 0)
                ? $this->fetchSafely($absolute, $redirectsLeft - 1)
                : null;
        }

        return $response->successful() ? $response->body() : null;
    }

    /**
     * @return array{0: string, 1: string[]} [visible text, same-page absolute links]
     */
    protected function parseHtml(string $html, string $baseUrl): array
    {
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($doc);

        foreach ($xpath->query('//script | //style | //nav | //footer | //header | //noscript') as $node) {
            $node->parentNode?->removeChild($node);
        }

        $body = $doc->getElementsByTagName('body')->item(0);
        $text = $body ? trim(preg_replace('/\s+/', ' ', $body->textContent)) : '';

        $links = [];
        foreach ($doc->getElementsByTagName('a') as $a) {
            $href = $a->getAttribute('href');

            if ($href === '') {
                continue;
            }

            $resolved = $this->resolveUrl($href, $baseUrl);

            if ($resolved) {
                $links[] = strtok($resolved, '#');
            }
        }

        return [$text, array_values(array_unique($links))];
    }

    protected function resolveUrl(string $href, string $baseUrl): ?string
    {
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }

        if (str_starts_with($href, '//')) {
            $scheme = parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https';
            return "{$scheme}:{$href}";
        }

        if (str_starts_with($href, '#') || str_starts_with($href, 'mailto:')
            || str_starts_with($href, 'tel:') || str_starts_with($href, 'javascript:')) {
            return null;
        }

        $parts = parse_url($baseUrl);

        if (!$parts || !isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');

        if (str_starts_with($href, '/')) {
            return $origin . $href;
        }

        $basePath = $parts['path'] ?? '/';
        $baseDir = rtrim(substr($basePath, 0, strrpos($basePath, '/') + 1), '/');

        return $origin . $baseDir . '/' . $href;
    }

    protected function estimateTokenCount(string $text): int
    {
        // Rough heuristic (~4 chars/token) — good enough for cost estimation,
        // Gemini returns the authoritative count at generation time.
        return (int) ceil(mb_strlen($text) / 4);
    }
}
