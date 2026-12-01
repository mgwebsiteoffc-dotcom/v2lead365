<?php

namespace App\Console\Commands;

use App\Models\WhatsappAccount;
use App\Services\WhatsappFlowSyncService;
use Illuminate\Console\Command;

class SyncWhatsappFlowsCommand extends Command
{
    protected $signature = 'whatsapp:sync-flows {--account= : Specific account ID}';
    protected $description = 'Sync WhatsApp Flows from Meta into local database';

    public function handle(WhatsappFlowSyncService $syncService): int
    {
        $query = WhatsappAccount::where('status', 'connected');

        if ($accountId = $this->option('account')) {
            $query->where('id', $accountId);
        }

        $accounts = $query->get();

        if ($accounts->isEmpty()) {
            $this->warn('No connected WhatsApp accounts found.');
            return self::SUCCESS;
        }

        $total = 0;

        foreach ($accounts as $account) {
            $result = $syncService->syncAccountFlows($account);

            if ($result['success']) {
                $this->info("Account {$account->id}: {$result['synced']} flow(s) synced.");
                $total += $result['synced'];
            } else {
                $this->error("Account {$account->id}: " . ($result['error'] ?? 'Unknown error'));
            }
        }

        $this->info("Done. Total synced: {$total}");
        return self::SUCCESS;
    }
}