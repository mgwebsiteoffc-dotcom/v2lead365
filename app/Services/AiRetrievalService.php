<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\AiKnowledgeChunk;
use Illuminate\Support\Collection;

class AiRetrievalService
{
    public function __construct(protected GeminiService $gemini) {}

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

        if ($candidates->isEmpty()) {
            $candidates = AiKnowledgeChunk::where('ai_agent_id', $agent->id)
                ->limit(200)
                ->get();
        }

        if ($candidates->isEmpty()) {
            return collect();
        }

        $queryEmbedding = $this->gemini->embedText($query);

        if (empty($queryEmbedding)) {
            return collect();
        }

        return $candidates
            ->map(function (AiKnowledgeChunk $chunk) use ($queryEmbedding) {
                $chunk->relevance_score = $this->cosineSimilarity($queryEmbedding, $chunk->embedding ?? []);
                return $chunk;
            })
            ->sortByDesc('relevance_score')
            ->take($topK)
            ->values();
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
