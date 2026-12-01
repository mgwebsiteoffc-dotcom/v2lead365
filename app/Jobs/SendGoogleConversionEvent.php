<?php

namespace App\Jobs;

use App\Models\Lead;
use App\Models\PipelineStage;
use App\Services\GoogleConversionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendGoogleConversionEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120, 600];

    public function __construct(
        protected int $leadId,
        protected int $stageId,
        protected bool $force = false
    ) {}

    public function handle(GoogleConversionService $service): void
    {
        $lead = Lead::find($this->leadId);
        $stage = PipelineStage::find($this->stageId);

        if (!$lead || !$stage) {
            Log::warning('SendGoogleConversionEvent: lead or stage missing', [
                'lead_id' => $this->leadId,
                'stage_id' => $this->stageId,
            ]);
            return;
        }

        // Throws on retryable failures so the queue backs off and retries
        $service->sendForStage($lead, $stage, auto: !$this->force, force: $this->force);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('SendGoogleConversionEvent failed permanently', [
            'lead_id' => $this->leadId,
            'stage_id' => $this->stageId,
            'error' => $exception->getMessage(),
        ]);
    }
}
