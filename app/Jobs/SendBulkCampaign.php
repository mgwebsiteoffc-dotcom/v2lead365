<?php

namespace App\Jobs;

use App\Models\BulkCampaign;
use App\Models\BulkCampaignRecipient;
use App\Services\BulkCampaignSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/** Sends a bulk campaign's pending recipients in the background, cancelling cleanly. */
class SendBulkCampaign implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 1800;

    public function __construct(public BulkCampaign $campaign) {}

    public function handle(BulkCampaignSender $sender): void
    {
        $campaign = $this->campaign->fresh();

        if (!$campaign || !in_array($campaign->status, ['queued', 'sending'], true)) {
            return;
        }

        $campaign->update(['status' => 'sending', 'started_at' => $campaign->started_at ?? now()]);

        $pauseMicroseconds = $campaign->channel === 'whatsapp' ? 150000 : 50000;

        $campaign->recipients()->where('status', 'pending')->orderBy('id')->chunkById(50, function ($batch) use ($campaign, $sender, $pauseMicroseconds): void {
            // Stop as soon as the campaign is cancelled from the UI
            if ($campaign->fresh()->status === 'cancelled') {
                return false;
            }

            foreach ($batch as $recipient) {
                $result = $sender->send($campaign, $recipient);

                $recipient->update([
                    'status' => $result['ok'] ? 'sent' : 'failed',
                    'error' => $result['ok'] ? null : mb_substr((string) ($result['error'] ?? 'Send failed'), 0, 255),
                    'sent_at' => $result['ok'] ? now() : null,
                ]);

                usleep($pauseMicroseconds);
            }

            $campaign->refreshCounts();
        });

        $campaign->refreshCounts();

        Log::info('Bulk campaign finished', ['campaign' => $campaign->id, 'sent' => $campaign->sent_count, 'failed' => $campaign->failed_count]);
    }
}
