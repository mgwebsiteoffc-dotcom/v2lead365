<?php

namespace App\Console\Commands;

use App\Services\AutomationService;
use Illuminate\Console\Command;

class SendMeetingReminders extends Command
{
    protected $signature = 'leadflow:send-meeting-reminders';
    protected $description = 'Run the meeting-reminder automations (before/on/after the meeting day)';

    public function handle(AutomationService $automationService): int
    {
        $automationService->runMeetingReminderCheck();

        $this->info('Meeting reminder automations checked.');

        return self::SUCCESS;
    }
}
