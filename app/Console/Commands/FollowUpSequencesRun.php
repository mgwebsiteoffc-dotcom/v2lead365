<?php

namespace App\Console\Commands;

use App\Services\FollowUpSequenceService;
use Illuminate\Console\Command;

/** Every 15 minutes: send the due steps of every active Smart Follow-up sequence. */
class FollowUpSequencesRun extends Command
{
    protected $signature = 'followups:run';

    protected $description = 'Send due Smart Follow-up sequence steps (inside working hours, with jitter)';

    public function handle(FollowUpSequenceService $sequences): int
    {
        $sent = $sequences->run();

        $this->line("Sequence steps sent: {$sent}");

        return self::SUCCESS;
    }
}
