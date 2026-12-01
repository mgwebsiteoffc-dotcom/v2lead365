<?php

namespace App\Jobs;

use App\Models\Organization;
use App\Services\MetaConversionsApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RetryFailedConversionEvents implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(MetaConversionsApiService $capiService): void
    {
        // Get all orgs with CAPI enabled
        $orgIds = \App\Models\MetaPixelSetting::where('capi_enabled', true)
            ->pluck('organization_id');

        foreach ($orgIds as $orgId) {
            $retried = $capiService->retryFailed($orgId);
            \Illuminate\Support\Facades\Log::info("CAPI retry: {$retried} events retried for org {$orgId}");
        }
    }
}