<?php

namespace App\Jobs;

use App\Services\MetaLeadProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessMetaWebhookLead implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(
        protected string $pageId,
        protected string $leadgenId,
        protected ?string $formId = null
    ) {}

    public function handle(MetaLeadProcessor $processor): void
    {
        $processor->processWebhookLead($this->pageId, $this->leadgenId, $this->formId);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Meta webhook lead job failed", [
            'page_id' => $this->pageId,
            'leadgen_id' => $this->leadgenId,
            'form_id' => $this->formId,
            'error' => $exception->getMessage(),
        ]);
    }
}