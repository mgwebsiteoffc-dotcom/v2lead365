<?php

namespace App\Console\Commands;

use App\Models\MetaIntegration;
use App\Services\MetaLeadProcessor;
use Illuminate\Console\Command;

class SyncMetaLeads extends Command
{
    protected $signature = 'leadflow:sync-meta-leads
                            {--hours=24 : How many hours back to sync (default: 24)}';

    protected $description = 'Sync Meta (Facebook) leads for all active integrations';

    public function handle(MetaLeadProcessor $leadProcessor): int
    {
        $hours = (int) $this->option('hours');
        $dateFrom = now()->subHours($hours)->format('Y-m-d');
        $dateTo = now()->format('Y-m-d');

        $integrations = MetaIntegration::where('is_active', true)->get();

        if ($integrations->isEmpty()) {
            $this->info('No active Meta integrations found.');
            return self::SUCCESS;
        }

        $this->info("Syncing Meta leads for {$integrations->count()} integration(s) (last {$hours}h)...");

        foreach ($integrations as $integration) {
            $this->line("  → Org #{$integration->organization_id} | Page: {$integration->page_name}");

            $result = $leadProcessor->syncLeadsWithDateRange(
                integration: $integration,
                dateFrom: $dateFrom,
                dateTo: $dateTo,
            );

            if ($result['success']) {
                $this->info("    ✓ {$result['message']} (took {$result['duration']}s)");
            } else {
                $this->error("    ✗ {$result['message']}");
            }
        }

        $this->info('Done.');

        return self::SUCCESS;
    }
}
