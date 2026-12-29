<?php

namespace App\Observers;

use App\Models\CallLog;
use App\Services\FollowUpSequenceService;
use Illuminate\Support\Facades\Schema;

/** Rep call ends as no-answer / busy → Missed Call (DNP) sequence. */
class CallLogObserver
{
    public function saved(CallLog $callLog): void
    {
        if (! Schema::hasTable('followup_sequences') || ! $callLog->lead_id) {
            return;
        }

        if (! in_array($callLog->status, ['no_answer', 'busy', 'failed', 'canceled'], true)) {
            return;
        }

        // Fire when the status becomes a DNP (not on unrelated later edits).
        if ($callLog->wasChanged('status')) {
            try {
                app(FollowUpSequenceService::class)->onCallNoAnswer($callLog);
            } catch (\Throwable $e) {
                \Log::warning('Missed-call sequence skipped for call log ' . $callLog->id . ': ' . $e->getMessage());
            }
        }
    }
}
