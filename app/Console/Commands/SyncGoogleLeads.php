<?php

namespace App\Console\Commands;

use App\Models\GoogleAdsIntegration;
use App\Services\GoogleLeadProcessor;
use Illuminate\Console\Command;

class SyncGoogleLeads extends Command
{
    protected $signature = 'leadflow:sync-google-leads
                            {--hours=24 : How many hours back to sync (default: 24)}';

    protected $description = 'Pull Google Ads lead form submissions (safety net for the webhook) for all active integrations';

    public function handle(GoogleLeadProcessor $processor): int
    {
        $hours = (int) $this->option('hours');
        $from = now()->subHours($hours)->format('Y-m-d');
        $to = now()->format('Y-m-d');

        $integrations = GoogleAdsIntegration::where('is_active', true)
            ->where('status', 'connected')
            ->whereNotNull('customer_id')
            ->get();

        if ($integrations->isEmpty()) {
            $this->info('No active Google Ads integrations found.');
            return self::SUCCESS;
        }

        foreach ($integrations as $integration) {
            $this->line("  → Org #{$integration->organization_id} | {$integration->customer_name}");

            $result = $processor->syncLeads($integration, $from, $to, null, 'scheduled');

            $result['success']
                ? $this->info("    ✓ {$result['message']} (took {$result['duration']}s)")
                : $this->error("    ✗ {$result['message']}");
        }

        return self::SUCCESS;
    }
}
