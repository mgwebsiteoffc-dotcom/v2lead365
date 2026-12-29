<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Lead365 Scheduled Tasks
Schedule::command('leadflow:send-reminders')->everyFifteenMinutes();
Schedule::command('leadflow:mark-overdue')->dailyAt('09:00');
Schedule::command('leadflow:cleanup')->weekly();
Schedule::command('ads:doctor --health')->hourly();
Schedule::command('ads:doctor')->dailyAt('06:00');
// Booking reminders (−24h / −2h), no-show recovery and unpaid-token reminders.
Schedule::command('bookings:run')->everyFifteenMinutes()->withoutOverlapping();
// Smart Follow-up sequences (working hours + jitter applied per step).
Schedule::command('followups:run')->everyFifteenMinutes()->withoutOverlapping();

Schedule::command('leadflow:run-automations')->everyThirtyMinutes();

// Meeting reminder automations (before/on/after the meeting day). 15-minute
// cadence matches the isWithinTimeWindow() check in AutomationService, so
// the chosen time is caught within 15 minutes.
Schedule::command('leadflow:send-meeting-reminders')->everyFifteenMinutes();

Schedule::command('leadflow:process-signup-automations')->everyTenMinutes();

Schedule::job(new \App\Jobs\RetryFailedConversionEvents())->hourly();

Schedule::command('leadflow:sync-meta-leads --hours=2')->everyThirtyMinutes();

Schedule::command('leadflow:sync-google-leads --hours=24')->everyFifteenMinutes()->withoutOverlapping();

Schedule::command('leadflow:release-stale-wallet-holds')->hourly();

