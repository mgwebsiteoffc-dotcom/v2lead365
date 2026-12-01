<?php

namespace App\Console\Commands;

use App\Models\WhatsappAutomationMessage;
use App\Services\WalletService;
use Illuminate\Console\Command;

/**
 * Legacy cleanup for wallet holds created before messages were billed
 * immediately. Such a hold may never have received a delivery webhook, so
 * after a generous window we release it back to the wallet. Messages billed
 * immediately have a completed (not pending) debit and are never touched.
 */
class ReleaseStaleWalletHolds extends Command
{
    protected $signature = 'leadflow:release-stale-wallet-holds {--hours=24}';
    protected $description = 'Release WhatsApp automation wallet holds that never received a delivery confirmation';

    public function handle(WalletService $walletService): int
    {
        $hours = (int) $this->option('hours');
        $cutoff = now()->subHours($hours);

        $staleMessages = WhatsappAutomationMessage::whereIn('status', ['queued', 'sent'])
            ->where('created_at', '<', $cutoff)
            ->whereHas('walletTransaction', fn ($query) => $query->where('status', 'pending'))
            ->with('walletTransaction')
            ->get();

        $released = 0;

        foreach ($staleMessages as $message) {
            $transaction = $message->walletTransaction;

            if ($transaction && $transaction->status === 'pending') {
                $walletService->settleFailed($transaction, 'no delivery confirmation received within ' . $hours . 'h');
                $released++;
            }

            $message->update(['status' => 'failed', 'error_message' => 'No delivery confirmation received', 'failed_at' => now()]);
        }

        $this->info("Released {$released} stale wallet hold(s).");

        return self::SUCCESS;
    }
}
