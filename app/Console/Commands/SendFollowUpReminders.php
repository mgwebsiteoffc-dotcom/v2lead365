<?php

namespace App\Console\Commands;

use App\Models\FollowUp;
use App\Models\User;
use App\Notifications\FollowUpReminderNotification;
use Illuminate\Console\Command;

class SendFollowUpReminders extends Command
{
    protected $signature = 'leadflow:send-reminders';
    protected $description = 'Send follow-up reminders to users';

    public function handle(): int
    {
        $upcoming = FollowUp::where('status', 'pending')
            ->whereBetween('scheduled_at', [now(), now()->addMinutes(30)])
            ->with(['lead', 'user'])
            ->get();

        $count = 0;
        foreach ($upcoming as $followUp) {
            if ($followUp->user) {
                $followUp->user->notify(new FollowUpReminderNotification($followUp));
                $count++;
            }
        }

        $this->info("Sent {$count} follow-up reminders.");

        return self::SUCCESS;
    }
}