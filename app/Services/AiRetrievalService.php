<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\AiKnowledgeChunk;
use Illuminate\Support\Collection;

class AiRetrievalService
{
    public function __construct(protected GeminiService $gemini, protected AiProviderService $aiProvider) {}

    /**
     * Two-stage retrieval: a MySQL FULLTEXT match narrows the
     * candidate pool (no vector DB available), then embeddings are
     * reranked by cosine similarity in PHP.
     */
    public function retrieve(AiAgent $agent, string $query, ?int $topK = null): Collection
    {
        $topK ??= config('whatify.gemini.retrieval_top_k', 5);

        $candidates = AiKnowledgeChunk::where('ai_agent_id', $agent->id)
            ->whereFullText('content', $query)
            ->limit(200)
            ->get();

        $matchedByText = $candidates->isNotEmpty();

        if ($candidates->isEmpty()) {
            $candidates = AiKnowledgeChunk::where('ai_agent_id', $agent->id)
                ->limit(200)
                ->get();
        }

        if ($candidates->isEmpty()) {
            return collect();
        }

        // Embeddings come from whichever provider the platform has (Gemini or OpenAI).
        // Chunks embedded with a different model have a different vector length, so
        // they are scored by the keyword match instead of by cosine similarity.
        $queryEmbedding = $this->aiProvider->embedBatch([$query])[0] ?? [];

        return $candidates
            ->map(function (AiKnowledgeChunk $chunk) use ($queryEmbedding, $matchedByText) {
                $chunk->relevance_score = $this->score($queryEmbedding, $chunk->embedding ?? [], $matchedByText);

                return $chunk;
            })
            ->sortByDesc('relevance_score')
            ->filter(fn ($chunk) => $chunk->relevance_score >= (float) config('whatify.gemini.min_relevance_score', 0.55))
            ->take($topK)
            ->values();
    }

    protected function score(array $queryEmbedding, array $chunkEmbedding, bool $matchedByText): float
    {
        if ($queryEmbedding !== [] && count($chunkEmbedding) === count($queryEmbedding)) {
            return $this->cosineSimilarity($queryEmbedding, $chunkEmbedding);
        }

        // No usable vectors (no embedding key, or chunks embedded by another model):
        // a keyword hit is a reasonable 0.6, anything else is noise.
        return $matchedByText ? 0.6 : 0.0;
    }

    protected function cosineSimilarity(array $a, array $b): float
    {
        if (empty($a) || empty($b) || count($a) !== count($b)) {
            return 0.0;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        foreach ($a as $i => $valueA) {
            $valueB = $b[$i];
            $dot += $valueA * $valueB;
            $normA += $valueA ** 2;
            $normB += $valueB ** 2;
        }

        if ($normA <= 0 || $normB <= 0) {
            return 0.0;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }
}
