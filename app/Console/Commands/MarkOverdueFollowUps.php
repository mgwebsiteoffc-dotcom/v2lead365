<?php

namespace App\Console\Commands;

use App\Models\FollowUp;
use Illuminate\Console\Command;

class MarkOverdueFollowUps extends Command
{
    protected $signature = 'leadflow:mark-overdue';
    protected $description = 'Mark overdue follow-ups as missed';

    public function handle(): int
    {
        $count = FollowUp::where('status', 'pending')
            ->where('scheduled_at', '<', now()->subHours(24))
            ->update(['status' => 'missed']);

        $this->info("Marked {$count} follow-ups as missed.");

        return self::SUCCESS;
    }
}