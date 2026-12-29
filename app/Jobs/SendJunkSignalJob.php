<?php

namespace App\Jobs;

use App\Models\Lead;
use App\Services\MetaStageEventService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Reports a blocked lead to Meta as a negative signal (LeadSpam) when CAPI is on. */
class SendJunkSignalJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $leadId) {}

    public function handle(MetaStageEventService $events): void
    {
        $lead = Lead::find($this->leadId);

        if ($lead) {
            $events->sendSignalEvent($lead, 'LeadSpam');
        }
    }
}
