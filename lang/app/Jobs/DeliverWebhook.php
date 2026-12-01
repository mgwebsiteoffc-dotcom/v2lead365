<?php

namespace App\Jobs;

use App\Models\Webhook;
use App\Models\WebhookLog;
use App\Services\WebhookService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DeliverWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [60, 300, 900];

    public function __construct(
        protected Webhook $webhook,
        protected WebhookLog $log,
        protected array $payload
    ) {}

    public function handle(WebhookService $webhookService): void
    {
        $webhookService->deliver($this->webhook, $this->log, $this->payload);
    }

    public function failed(\Throwable $exception): void
    {
        $this->log->update([
            'status' => 'failed',
            'response_body' => 'Max retries reached: ' . $exception->getMessage(),
        ]);
    }
}