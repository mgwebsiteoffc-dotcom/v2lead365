<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Booking;
use App\Models\BookingSetting;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\RepAvailability;
use App\Models\User;
use App\Models\WhatsappAccount;
use App\Models\WhatsappFlow;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Bookings, EMI & Payments (prototype V3): one-tap booking inside WhatsApp,
 * reminders, no-show recovery, token / fee payment links (Razorpay) with
 * automatic reminders until paid.
 */
class BookingService
{
    public function __construct(
        protected MessageService $messages,
        protected RazorpayService $razorpay,
        protected IntentSignalService $signals,
        protected IndustryService $industries,
    ) {}

    /** Industry wording for the booking's organisation ("Site visit" / "Token" …). */
    public function vocabulary(Booking $booking): array
    {
        return $this->industries->vocabulary($booking->organization);
    }

    public function settings(Organization $organization): BookingSetting
    {
        return BookingSetting::firstOrCreate(
            ['organization_id' => $organization->id],
            BookingSetting::DEFAULTS + ['reminders' => ['-24h', '-2h'], 'weekly_off' => ['Sunday']]
        );
    }

    public function updateSettings(Organization $organization, array $data): BookingSetting
    {
        $settings = $this->settings($organization);

        $settings->fill([
            'slot_minutes' => (int) ($data['slot_minutes'] ?? $settings->slot_minutes),
            'daily_start' => $this->normalizeTime($data['daily_start'] ?? $settings->daily_start),
            'daily_end' => $this->normalizeTime($data['daily_end'] ?? $settings->daily_end),
            'days_ahead' => (int) ($data['days_ahead'] ?? $settings->days_ahead),
            'weekly_off' => array_values($data['weekly_off'] ?? $settings->weekly_off ?? []),
            'buffer_minutes' => (int) ($data['buffer_minutes'] ?? $settings->buffer_minutes),
            'reminders' => array_values($data['reminders'] ?? $settings->reminders ?? ['-24h', '-2h']),
            'confirmation_message' => $data['confirmation_message'] ?? $settings->confirmation_message,
            'reminder_message' => $data['reminder_message'] ?? $settings->reminder_message,
            'reminder_template' => $data['reminder_template'] ?? $settings->reminder_template,
            'allow_reschedule' => (bool) ($data['allow_reschedule'] ?? false),
            'token_amount' => (float) ($data['token_amount'] ?? $settings->token_amount),
            'currency' => $data['currency'] ?? $settings->currency,
            'paid_stage_id' => $data['paid_stage_id'] ?? null,
        ])->save();

        return $settings->refresh();
    }

    protected function normalizeTime(string $time): string
    {
        try {
            return Carbon::createFromFormat('H:i', $time)->format('H:i');
        } catch (\Throwable) {
            return '10:00';
        }
    }

    /**
     * Slots for one day. Each slot: ['time' => '10:00', 'label' => '10:00 AM', 'available' => bool, 'reason' => ?string]
     */
    public function slots(Organization $organization, Carbon $date, ?User $rep = null): array
    {
        $settings = $this->settings($organization);
        $date = $date->copy()->startOfDay();
        $today = now()->startOfDay();

        if ($date->lt($today) || $date->gt($today->copy()->addDays(max(1, $settings->days_ahead)))) {
            return [];
        }

        if (in_array($date->format('l'), $settings->weekly_off ?? [], true)) {
            return [];
        }

        $repStatus = $rep
            ? RepAvailability::where('user_id', $rep->id)->first()
            : null;
        $repAway = $repStatus && $repStatus->status !== 'available' && (! $repStatus->until || $repStatus->until->isFuture());

        $step = max(15, (int) $settings->slot_minutes) + (int) $settings->buffer_minutes;
        $cursor = Carbon::createFromFormat('Y-m-d H:i', $date->format('Y-m-d') . ' ' . $settings->daily_start);
        $end = Carbon::createFromFormat('Y-m-d H:i', $date->format('Y-m-d') . ' ' . $settings->daily_end);

        $taken = Booking::query()
            ->where('organization_id', $organization->id)
            ->whereIn('status', ['scheduled', 'confirmed'])
            ->when($rep, fn ($q) => $q->where('user_id', $rep->id))
            ->whereBetween('slot_at', [$cursor->copy()->subHours(3), $end->copy()->addHours(3)])
            ->get();

        $slots = [];

        while ($cursor->copy()->addMinutes($settings->slot_minutes)->lte($end)) {
            $slotEnd = $cursor->copy()->addMinutes((int) $settings->slot_minutes);
            $reason = null;

            if ($repAway) {
                $reason = $repStatus->status === 'off' ? 'Rep is off duty' : 'Rep is busy';
            } elseif ($cursor->lt(now()->addHour())) {
                $reason = 'Too soon';
            } elseif ($taken->contains(fn (Booking $b) => $cursor->lt($b->slot_at->copy()->addMinutes($b->duration_minutes + $settings->buffer_minutes)) && $slotEnd->gt($b->slot_at))) {
                $reason = 'Booked';
            }

            $slots[] = [
                'time' => $cursor->format('H:i'),
                'label' => $cursor->format('g:i A'),
                'available' => $reason === null,
                'reason' => $reason,
            ];

            $cursor->addMinutes($step);
        }

        return $slots;
    }

    public function book(Organization $organization, array $data): Booking
    {
        $settings = $this->settings($organization);

        $lead = ! empty($data['lead_id']) ? Lead::find($data['lead_id']) : null;
        $slotAt = Carbon::parse($data['slot_at']);

        $booking = Booking::create([
            'organization_id' => $organization->id,
            'lead_id' => $lead?->id,
            'contact_id' => $data['contact_id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'whatsapp_account_id' => $data['whatsapp_account_id'] ?? null,
            'name' => $data['name'] ?: ($lead?->name ?? 'Customer'),
            'phone' => $this->localPhone($data['phone'] ?: ($lead?->phone ?? '')),
            'source' => $data['source'] ?? 'manual',
            'slot_at' => $slotAt,
            'duration_minutes' => (int) ($data['duration_minutes'] ?? $settings->slot_minutes),
            'status' => 'scheduled',
            'notes' => $data['notes'] ?? null,
            'meta' => $data['meta'] ?? null,
            'reminders_sent' => [],
        ]);

        if ($settings->token_amount > 0 && ($data['request_payment'] ?? true)) {
            $this->createPaymentLink($booking);
        } else {
            $this->sendConfirmation($booking);
        }

        $this->logLeadActivity($booking, 'Booking created: ' . $booking->slot_at->format('D, d M Y g:i A') . ' (' . $booking->source . ')');

        if ($lead && Schema::hasTable('lead_signals')) {
            $this->signals->record($lead, 'visit_booked', ucfirst($this->vocabulary($booking)['booking']) . ' booked ' . $booking->slot_at->format('D, d M g:i A'), ['booking_id' => $booking->id]);
        }

        return $booking->refresh();
    }

    public function reschedule(Booking $booking, string $slotAt, ?string $note = null): Booking
    {
        $new = $this->book($booking->organization, [
            'lead_id' => $booking->lead_id,
            'contact_id' => $booking->contact_id,
            'user_id' => $booking->user_id,
            'whatsapp_account_id' => $booking->whatsapp_account_id,
            'name' => $booking->name,
            'phone' => $booking->phone,
            'source' => $booking->source,
            'slot_at' => $slotAt,
            'duration_minutes' => $booking->duration_minutes,
            'notes' => $note ?: $booking->notes,
            'request_payment' => false,
        ]);

        $booking->update(['status' => 'cancelled', 'cancelled_reason' => 'Rescheduled', 'rescheduled_to_booking_id' => $new->id]);
        $new->update(['payment_link_id' => $booking->payment_link_id, 'payment_status' => $booking->payment_status, 'payment_amount' => $booking->payment_amount, 'paid_at' => $booking->paid_at]);

        return $new;
    }

    public function cancel(Booking $booking, ?string $reason = null): Booking
    {
        $booking->update(['status' => 'cancelled', 'cancelled_reason' => $reason]);
        $this->logLeadActivity($booking, 'Booking cancelled' . ($reason ? ' — ' . $reason : ''));

        return $booking;
    }

    public function markStatus(Booking $booking, string $status): Booking
    {
        $booking->update(['status' => $status]);
        $this->logLeadActivity($booking, 'Booking marked ' . str_replace('_', ' ', $status));

        return $booking;
    }

    /** WhatsApp text confirmation right after booking (or the token-payment link when configured). */
    public function sendConfirmation(Booking $booking, ?string $overrideText = null): bool
    {
        $settings = $this->settings($booking->organization);
        $text = $overrideText ?? ($settings->confirmation_message ?: 'Hi {name}, your {booking} is booked for {date} at {time}. Reply here to reschedule or cancel.');
        $text = $this->interpolate($text, $booking);

        return $this->notify($booking, $text);
    }

    /** −24h / −2h reminders. Returns how many were sent. */
    public function runReminders(): int
    {
        if (! Schema::hasTable('bookings')) {
            return 0;
        }

        $sent = 0;
        $bookings = Booking::query()->whereIn('status', ['scheduled', 'confirmed'])
            ->whereBetween('slot_at', [now()->subMinute(), now()->addHours(25)])
            ->get();

        foreach ($bookings as $booking) {
            $done = $booking->reminders_sent ?? [];
            $settings = $this->settings($booking->organization);

            foreach ($settings->reminders ?? ['-24h', '-2h'] as $offset) {
                if (isset($done[$offset])) {
                    continue;
                }

                $minutes = BookingSetting::offsetToMinutes((string) $offset);
                $sendAt = $booking->slot_at->copy()->subMinutes($minutes);

                if ($sendAt->isFuture() || $sendAt->lt(now()->subHours(2))) {
                    continue;
                }

                $text = $this->interpolate($settings->reminder_message ?: 'Reminder: {name}, your {booking} is on {date} at {time}. Reply R to reschedule or C to cancel.', $booking);
                $this->notify($booking, $text, $settings->reminder_template);

                $done[$offset] = now()->toDateTimeString();
                $booking->update(['reminders_sent' => $done]);
                $this->logLeadActivity($booking, 'Reminder ' . $offset . ' sent');
                $sent++;
            }
        }

        return $sent;
    }

    /** Visits that started 2+ hours ago without an outcome → no-show + recovery message. */
    public function runNoShowRecovery(): int
    {
        if (! Schema::hasTable('bookings')) {
            return 0;
        }

        $count = 0;
        $bookings = Booking::query()->whereIn('status', ['scheduled', 'confirmed'])
            ->where('slot_at', '<', now()->subHours(2)->subMinutes(0))
            ->where('slot_at', '>', now()->subDays(2))
            ->get();

        foreach ($bookings as $booking) {
            $booking->update(['status' => 'no_show']);
            $this->logLeadActivity($booking, 'No-show marked');

            // Smart Follow-ups "Visit No-Show Recovery" sequence takes over when installed;
            // otherwise send the plain recovery message.
            $enrolled = Schema::hasTable('followup_sequences')
                ? app(FollowUpSequenceService::class)->onBookingNoShow($booking)
                : 0;

            if ($enrolled === 0) {
                $this->notify($booking, 'Hi {name}, we missed you at {time} today. Would you like to pick another slot? Reply with a day and time and we will confirm right away.');
            }

            $count++;
        }

        return $count;
    }

    /** Unpaid links: reminder on day 1, again on day 3, then mark expired. */
    public function runPaymentReminders(): int
    {
        if (! Schema::hasTable('bookings')) {
            return 0;
        }

        $count = 0;
        $bookings = Booking::query()->where('payment_status', 'pending')
            ->whereNotNull('payment_link_id')
            ->where('next_payment_reminder_at', '<=', now())
            ->whereIn('status', ['scheduled', 'confirmed'])
            ->get();

        foreach ($bookings as $booking) {
            $sent = (int) $booking->payment_reminders_sent;

            if ($sent >= 2) {
                $booking->update(['payment_status' => 'expired', 'next_payment_reminder_at' => null]);
                continue;
            }

            $link = $booking->meta['payment_url'] ?? null;
            $this->notify($booking, 'Hi {name}, your {payment} of {amount} is still pending. Pay here to confirm your {booking} on {date} at {time}: ' . $link);
            $this->logLeadActivity($booking, 'Payment reminder ' . ($sent + 1) . ' sent');

            $booking->update([
                'payment_reminders_sent' => $sent + 1,
                'next_payment_reminder_at' => $sent === 0 ? now()->addDays(2) : now()->addDay(),
            ]);
            $count++;
        }

        return $count;
    }

    /** Razorpay payment link for the booking token + WhatsApp to the customer. */
    public function createPaymentLink(Booking $booking): Booking
    {
        $settings = $this->settings($booking->organization);

        try {
            $amount = (float) ($booking->payment_amount ?: $settings->token_amount);
            $link = $this->razorpay->createPaymentLink([
                'amount' => (int) round($amount * 100),
                'currency' => $settings->currency ?: 'INR',
                'reference_id' => 'booking_' . $booking->id . '_' . Str::lower(Str::random(4)),
                'description' => $this->vocabulary($booking)['payment_long'] . ' for ' . $booking->slot_at->format('d M Y g:i A'),
                'customer' => ['name' => $booking->name, 'contact' => '+91' . $booking->phone],
                'notes' => ['booking_id' => $booking->id, 'organization_id' => $booking->organization_id],
                'callback_url' => route('bookings.payment-thanks'),
            ]);

            $meta = $booking->meta ?? [];
            $meta['payment_url'] = $link['short_url'] ?? null;

            $booking->update([
                'payment_link_id' => $link['id'] ?? null,
                'payment_status' => 'pending',
                'payment_amount' => $amount,
                'next_payment_reminder_at' => now()->addDay(),
                'meta' => $meta,
            ]);

            $text = $this->interpolate('Hi {name}, confirm your {booking} on {date} at {time} by paying the {payment} of {amount}: ' . ($link['short_url'] ?? ''), $booking);
            $this->notify($booking, $text);
            $this->logLeadActivity($booking, 'Payment link sent (₹' . number_format($amount, 2) . ')');
        } catch (\Throwable $e) {
            Log::warning('Booking payment link failed', ['booking_id' => $booking->id, 'error' => $e->getMessage()]);
            $this->sendConfirmation($booking);
        }

        return $booking->refresh();
    }

    /** Razorpay webhook events for payment links. */
    public function handlePaymentWebhook(string $event, array $payload): void
    {
        $entity = $payload['payment_link']['entity'] ?? [];
        $booking = Booking::where('payment_link_id', $entity['id'] ?? '')->first();

        if (! $booking) {
            return;
        }

        if ($event === 'payment_link.paid') {
            $amount = isset($entity['amount_paid']) ? $entity['amount_paid'] / 100 : $booking->payment_amount;
            $booking->update(['payment_status' => 'paid', 'paid_at' => now(), 'payment_amount' => $amount, 'status' => 'confirmed', 'next_payment_reminder_at' => null]);
            $settings = $this->settings($booking->organization);
            $this->logLeadActivity($booking, $this->vocabulary($booking)['payment'] . ' paid (' . ($settings->currency === 'INR' ? '₹' : $settings->currency . ' ') . number_format((float) $amount, 2) . ') via payment link');

            $lead = $booking->lead;

            if ($lead && $settings->paid_stage_id && Schema::hasTable('pipeline_stages')) {
                app(LeadService::class)->moveLeadToStage($lead, (int) $settings->paid_stage_id);
            }

            if ($lead) {
                try {
                    app(MetaConversionsApiService::class)->sendPurchaseEvent($lead, round((float) $amount, 2), $settings->currency ?: 'INR');
                } catch (\Throwable $e) {
                    Log::info('CAPI Purchase for booking skipped: ' . $e->getMessage());
                }
            }

            $this->notify($booking, 'Thank you {name}, we have received your {payment} of {amount}. Your {booking} on {date} at {time} is confirmed.');
        } elseif (in_array($event, ['payment_link.failed', 'payment_link.cancelled', 'payment_link.expired'], true)) {
            $booking->update(['payment_status' => $event === 'payment_link.failed' ? 'failed' : 'expired', 'next_payment_reminder_at' => null]);
            $this->logLeadActivity($booking, 'Payment link ' . str_replace('payment_link.', '', $event));
        }
    }

    /** Visit-booking WhatsApp Flow response → booking. Returns null when no date/slot was submitted. */
    public function fromFlowResponse(WhatsappFlow $flow, array $response, ?Contact $contact, ?Lead $lead, ?WhatsappAccount $account = null): ?Booking
    {
        $owner = $account?->user_id ? User::find($account->user_id) : null;
        $organization = $lead?->organization ?? ($owner?->organization_id ? Organization::find($owner->organization_id) : null);

        if (! $organization) {
            return null;
        }

        $date = $response['visit_date'] ?? $response['preferred_date'] ?? $response['trial_date'] ?? null;
        $slot = $response['visit_slot'] ?? $response['preferred_time'] ?? $response['slot'] ?? null;

        if (! $date) {
            return null;
        }

        try {
            $slotAt = Carbon::parse($date . ($slot ? ' ' . $this->extractTime((string) $slot) : ' ' . $this->settings($organization)->daily_start));
        } catch (\Throwable) {
            return null;
        }

        $details = collect($response)->except(['flow_token', 'visit_date', 'visit_slot', 'preferred_date', 'preferred_time', 'slot', 'trial_date', 'name'])
            ->map(fn ($v, $k) => ucfirst(str_replace('_', ' ', (string) $k)) . ': ' . (is_array($v) ? implode(', ', $v) : (string) $v))
            ->implode(' · ');

        $booking = $this->book($organization, [
            'lead_id' => $lead?->id,
            'contact_id' => $contact?->id,
            'whatsapp_account_id' => $account?->id,
            'name' => $response['name'] ?? ($contact?->name ?: ($lead?->name ?? 'WhatsApp customer')),
            'phone' => $contact?->full_phone ?? ($lead?->phone ?? ''),
            'source' => 'whatsapp_flow',
            'slot_at' => $slotAt->toDateTimeString(),
            'notes' => trim('Flow: ' . $flow->name . ($details !== '' ? ' — ' . $details : '')),
            'meta' => ['flow_id' => $flow->id, 'response' => $response],
        ]);

        return $booking;
    }

    protected function extractTime(string $slot): string
    {
        // Slot values may be option ids ("10_00_AM") or titles ("10:00 AM").
        $slot = str_replace(['_', '-'], ' ', $slot);
        $slot = preg_replace('/(\d{1,2})\s+(\d{2})/', '$1:$2', $slot);
        $slot = preg_replace('/\s+/', ' ', $slot);

        return preg_match('/\d{1,2}:\d{2}/', $slot, $m) ? $m[0] . ' ' . (str_contains(strtoupper($slot), 'PM') ? 'PM' : 'AM') : $slot;
    }

    protected function interpolate(string $text, Booking $booking): string
    {
        $settings = $this->settings($booking->organization);

        $vocabulary = $this->vocabulary($booking);

        return strtr($text, [
            '{name}' => $booking->name,
            '{date}' => $booking->slot_at->format('D, d M Y'),
            '{time}' => $booking->slot_at->format('g:i A'),
            '{amount}' => ($settings->currency === 'INR' ? '₹' : $settings->currency . ' ') . number_format((float) ($booking->payment_amount ?: $settings->token_amount), 2),
            '{booking}' => $vocabulary['booking_lower'],
            '{payment}' => $vocabulary['payment_lower'],
            '{Booking}' => $vocabulary['booking'],
            '{Payment}' => $vocabulary['payment'],
        ]);
    }

    /** WhatsApp the customer (template when named, else free-form text inside the 24h window). */
    protected function notify(Booking $booking, string $text, ?string $templateName = null): bool
    {
        $message = app(LeadWhatsAppNotifier::class)->send(
            $booking->organization,
            $booking->phone,
            $booking->name,
            $text,
            $templateName,
            [$booking->name, $booking->slot_at->format('d M Y'), $booking->slot_at->format('g:i A')],
            'bookings',
            $booking->whatsappAccount
        );

        if (! $message) {
            $this->logLeadActivity($booking, 'WhatsApp could not be sent (check connected number, wallet balance or the 24-hour window)');
        }

        return (bool) $message;
    }

    protected function logLeadActivity(Booking $booking, string $content): void
    {
        if (! $booking->lead_id) {
            return;
        }

        try {
            Activity::create([
                'organization_id' => $booking->organization_id,
                'lead_id' => $booking->lead_id,
                'user_id' => $booking->user_id,
                'type' => 'auto_notification',
                'content' => $content,
                'meta' => ['booking_id' => $booking->id],
            ]);
        } catch (\Throwable) {
            // Timeline must never block a booking.
        }
    }

    protected function localPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        return strlen($digits) > 10 ? substr($digits, -10) : $digits;
    }
}
