<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

/** Every 15 minutes: booking reminders, no-show recovery and payment-link reminders. */
class BookingsRun extends Command
{
    protected $signature = 'bookings:run';

    protected $description = 'Send booking reminders, recover no-shows and chase unpaid booking tokens';

    public function handle(BookingService $bookings): int
    {
        $reminders = $bookings->runReminders();
        $recovered = $bookings->runNoShowRecovery();
        $payments = $bookings->runPaymentReminders();

        $this->line("Reminders: {$reminders}, no-shows recovered: {$recovered}, payment reminders: {$payments}");

        return self::SUCCESS;
    }
}
