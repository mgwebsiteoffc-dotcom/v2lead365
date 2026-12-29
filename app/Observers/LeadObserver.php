<?php

namespace App\Observers;

use App\Models\Lead;
use App\Models\PipelineStage;
use App\Services\JunkShieldService;
use App\Services\ReferralService;
use Illuminate\Support\Facades\Schema;

/** Screens every new lead through the Junk Shield before reps see it. */
class LeadObserver
{
    /** Deal just won → thank the customer with their personal referral link. */
    public function updated(Lead $lead): void
    {
        if (! $lead->wasChanged('pipeline_stage_id') || ! Schema::hasTable('referrals')) {
            return;
        }

        $won = $lead->stage?->is_won || PipelineStage::find($lead->pipeline_stage_id)?->is_won;
        $wasWon = PipelineStage::find($lead->getOriginal('pipeline_stage_id'))?->is_won;

        if ($won && ! $wasWon) {
            try {
                app(ReferralService::class)->onLeadWon($lead);
            } catch (\Throwable $e) {
                \Log::warning('Referral thank-you skipped for lead ' . $lead->id . ': ' . $e->getMessage());
            }
        }

        // Won or lost → stop chasing the lead.
        if (($won && ! $wasWon) || ($lead->stage?->is_lost && Schema::hasTable('followup_sequences'))) {
            try {
                app(\App\Services\FollowUpSequenceService::class)->stopForLead($lead, $won ? 'deal won' : 'deal lost');
            } catch (\Throwable) {
            }
        }
    }

    public function created(Lead $lead): void
    {
        if (! Schema::hasColumn('leads', 'is_junk')) {
            return;
        }

        // Already screened by an importer that applied a decision itself.
        if ($lead->junk_reason !== null) {
            return;
        }

        try {
            app(JunkShieldService::class)->apply($lead);
        } catch (\Throwable $e) {
            \Log::warning('Junk Shield skipped for lead ' . $lead->id . ': ' . $e->getMessage());
        }

        // Smart Follow-ups: enrol in every active "New Lead — No Reply" sequence.
        if (Schema::hasTable('followup_sequences')) {
            try {
                app(\App\Services\FollowUpSequenceService::class)->onLeadCreated($lead->fresh());
            } catch (\Throwable $e) {
                \Log::warning('Follow-up enrolment skipped for lead ' . $lead->id . ': ' . $e->getMessage());
            }
        }
    }
}
