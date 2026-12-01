<?php

namespace App\Jobs;

use App\Models\AiKnowledgeSource;
use App\Services\AiKnowledgeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class IngestKnowledgeSourceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 600;

    public function __construct(
        public AiKnowledgeSource $source
    ) {}

    public function handle(AiKnowledgeService $knowledgeService): void
    {
        $source = $this->source->fresh();

        if (!$source) {
            return;
        }

        $source->update(['status' => 'processing']);

        try {
            $knowledgeService->indexSource($source);
        } catch (\Exception $e) {
            Log::channel('ai')->error('Knowledge source indexing failed', [
                'ai_knowledge_source_id' => $source->id,
                'error' => $e->getMessage(),
            ]);

            $source->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }

    public function failed(Throwable $exception): void
    {
        $this->source->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
        ]);
    }
}
