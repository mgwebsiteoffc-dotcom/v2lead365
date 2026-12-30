<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\PipelineStage;
use App\Models\Referral;
use App\Models\User;
use App\Services\BookingService;
use App\Services\IndustryService;
use App\Services\ReferralService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Bookings & Payments + Referral engine (prototype V3) — wording follows the organisation's industry. */
class BookingController extends Controller
{
    public function __construct(
        protected BookingService $bookings,
        protected ReferralService $referrals,
        protected IndustryService $industries,
    ) {}

    public function index(Request $request)
    {
        $organization = $this->organization();
        $settings = $this->bookings->settings($organization);

        $date = Carbon::parse($request->get('date', now()->toDateString()));
        $repId = $request->get('rep_id') ? (int) $request->get('rep_id') : null;
        $rep = $repId ? User::where('organization_id', $organization->id)->find($repId) : null;

        $upcoming = Booking::where('organization_id', $organization->id)
            ->when($request->filled('lead'), fn ($q) => $q->where('lead_id', (int) $request->input('lead')))
            ->whereIn('status', ['scheduled', 'confirmed'])
            ->where('slot_at', '>=', now()->startOfDay())
            ->with(['lead:id,name,phone', 'user:id,name'])
            ->orderBy('slot_at')
            ->paginate(10, ['*'], 'upcoming');

        $recent = Booking::where('organization_id', $organization->id)
            ->when($request->filled('lead'), fn ($q) => $q->where('lead_id', (int) $request->input('lead')))
            ->where(function ($q) {
                $q->whereIn('status', ['completed', 'cancelled', 'no_show'])->orWhere('slot_at', '<', now()->startOfDay());
            })
            ->with(['lead:id,name', 'user:id,name'])
            ->latest('slot_at')
            ->limit(8)
            ->get();

        $stats = [
            'upcoming' => Booking::where('organization_id', $organization->id)->whereIn('status', ['scheduled', 'confirmed'])->where('slot_at', '>=', now())->count(),
            'week' => Booking::where('organization_id', $organization->id)->whereBetween('slot_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'no_shows' => Booking::where('organization_id', $organization->id)->where('status', 'no_show')->whereMonth('created_at', now()->month)->count(),
            'pending_amount' => (float) Booking::where('organization_id', $organization->id)->where('payment_status', 'pending')->sum('payment_amount'),
            'paid_amount' => (float) Booking::where('organization_id', $organization->id)->where('payment_status', 'paid')->sum('payment_amount'),
        ];

        $reps = User::where('organization_id', $organization->id)->whereIn('role', ['admin', 'manager', 'agent'])->where('is_active', true)->orderBy('name')->get(['id', 'name', 'role']);
        $leads = Lead::where('organization_id', $organization->id)->where('is_junk', false)->latest()->limit(60)->get(['id', 'name', 'phone']);
        $stages = PipelineStage::where('organization_id', $organization->id)->orderBy('position')->get(['id', 'name', 'is_won']);
        $referralLinks = Referral::where('organization_id', $organization->id)->with('lead:id,name')->latest()->limit(12)->get();
        $wonLeads = Lead::where('organization_id', $organization->id)->whereHas('stage', fn ($s) => $s->where('is_won', true))->whereDoesntHave('referrals')->latest()->limit(50)->get(['id', 'name']);

        $slots = $this->bookings->slots($organization, $date, $rep);
        $razorpayReady = (bool) config('leadflow.razorpay.key') && (bool) config('leadflow.razorpay.secret');
        $vocabulary = $this->industries->vocabulary($organization);
        $industryLabel = $this->industries->industryLabel($organization);

        return view('bookings.index', compact('organization', 'settings', 'date', 'rep', 'slots', 'upcoming', 'recent', 'stats', 'reps', 'leads', 'stages', 'referralLinks', 'wonLeads', 'razorpayReady', 'vocabulary', 'industryLabel'));
    }

    public function slots(Request $request)
    {
        $data = $request->validate(['date' => ['required', 'date'], 'rep_id' => 'nullable|integer']);

        $organization = $this->organization();
        $rep = $data['rep_id'] ? User::where('organization_id', $organization->id)->find($data['rep_id']) : null;
        $settings = $this->bookings->settings($organization);

        return response()->json([
            'slots' => $this->bookings->slots($organization, Carbon::parse($data['date']), $rep),
            'reminders' => $settings->reminders ?? [],
            'token_amount' => (float) $settings->token_amount,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'lead_id' => 'nullable|integer',
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'slot_at' => 'required|date',
            'user_id' => 'nullable|integer',
            'source' => 'nullable|string|in:manual,whatsapp_chat,website,referral',
            'notes' => 'nullable|string|max:1000',
            'request_payment' => 'nullable|boolean',
        ]);

        $organization = $this->organization();
        $data['user_id'] = $this->repId($organization, $data['user_id'] ?? null);
        $data['request_payment'] = $request->boolean('request_payment');

        $booking = $this->bookings->book($organization, $data);

        return redirect()->route('bookings.index')->with('success', 'Booking confirmed for ' . $booking->slot_at->format('D, d M Y g:i A') . ($booking->payment_status === 'pending' ? ' — token link sent on WhatsApp.' : '.'));
    }

    public function reschedule(Request $request, Booking $booking)
    {
        $this->guard($booking);
        $data = $request->validate(['slot_at' => 'required|date|after:now', 'note' => 'nullable|string|max:500']);

        $new = $this->bookings->reschedule($booking, $data['slot_at'], $data['note'] ?? null);

        return back()->with('success', 'Moved to ' . $new->slot_at->format('D, d M Y g:i A') . '. The customer has been informed on WhatsApp.');
    }

    public function cancel(Request $request, Booking $booking)
    {
        $this->guard($booking);
        $this->bookings->cancel($booking, $request->input('reason'));

        return back()->with('success', 'Booking cancelled.');
    }

    public function status(Request $request, Booking $booking)
    {
        $this->guard($booking);
        $data = $request->validate(['status' => 'required|in:confirmed,completed,no_show']);

        $this->bookings->markStatus($booking, $data['status']);

        return back()->with('success', 'Booking marked ' . str_replace('_', ' ', $data['status']) . '.');
    }

    public function payment(Booking $booking)
    {
        $this->guard($booking);
        $booking = $this->bookings->createPaymentLink($booking);

        return back()->with($booking->payment_status === 'pending' ? 'success' : 'error', $booking->payment_status === 'pending' ? 'Payment link sent on WhatsApp.' : 'Could not create the payment link. Check the Razorpay keys in Platform Settings.');
    }

    public function updateSettings(Request $request)
    {
        $organization = $this->organization();
        $data = $request->validate([
            'slot_minutes' => 'required|integer|min:15|max:240',
            'daily_start' => 'required|date_format:H:i',
            'daily_end' => 'required|date_format:H:i',
            'days_ahead' => 'required|integer|min:1|max:90',
            'weekly_off' => 'nullable|array',
            'weekly_off.*' => 'string|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
            'buffer_minutes' => 'nullable|integer|min:0|max:120',
            'reminders' => 'nullable|array',
            'reminders.*' => 'string|in:-24h,-2h,-1h,-30m',
            'confirmation_message' => 'nullable|string|max:1000',
            'reminder_message' => 'nullable|string|max:1000',
            'reminder_template' => 'nullable|string|max:191',
            'allow_reschedule' => 'nullable|boolean',
            'token_amount' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:8',
            'paid_stage_id' => 'nullable|integer',
            'label_booking' => 'nullable|string|max:40',
            'label_payment' => 'nullable|string|max:40',
        ]);

        $this->bookings->updateSettings($organization, $data + ['allow_reschedule' => $request->boolean('allow_reschedule')]);

        if ($request->has('label_booking') || $request->has('label_payment')) {
            $this->industries->saveVocabulary($organization, array_filter([
                'booking' => $data['label_booking'] ?? null,
                'payment' => $data['label_payment'] ?? null,
                'payment_long' => $data['label_payment'] ?? null,
            ], fn ($v) => $v !== null && trim((string) $v) !== ''));
        }

        return back()->with('success', 'Booking settings saved. Wording follows your business: ' . $this->industries->vocabulary($organization)['booking'] . ' · ' . $this->industries->vocabulary($organization)['payment'] . '.');
    }

    /** Create referral links: for one won lead, or for every won lead without one. */
    public function referrals(Request $request)
    {
        $organization = $this->organization();
        $request->validate(['lead_id' => 'nullable|integer', 'all' => 'nullable|boolean']);

        $leads = $request->boolean('all')
            ? Lead::where('organization_id', $organization->id)->whereHas('stage', fn ($s) => $s->where('is_won', true))->whereDoesntHave('referrals')->limit(100)->get()
            : Lead::where('organization_id', $organization->id)->where('is_junk', false)->whereKey($request->integer('lead_id'))->get();

        $count = 0;
        foreach ($leads as $lead) {
            $this->referrals->forLead($lead);
            $count++;
        }

        return back()->with('success', $count . ' referral link' . ($count === 1 ? '' : 's') . ' ready. Links are sent on WhatsApp automatically when a deal is won.');
    }

    /** Demo: book a slot ~2 hours out for the chosen lead and show the reminder plan. */
    public function simulate(Request $request)
    {
        $organization = $this->organization();
        $request->validate(['lead_id' => 'nullable|integer', 'date' => 'nullable|date', 'time' => 'nullable|date_format:H:i']);

        $lead = Lead::where('organization_id', $organization->id)->whereKey($request->integer('lead_id'))->first();
        $settings = $this->bookings->settings($organization);

        $slotAt = Carbon::parse(($request->input('date') ?: now()->addDay()->toDateString()) . ' ' . ($request->input('time') ?: '11:00'));

        $booking = $this->bookings->book($organization, [
            'lead_id' => $lead?->id,
            'name' => $lead?->name ?: ($request->user()->name . ' (demo)'),
            'phone' => $lead?->phone ?: $request->user()->phone,
            'source' => 'manual',
            'slot_at' => $slotAt->toDateTimeString(),
            'notes' => 'Simulated booking (prototype demo)',
            'request_payment' => false,
        ]);

        $plan = collect($settings->reminders ?? ['-24h', '-2h'])->map(fn ($offset) => $offset . ' → ' . $slotAt->copy()->subMinutes(\App\Models\BookingSetting::offsetToMinutes($offset))->format('D, d M g:i A'));

        return back()->with('success', 'Simulated: booked ' . $booking->slot_at->format('D, d M Y g:i A') . '. Reminders at ' . $plan->implode(', ') . ', then no-show recovery if the ' . $this->industries->vocabulary($organization)['booking_lower'] . ' is missed.');
    }

    /** Customer lands here after paying on the Razorpay hosted page. */
    public function paymentThanks()
    {
        return view('bookings.payment-thanks');
    }

    protected function organization(): Organization
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();

        return Organization::findOrFail($owner->organization_id);
    }

    protected function repId(Organization $organization, ?int $repId): ?int
    {
        if (! $repId) {
            return auth()->user()->id;
        }

        return User::where('organization_id', $organization->id)->whereKey($repId)->value('id') ?? auth()->user()->id;
    }

    protected function guard(Booking $booking): void
    {
        abort_if((int) $booking->organization_id !== (int) $this->organization()->id, 404);
    }
}
