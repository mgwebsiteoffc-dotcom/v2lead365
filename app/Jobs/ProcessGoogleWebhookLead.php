<?php

namespace App\Jobs;

use App\Services\GoogleLeadProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessGoogleWebhookLead implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(
        protected int $integrationId,
        protected array $payload
    ) {}

    public function handle(GoogleLeadProcessor $processor): void
    {
        $processor->processWebhookLead($this->integrationId, $this->payload);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Google webhook lead job failed', [
            'integration_id' => $this->integrationId,
            'google_lead_id' => $this->payload['lead_id'] ?? null,
            'error' => $exception->getMessage(),
        ]);
    }
}
