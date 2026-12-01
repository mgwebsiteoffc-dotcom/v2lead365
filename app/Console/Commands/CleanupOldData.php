<?php

namespace App\Console\Commands;

use App\Models\Activity;
use App\Models\Lead;
use Illuminate\Console\Command;

class CleanupOldData extends Command
{
    protected $signature = 'leadflow:cleanup';
    protected $description = 'Cleanup old soft-deleted data and old notifications';

    public function handle(): int
    {
        // Permanently delete leads trashed more than 30 days ago
        $deletedLeads = Lead::onlyTrashed()
            ->where('deleted_at', '<', now()->subDays(30))
            ->forceDelete();

        // Delete old read notifications (older than 60 days)
        $deletedNotifications = \DB::table('notifications')
            ->whereNotNull('read_at')
            ->where('read_at', '<', now()->subDays(60))
            ->delete();

        $this->info("Cleaned up: {$deletedLeads} leads, {$deletedNotifications} notifications.");

        return self::SUCCESS;
    }
}