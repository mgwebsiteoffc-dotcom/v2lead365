<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\MetaAudienceService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Pushes the anti-waste exclusion + retargeting audiences to Meta for one owner. */
class SyncAudiencesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $userId) {}

    public function handle(MetaAudienceService $audiences): void
    {
        $owner = User::find($this->userId);

        if ($owner) {
            $audiences->syncAll($owner);
        }
    }
}
