<?php

namespace App\Jobs;

use App\Models\Lead;
use App\Models\PipelineStage;
use App\Services\MetaStageEventService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendStageMetaEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120, 600];

    public function __construct(
        protected int $leadId,
        protected int $newStageId,
        protected ?int $oldStageId = null,
        protected bool $isNewLead = false
    ) {}

    /**
     * Create for new lead
     */
    public static function dispatchNewLead(int $leadId): self
    {
        $lead = Lead::find($leadId);
        $stageId = $lead?->pipeline_stage_id ?? 0;

        return new self(
            leadId: $leadId,
            newStageId: $stageId,
            oldStageId: null,
            isNewLead: true
        );
    }

    public function handle(MetaStageEventService $stageEventService): void
    {
        $lead = Lead::with(['stage', 'organization'])->find($this->leadId);

        if (!$lead) {
            Log::warning("SendStageMetaEvent: Lead {$this->leadId} not found");
            return;
        }

        if ($this->isNewLead) {
            $stageEventService->onLeadCreated($lead);
        } else {
            $newStage = PipelineStage::find($this->newStageId);
            $oldStage = $this->oldStageId ? PipelineStage::find($this->oldStageId) : null;

            if (!$newStage) {
                Log::warning("SendStageMetaEvent: Stage {$this->newStageId} not found");
                return;
            }

            $stageEventService->onStageChange($lead, $newStage, $oldStage);
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("SendStageMetaEvent failed permanently", [
            'lead_id' => $this->leadId,
            'stage_id' => $this->newStageId,
            'error' => $exception->getMessage(),
        ]);
    }
}