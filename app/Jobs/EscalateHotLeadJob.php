<?php

namespace App\Jobs;

use App\Models\EscalationEvent;
use App\Services\SpeedToLeadService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Moves a waiting hot lead up the escalation ladder (2 = manager, 3 = owner). */
class EscalateHotLeadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public EscalationEvent $event, public int $level) {}

    public function handle(SpeedToLeadService $service): void
    {
        $service->escalate($this->event->fresh(), $this->level);
    }
}
