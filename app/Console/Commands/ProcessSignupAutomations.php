<?php

namespace App\Console\Commands;

use App\Services\SignupAutomationService;
use Illuminate\Console\Command;

class ProcessSignupAutomations extends Command
{
    protected $signature = 'leadflow:process-signup-automations';
    protected $description = 'Send due signup-journey WhatsApp automations (welcome, abandoned, trial ending/expired)';

    public function handle(SignupAutomationService $service): int
    {
        $this->info('Processing signup-journey automations...');

        $service->processDue();

        $this->info('Done.');

        return self::SUCCESS;
    }
}
