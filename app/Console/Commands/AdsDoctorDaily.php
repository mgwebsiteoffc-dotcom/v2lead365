<?php

namespace App\Console\Commands;

use App\Jobs\SyncAudiencesJob;
use App\Models\User;
use App\Services\AdsDoctorService;
use App\Services\SyncHealthService;
use Illuminate\Console\Command;

/** Daily Ads Doctor run: sync-health checks, audience sync and (Mondays) the weekly report. */
class AdsDoctorDaily extends Command
{
    protected $signature = 'ads:doctor {--report : Also generate the weekly report} {--health : Only run the health checks}';

    protected $description = 'Run sync-health checks, audience sync and the weekly Ads Doctor report for every workspace';

    public function handle(SyncHealthService $health, AdsDoctorService $doctor): int
    {
        $owners = User::whereIn('role', ['admin', 'manager'])->where('is_active', true)->whereNotNull('organization_id')->get()->unique('organization_id');
        $report = $this->option('report') || now()->isMonday();

        foreach ($owners as $owner) {
            try {
                $result = $health->check($owner);
                $this->line("{$owner->name}: health {$result['status']}");

                if (! $this->option('health')) {
                    SyncAudiencesJob::dispatch($owner->id)->onQueue('default');

                    if ($report) {
                        $doctor->generate($owner);
                        $this->line("{$owner->name}: weekly report ready");
                    }
                }
            } catch (\Throwable $e) {
                $this->error("{$owner->name}: " . $e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
