<?php

namespace App\Console\Commands;

use App\Models\WhatsappAccount;
use App\Services\WhatsappApiService;
use Illuminate\Console\Command;

class SyncAllTemplates extends Command
{
    protected $signature = 'whatsapp:sync-templates {--account= : Specific account ID}';
    protected $description = 'Sync message templates from WhatsApp for all connected accounts';

    public function handle(WhatsappApiService $whatsappApi): int
    {
        $query = WhatsappAccount::where('status', 'connected');

        if ($accountId = $this->option('account')) {
            $query->where('id', $accountId);
        }

        $accounts = $query->get();

        if ($accounts->isEmpty()) {
            $this->warn('No connected WhatsApp accounts found.');
            return Command::SUCCESS;
        }

        $this->info("Syncing templates for {$accounts->count()} account(s)...");

        foreach ($accounts as $account) {
            $this->line("  → Account #{$account->id}: {$account->display_name} ({$account->phone_number})");

            try {
                $job = new \App\Jobs\SyncTemplates($account);
                $job->handle($whatsappApi);

                $count = $account->templates()->count();
                $this->info("    ✓ {$count} templates synced");

            } catch (\Exception $e) {
                $this->error("    ✗ Failed: {$e->getMessage()}");
            }
        }

        $this->info('Done!');
        return Command::SUCCESS;
    }
}