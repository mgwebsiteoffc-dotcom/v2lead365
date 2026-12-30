<x-app-layout>
    <x-slot:title>Bookings &amp; Payments</x-slot:title>

    @php
        $statusTone = \App\Models\Booking::STATUS_TONE;
        $paymentTone = ['none' => 'bg-gray-100 text-gray-600', 'pending' => 'bg-amber-50 text-amber-700', 'paid' => 'bg-emerald-50 text-emerald-700', 'failed' => 'bg-red-50 text-red-700', 'expired' => 'bg-gray-100 text-gray-500'];
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $leadOptions = $leads->map(fn ($l) => ['id' => $l->id, 'name' => $l->name, 'phone' => $l->phone])->values();
        $maxDate = now()->addDays(max(1, $settings->days_ahead))->toDateString();
    @endphp

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="page-title"><x-icon name="calendar-check" class="h-4 w-4 inline text-blue-600" /> Bookings &amp; Payments</h2>
            <p class="text-gray-500 text-sm">Let the customer book and pay — inside WhatsApp, without a phone call. Wording follows your industry (<b>{{ $industryLabel }}</b>): a booking is a “{{ $vocabulary['booking'] }}” and the upfront payment a “{{ $vocabulary['payment'] }}” — change both under Booking rules.</p>
        </div>
        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('bookings.simulate') }}" class="inline">@csrf<button class="btn-secondary btn-sm"><x-icon name="play" class="h-4 w-4 inline" /> Simulate booking</button></form>
            <a href="{{ route('whatsapp.flows.index') }}" class="btn-secondary btn-sm"><x-icon name="workflow" class="h-4 w-4 inline" /> {{ $vocabulary['booking'] }} Flow</a>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Upcoming</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $stats['upcoming'] }}</p><p class="text-[11px] text-gray-500">{{ $stats['week'] }} this week</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">No-shows this month</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $stats['no_shows'] }}</p><p class="text-[11px] text-gray-500">recovery message goes out automatically</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ \Illuminate\Support\Str::plural($vocabulary['payment']) }} pending</p><p class="text-2xl font-bold text-gray-800 mt-1">₹{{ number_format($stats['pending_amount'], 0) }}</p><p class="text-[11px] text-gray-500">reminder on day 1 and day 3</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ \Illuminate\Support\Str::plural($vocabulary['payment']) }} paid</p><p class="text-2xl font-bold text-emerald-700 mt-1">₹{{ number_format($stats['paid_amount'], 0) }}</p><p class="text-[11px] text-gray-500">paid → stage update + CAPI Purchase</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Referral links</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $referralLinks->count() }}</p><p class="text-[11px] text-gray-500">{{ $referralLinks->sum('clicks') }} clicks · {{ $referralLinks->sum('leads_count') }} leads</p></div>
    </div>

    @if (! $razorpayReady)
        <div class="card p-4 mb-6 flex items-start gap-3 border-amber-200 bg-amber-50">
            <x-icon name="info" class="h-5 w-5 text-amber-600 mt-0.5" />
            <p class="text-sm text-amber-800">Razorpay keys are not configured on this workspace, so {{ $vocabulary['payment_lower'] }} payment links cannot be created. Add the key id and secret in superadmin Platform Settings to switch on “Pay to confirm”.</p>
        </div>
    @endif

    <div class="grid lg:grid-cols-5 gap-6 mb-6">
        {{-- New booking --}}
        <div class="card overflow-hidden lg:col-span-2" x-data="bookingForm()" data-leads="{{ $leadOptions->toJson() }}" data-slots="{{ json_encode($slots) }}" data-date="{{ $date->toDateString() }}" data-token="{{ (float) $settings->token_amount }}">
            <div class="px-5 py-4 border-b border-gray-100">
                <h3 class="text-base font-semibold text-gray-800">One-tap booking</h3>
                <p class="text-gray-500 text-sm">Pick a day, see the free slots, confirm. The customer gets the confirmation on WhatsApp.</p>
            </div>
            <form method="POST" action="{{ route('bookings.store') }}" class="p-5 space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Date</label>
                        <input type="date" x-model="date" @change="loadSlots()" min="{{ now()->toDateString() }}" max="{{ $maxDate }}" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Rep</label>
                        <select x-model="repId" @change="loadSlots()" name="user_id" class="w-full rounded-md border-gray-300 text-sm px-3 py-2">
                            <option value="">Me</option>
                            @foreach ($reps as $repOption)
                                <option value="{{ $repOption->id }}">{{ $repOption->name }} · {{ ucfirst($repOption->role) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-xs font-medium text-gray-600">Slots</label>
                        <span class="text-[11px] text-gray-400" x-show="loading" x-cloak>Loading…</span>
                    </div>
                    <div class="flex flex-wrap gap-2" x-show="!loading">
                        <template x-for="slot in slots" :key="slot.time">
                            <button type="button" @click="if (slot.available) time = slot.time"
                                :class="slot.available ? (time === slot.time ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-gray-700 border-gray-300 hover:border-emerald-500') : 'bg-gray-50 text-gray-300 border-gray-100 line-through cursor-not-allowed'"
                                class="px-3 py-1.5 rounded-md border text-xs font-medium" x-text="slot.label" :title="slot.reason || ''"></button>
                        </template>
                        <p class="text-xs text-gray-400 w-full" x-show="slots.length === 0 && !loading">No slots for this day — pick another date or rep.</p>
                    </div>
                    <input type="hidden" name="slot_at" :value="date + ' ' + time" required>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Link a lead <span class="text-gray-400">(optional)</span></label>
                    <select name="lead_id" x-model="leadId" @change="prefill()" class="w-full rounded-md border-gray-300 text-sm px-3 py-2">
                        <option value="">No lead — walk-in</option>
                        @foreach ($leadOptions as $option)
                            <option value="{{ $option['id'] }}">{{ $option['name'] }} · {{ $option['phone'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Customer name</label><input type="text" name="name" x-model="name" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2"></div>
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Phone</label><input type="text" name="phone" x-model="phone" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2"></div>
                </div>

                <div class="text-xs text-gray-500">
                    Reminders: {{ implode(' and ', $settings->reminders ?? ['-24h', '-2h']) }} before the slot · no-show recovery 2 h after · reschedule / cancel by reply.
                </div>
                @if ($settings->token_amount > 0)
                    <label class="flex items-center gap-2 text-sm text-gray-700" x-show="askPayment">
                        <input type="checkbox" name="request_payment" value="1" x-model="requestPayment" class="rounded border-gray-300">
                        Ask for the {{ $vocabulary['payment_lower'] }} of ₹{{ number_format((float) $settings->token_amount, 0) }} (payment link on WhatsApp, auto-reminders until paid)
                    </label>
                @endif
                <button type="submit" class="btn-primary btn-sm w-full justify-center"><x-icon name="check" class="h-4 w-4 inline" /> Confirm booking</button>
            </form>
        </div>

        {{-- Upcoming --}}
        <div class="card overflow-hidden lg:col-span-3">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <div><h3 class="text-base font-semibold text-gray-800">Upcoming bookings</h3><p class="text-gray-500 text-sm">Confirmation, reminders and payment status in one place.</p></div>
                <span class="badge bg-blue-50 text-blue-700">{{ $upcoming->total() }} scheduled</span>
            </div>
            @if ($upcoming->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-gray-500">Nothing scheduled yet. Book a slot on the left, or send the {{ $vocabulary['booking'] }} flow from WhatsApp Flows.</p>
            @else
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">When</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rep</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ $vocabulary['payment'] }}</th>
                            <th class="px-5 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($upcoming as $booking)
                            <tr class="hover:bg-gray-50 align-top" x-data="{ reschedule: false }">
                                <td class="px-5 py-3"><p class="text-sm font-medium text-gray-900">{{ $booking->slot_at->format('D, d M') }}</p><p class="text-xs text-gray-500">{{ $booking->slot_at->format('g:i A') }} · {{ $booking->duration_minutes }} min</p></td>
                                <td class="px-5 py-3"><p class="text-sm text-gray-900">@if ($booking->lead_id)@include('partials.lead-link', ['lead' => $booking->lead, 'class' => 'text-sm'])@else{{ $booking->name }}@endif</p><p class="text-xs text-gray-500">{{ $booking->phone }} · {{ ['whatsapp_flow' => 'Flow', 'whatsapp_chat' => 'WhatsApp', 'manual' => 'Manual', 'website' => 'Website', 'referral' => 'Referral'][$booking->source] ?? $booking->source }}</p></td>
                                <td class="px-5 py-3 text-sm text-gray-600">{{ $booking->user?->name ?? '—' }}</td>
                                <td class="px-5 py-3"><span class="badge {{ $statusTone[$booking->status] ?? $statusTone['scheduled'] }}">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span></td>
                                <td class="px-5 py-3"><span class="badge {{ $paymentTone[$booking->payment_status] ?? $paymentTone['none'] }}">{{ $booking->payment_amount ? '₹' . number_format((float) $booking->payment_amount, 0) . ' · ' : '' }}{{ ucfirst($booking->payment_status) }}</span></td>
                                <td class="px-5 py-3 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if ($razorpayReady && $booking->payment_status !== 'paid')
                                            <form method="POST" action="{{ route('bookings.payment', $booking) }}">@csrf<button class="btn-secondary btn-sm" title="Send a Razorpay payment link on WhatsApp">{{ $vocabulary['payment'] }} link</button></form>
                                        @endif
                                        <form method="POST" action="{{ route('bookings.status', $booking) }}">@csrf<input type="hidden" name="status" value="completed"><button class="btn-secondary btn-sm">Done</button></form>
                                        <form method="POST" action="{{ route('bookings.status', $booking) }}">@csrf<input type="hidden" name="status" value="no_show"><button class="btn-secondary btn-sm">No-show</button></form>
                                        @if ($settings->allow_reschedule)
                                            <button type="button" @click="reschedule = !reschedule" class="btn-secondary btn-sm">Reschedule</button>
                                        @endif
                                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this booking?')">@csrf<button class="btn-secondary btn-sm text-red-600">Cancel</button></form>
                                    </div>
                                    <form method="POST" action="{{ route('bookings.reschedule', $booking) }}" class="mt-2 flex justify-end gap-2" x-show="reschedule" x-cloak>
                                        @csrf
                                        <input type="datetime-local" name="slot_at" required class="rounded-md border-gray-300 text-xs px-2 py-1.5">
                                        <button class="btn-primary btn-sm">Move</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="px-5 py-3">{{ $upcoming->links() }}</div>
            @endif
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        {{-- Settings --}}
        <div class="card overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100">
                <h3 class="text-base font-semibold text-gray-800">Booking rules</h3>
                <p class="text-gray-500 text-sm">Slots come from this roster (and each rep's availability from Speed-to-Lead).</p>
            </div>
            <form method="POST" action="{{ route('bookings.settings') }}" class="p-5 space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-3 gap-3">
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Slot length (min)</label><input type="number" name="slot_minutes" value="{{ $settings->slot_minutes }}" min="15" max="240" step="15" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2"></div>
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Day starts</label><input type="time" name="daily_start" value="{{ $settings->daily_start }}" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2"></div>
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Day ends</label><input type="time" name="daily_end" value="{{ $settings->daily_end }}" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2"></div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Book up to (days)</label><input type="number" name="days_ahead" value="{{ $settings->days_ahead }}" min="1" max="90" required class="w-full rounded-md border-gray-300 text-sm px-3 py-2"></div>
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Buffer (min)</label><input type="number" name="buffer_minutes" value="{{ $settings->buffer_minutes }}" min="0" max="120" class="w-full rounded-md border-gray-300 text-sm px-3 py-2"></div>
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Paid → move lead to</label>
                        <select name="paid_stage_id" class="w-full rounded-md border-gray-300 text-sm px-3 py-2">
                            <option value="">Keep current stage</option>
                            @foreach ($stages as $stage)
                                <option value="{{ $stage->id }}" {{ (string) $settings->paid_stage_id === (string) $stage->id ? 'selected' : '' }}>{{ $stage->name }}{{ $stage->is_won ? ' (Won)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Weekly off</label>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($days as $day)
                            <label class="flex items-center gap-1.5 text-sm text-gray-700"><input type="checkbox" name="weekly_off[]" value="{{ $day }}" {{ in_array($day, $settings->weekly_off ?? [], true) ? 'checked' : '' }} class="rounded border-gray-300"> {{ $day }}</label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Reminders</label>
                    <div class="flex flex-wrap gap-3">
                        @foreach (['-24h' => '24 hours before', '-2h' => '2 hours before', '-1h' => '1 hour before', '-30m' => '30 minutes before'] as $offset => $label)
                            <label class="flex items-center gap-1.5 text-sm text-gray-700"><input type="checkbox" name="reminders[]" value="{{ $offset }}" {{ in_array($offset, $settings->reminders ?? [], true) ? 'checked' : '' }} class="rounded border-gray-300"> {{ $label }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Confirmation message</label><textarea name="confirmation_message" rows="3" class="w-full rounded-md border-gray-300 text-sm px-3 py-2" placeholder="Hi {name}, your {booking} is booked for {date} at {time}.">{{ $settings->confirmation_message }}</textarea></div>
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Reminder message</label><textarea name="reminder_message" rows="3" class="w-full rounded-md border-gray-300 text-sm px-3 py-2" placeholder="Reminder: {name}, your {booking} is on {date} at {time}.">{{ $settings->reminder_message }}</textarea></div>
                </div>
                <p class="text-[11px] text-gray-400 -mt-2">Placeholders: {name} {date} {time} {amount} {booking} (“{{ $vocabulary['booking_lower'] }}”) {payment} (“{{ $vocabulary['payment_lower'] }}”).</p>
                <div class="grid grid-cols-2 gap-3 rounded-lg border border-blue-100 bg-blue-50/60 p-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1" for="label_booking">What do you call a booking?</label>
                        <input type="text" id="label_booking" name="label_booking" value="{{ old('label_booking', $vocabulary['booking']) }}" maxlength="40" placeholder="{{ config('leadflow.industry_vocabulary.other.booking') }}" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 bg-white">
                        <p class="mt-1 text-[11px] text-gray-500">Industry default for {{ $industryLabel }}: {{ config('leadflow.industry_vocabulary.' . $organization->industry . '.booking') ?? config('leadflow.industry_vocabulary.other.booking') }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1" for="label_payment">What do you call the upfront payment?</label>
                        <input type="text" id="label_payment" name="label_payment" value="{{ old('label_payment', $vocabulary['payment']) }}" maxlength="40" placeholder="{{ config('leadflow.industry_vocabulary.other.payment') }}" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 bg-white">
                        <p class="mt-1 text-[11px] text-gray-500">Industry default for {{ $industryLabel }}: {{ config('leadflow.industry_vocabulary.' . $organization->industry . '.payment') ?? config('leadflow.industry_vocabulary.other.payment') }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Reminder template name <span class="text-gray-400">(approved WhatsApp template, for reminders outside the 24h window)</span></label><input type="text" name="reminder_template" value="{{ $settings->reminder_template }}" class="w-full rounded-md border-gray-300 text-sm px-3 py-2" placeholder="booking_reminder"></div>
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">{{ $vocabulary['payment_long'] }} (₹) — 0 = no payment</label><input type="number" name="token_amount" value="{{ $settings->token_amount }}" min="0" step="1" class="w-full rounded-md border-gray-300 text-sm px-3 py-2"></div>
                </div>
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="allow_reschedule" value="1" {{ $settings->allow_reschedule ? 'checked' : '' }} class="rounded border-gray-300"> Allow reschedule</label>
                    <button class="btn-primary btn-sm">Save rules</button>
                </div>
            </form>
        </div>

        {{-- Referrals --}}
        <div class="card overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100">
                <h3 class="text-base font-semibold text-gray-800">Referral engine <span class="badge bg-emerald-50 text-emerald-700 ml-1">After Won</span></h3>
                <p class="text-gray-500 text-sm">The moment a deal is won, the customer gets a thank-you and a personal link. Every referral lead lands tagged <b>source = referral</b>, already warm.</p>
            </div>
            <div class="p-5 space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('bookings.referrals') }}" class="flex items-center gap-2">@csrf
                        <select name="lead_id" class="rounded-md border-gray-300 text-sm px-3 py-1.5" required>
                            <option value="">Create link for lead…</option>
                            @foreach ($leads->take(30) as $leadOption)
                                <option value="{{ $leadOption->id }}">{{ $leadOption->name }}</option>
                            @endforeach
                        </select>
                        <button class="btn-secondary btn-sm">Create link</button>
                    </form>
                    <form method="POST" action="{{ route('bookings.referrals') }}">@csrf<input type="hidden" name="all" value="1"><button class="btn-secondary btn-sm"><x-icon name="user-plus" class="h-4 w-4 inline" /> Links for all won leads</button></form>
                </div>

                <div class="divide-y divide-gray-100">
                    @forelse ($referralLinks as $referral)
                        <div class="py-2.5 flex items-center gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-900 truncate">{{ $referral->lead?->name ?? 'Customer' }} <span class="text-gray-400 font-normal">· {{ $referral->code }}</span></p>
                                <p class="text-xs text-gray-500 truncate" x-data x-ref="link">{{ $referral->link }}</p>
                            </div>
                            <span class="text-xs text-gray-500 whitespace-nowrap">{{ $referral->clicks }} clicks · {{ $referral->leads_count }} leads</span>
                            <button type="button" class="btn-secondary btn-sm" @click="navigator.clipboard.writeText($refs.link.textContent.trim()); this.textContent='Copied'">Copy</button>
                        </div>
                    @empty
                        <p class="py-4 text-sm text-gray-500">No referral links yet. Links are created automatically when a deal moves to Won, or make one for a specific lead above.</p>
                    @endforelse
                </div>
                <p class="text-[11px] text-gray-400">Won leads without a link: {{ $wonLeads->count() }}. The lead arrives via your WhatsApp number with “Ref: CODE” prefilled — Lead365 attributes the lead automatically.</p>
            </div>
        </div>
    </div>

    @if ($recent->isNotEmpty())
        <div class="card overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100"><h3 class="text-base font-semibold text-gray-800">Recent</h3></div>
            <div class="divide-y divide-gray-100">
                @foreach ($recent as $booking)
                    <div class="px-5 py-3 flex items-center gap-3 text-sm">
                        <span class="text-gray-500 w-36">{{ $booking->slot_at->format('d M, g:i A') }}</span>
                        <span class="text-gray-900 font-medium flex-1">@if ($booking->lead_id)@include('partials.lead-link', ['lead' => $booking->lead, 'class' => 'text-xs'])@else{{ $booking->name }}@endif</span>
                        <span class="badge {{ $statusTone[$booking->status] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span>
                        @if ($booking->payment_status !== 'none')<span class="badge {{ $paymentTone[$booking->payment_status] }}">{{ ucfirst($booking->payment_status) }}</span>@endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</x-app-layout>

@push('scripts')
<script>
    function bookingForm() {
        const parse = (value, fallback) => {
            try { return JSON.parse(value); } catch (e) { return fallback; }
        };

        return {
            date: new Date().toISOString().slice(0, 10),
            repId: '',
            time: '',
            leadId: '',
            name: '',
            phone: '',
            requestPayment: false,
            leads: [],
            slots: [],
            askPayment: false,
            loading: false,
            init() {
                const ds = this.$el.dataset;
                this.leads = parse(ds.leads, []);
                this.slots = parse(ds.slots, []);
                if (ds.date) this.date = ds.date;
                this.askPayment = Number(ds.token || 0) > 0;
                this.requestPayment = this.askPayment;
            },
            async loadSlots() {
                this.loading = true;
                this.time = '';
                try {
                    const params = new URLSearchParams({ date: this.date, rep_id: this.repId });
                    const res = await fetch('{{ url('bookings/slots') }}?' + params.toString(), { headers: { 'Accept': 'application/json' } });
                    const json = await res.json();
                    this.slots = json.slots || [];
                    this.askPayment = Number(this.$el.dataset.token || 0) > 0 || Number(json.token_amount || 0) > 0;
                } catch (e) {
                    this.slots = [];
                } finally {
                    this.loading = false;
                }
            },
            prefill() {
                const lead = this.leads.find((l) => String(l.id) === String(this.leadId));
                if (lead) {
                    if (lead.name) this.name = lead.name;
                    if (lead.phone) this.phone = lead.phone;
                }
            },
        };
    }
</script>
@endpush
