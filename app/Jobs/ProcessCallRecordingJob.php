<?php

namespace App\Jobs;

use App\Models\CallTranscript;
use App\Services\CallIntelligenceService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Recording → transcript → AI summary (Call Intelligence). */
class ProcessCallRecordingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public function __construct(public int $callTranscriptId) {}

    public function handle(CallIntelligenceService $intelligence): void
    {
        $transcript = CallTranscript::find($this->callTranscriptId);

        if ($transcript) {
            $intelligence->process($transcript);
        }
    }
}
