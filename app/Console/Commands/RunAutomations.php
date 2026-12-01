<?php

namespace App\Console\Commands;

use App\Services\AutomationService;
use Illuminate\Console\Command;

class RunAutomations extends Command
{
    protected $signature = 'leadflow:run-automations';
    protected $description = 'Run time-based automations (no-contact checks etc.)';

    public function handle(AutomationService $automationService): int
    {
        $this->info('Running time-based automations...');

        $automationService->runNoContactCheck();

        $this->info('Done.');

        return self::SUCCESS;
    }
}