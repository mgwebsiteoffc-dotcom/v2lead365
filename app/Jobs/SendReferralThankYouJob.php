<?php

namespace App\Jobs;

use App\Models\Lead;
use App\Services\ReferralService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Won deal → thank-you + personal referral link on WhatsApp. */
class SendReferralThankYouJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $leadId) {}

    public function handle(ReferralService $referrals): void
    {
        $lead = Lead::find($this->leadId);

        if ($lead) {
            $referrals->sendThankYou($lead);
        }
    }
}
