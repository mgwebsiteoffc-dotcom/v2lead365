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
        // Call Intelligence: analyse the recording when the workspace has auto-process on.
        if (Schema::hasTable('call_transcripts') && $callLog->status === 'completed' && $callLog->recording_url && $callLog->organization_id) {
            try {
                app(\App\Services\CallIntelligenceService::class)->onCallLogSaved($callLog);
            } catch (\Throwable $e) {
                \Log::warning('Call Intelligence skipped for call log ' . $callLog->id . ': ' . $e->getMessage());
            }
        }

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
