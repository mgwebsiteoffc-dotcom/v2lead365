<?php

namespace App\Jobs;

use App\Models\Lead;
use App\Services\MetaConversionsApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendMetaConversionEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [60, 300, 900];

    public function __construct(
        protected int $leadId,
        protected string $eventName,
        protected array $options = []
    ) {}

    public function handle(MetaConversionsApiService $capiService): void
    {
        $lead = Lead::with(['stage', 'organization'])->find($this->leadId);

        if (!$lead) {
            Log::warning("CAPI Job: Lead {$this->leadId} not found");
            return;
        }

        $capiService->sendEvent($lead, $this->eventName, $this->options);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("CAPI Job failed permanently", [
            'lead_id' => $this->leadId,
            'event_name' => $this->eventName,
            'error' => $exception->getMessage(),
        ]);
    }
}