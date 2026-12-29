<?php

namespace App\Observers;

use App\Models\Lead;
use App\Services\JunkShieldService;
use Illuminate\Support\Facades\Schema;

/** Screens every new lead through the Junk Shield before reps see it. */
class LeadObserver
{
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
    }
}
