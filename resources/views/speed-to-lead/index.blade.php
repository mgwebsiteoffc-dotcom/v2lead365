<x-app-layout>
    <x-slot:title>Speed-to-Lead &amp; Smart Routing</x-slot:title>

    @php
        $waitingNow = $events->where('status', 'waiting')->where('created_at', '>', now()->subDay())->count();
        $breachedToday = $events->where('status', 'breached')->where('created_at', '>=', today())->count();
        $available = $reps->filter(fn ($r) => ($availability[$r->id]->status ?? 'available') === 'available')->count();
        $levelLabels = [1 => 'Rep notified', 2 => 'Manager alerted', 3 => 'Owner alerted'];
    @endphp

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="page-title"><x-icon name="clock" class="h-4 w-4 inline text-blue-600" /> Speed-to-Lead &amp; Smart Routing</h2>
            <p class="text-gray-500 text-sm">The fastest business wins the lead. AI replies instantly — then an escalation ladder makes sure a human follows up before the lead's intent cools.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="badge {{ $settings->enabled ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">{{ $settings->enabled ? 'Ladder active' : 'Ladder paused' }}</span>
            <button type="submit" form="ladder-form" class="btn-primary btn-sm">Save settings</button>
        </div>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Hot leads waiting</p><p class="text-2xl font-bold text-red-600 mt-1">{{ $waitingNow }}</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Breached SLA today</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $breachedToday }}</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Reps available now</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $available }} / {{ $reps->count() }}</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Manager step</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $settings->manager_minutes }} <span class="text-sm font-medium text-gray-500">min</span></p></div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 mb-6"
         x-data="{
            eventId: null, level: 0, status: 'idle', rep: null, leadId: {{ $leads->first()?->id ?? 0 }}, busy: false, timer: null, startedAt: null, elapsed: 0, errorMsg: '',''
            start() {
                if (!this.leadId || this.busy) return;
                this.busy = true; this.stop();
                fetch('{{ route('speed-to-lead.simulate') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ lead_id: this.leadId }) })
                .then(r => r.json().then(data => ({ ok: r.ok, data })))
                .then(({ ok, data }) => { if (!ok) { this.status = 'error'; this.errorMsg = data.error || 'The simulation could not start.'; return; } this.eventId = data.event.id; this.apply(data.event); this.startedAt = Date.now(); this.timer = setInterval(() => { this.elapsed = Math.round((Date.now() - this.startedAt) / 1000); this.poll(); }, 3000); })
                .finally(() => { this.busy = false; });
            },
            poll() {
                if (!this.eventId || this.status === 'resolved') return this.stop();
                fetch('{{ url('speed-to-lead/events') }}/' + this.eventId + '/status', { headers: { 'Accept': 'application/json' } }).then(r => r.json()).then(d => this.apply(d.event));
            },
            apply(e) { this.level = e.level; this.status = e.status; this.rep = e.rep; if (e.status === 'resolved' || e.status === 'breached') this.stop(); },
            replyNow() {
                if (!this.eventId) return;
                fetch('{{ url('speed-to-lead/events') }}/' + this.eventId + '/resolve', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' } }).then(r => r.json()).then(d => this.apply(d.event));
            },
            stop() { if (this.timer) { clearInterval(this.timer); this.timer = null; } },
            reset() { this.stop(); this.eventId = null; this.level = 0; this.status = 'idle'; this.rep = null; this.elapsed = 0; this.errorMsg = ''; }
         }">
        {{-- Ladder --}}
        <div class="card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-semibold text-gray-800">Escalation ladder — live simulation</h3>
                <span class="text-xs text-gray-400" x-show="status !== 'idle'" x-cloak><span x-text="elapsed"></span>s elapsed</span>
            </div>
            <div class="flex items-center gap-2 mb-5">
                <select x-model="leadId" class="flex-1 rounded-lg border-gray-300 text-sm">
                    @foreach ($leads as $lead)
                        <option value="{{ $lead->id }}">{{ $lead->name ?? 'Unnamed' }} · {{ (int) $lead->lead_score }} {{ $lead->lead_score >= 70 ? 'HOT' : 'WARM' }}</option>
                    @endforeach
                </select>
                <button type="button" @click="start()" class="btn-primary btn-sm" :disabled="busy">▶ Simulate</button>
                <button type="button" @click="reset()" class="btn-secondary btn-sm">Reset</button>
            </div>

            <ol class="relative border-l border-dashed border-gray-200 ml-3 space-y-5">
                @php
                    $steps = [
                        ['t' => '0:00', 'title' => 'AI replies instantly (24×7)', 'text' => 'The lead already got a WhatsApp reply in seconds — even at 2 AM.'],
                        ['t' => $settings->rep_minutes . ' min', 'title' => 'Rep notified everywhere', 'text' => 'Push + in-app alert to the assigned rep; the hot queue shows the lead at #1.'],
                        ['t' => $settings->manager_minutes . ' min', 'title' => 'No reply → manager alerted', 'text' => 'Managers get an alert and the lead is re-offered to the next available rep.'],
                        ['t' => $settings->owner_minutes . ' min', 'title' => 'No reply → owner alerted', 'text' => 'Owner notified and, if switched on, an automatic WhatsApp holds the lead\'s trust.'],
                    ];
                @endphp
                @foreach ($steps as $i => $step)
                    <li class="relative pl-6">
                        <span class="absolute -left-[13px] top-0 flex h-6 w-6 items-center justify-center rounded-full text-[11px] font-bold ring-4 ring-white transition-colors"
                              :class="level >= {{ $i + 1 }} ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-500'">{{ $i + 1 }}</span>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="level >= {{ $i + 1 }} ? 'text-blue-600' : 'text-gray-400'">{{ $step['t'] }}</p>
                        <p class="text-sm font-semibold text-gray-800">{{ $step['title'] }}</p>
                        <p class="text-xs text-gray-500">{{ $step['text'] }}</p>
                        @if ($i === 0)
                            <p class="text-xs text-gray-400 mt-1" x-show="rep" x-cloak>Assigned to <b x-text="rep"></b></p>
                        @endif
                    </li>
                @endforeach
            </ol>

            <div class="mt-5 rounded-xl bg-gray-50 p-4 flex items-center justify-between gap-3">
                <p class="text-sm text-gray-700">
                    <span x-show="status === 'idle'" class="text-gray-500">Pick a lead and press Simulate — the timer runs accelerated (1 s ≈ 1 min).</span>
                    <span x-show="status === 'waiting'" x-cloak>Waiting for <b x-text="rep || 'a rep'"></b> to reply…</span>
                    <span x-show="status === 'resolved'" x-cloak class="text-emerald-700 font-medium">✓ Rep replied — ladder stopped.</span>
                    <span x-show="status === 'breached'" x-cloak class="text-red-600 font-medium">⚠ Breached the {{ $settings->owner_minutes }}-minute SLA — owner alerted.</span>
                    <span x-show="status === 'error'" x-cloak class="text-red-600" x-text="errorMsg"></span>
                </p>
                <button type="button" @click="replyNow()" class="btn-secondary btn-sm whitespace-nowrap" x-show="status === 'waiting'" x-cloak>✓ Rep replies now</button>
            </div>
            <p class="text-[11px] text-gray-400 mt-3">The simulation runs on a clock: manager alert at 0:12 and owner alert at 0:30 (accelerated). In production the steps run at the minutes configured on the right; each step writes to the event log below and notifies real users.</p>
            @if ($reps->isEmpty())
                <p class="mt-2 rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-800">No team members yet, so no rep can be assigned — the ladder alerts the manager and owner directly. Add reps under @auth('web') @if(auth()->user()->role === 'admin')<a href="{{ route('settings.team') }}" class="underline font-medium">Settings → Team</a>@else Settings → Team (admin)@endif @endauth to see assignment and re-offering in action.</p>
            @else
                <p class="mt-2 rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 text-xs text-gray-600">Reps who can take this lead: {{ $reps->pluck('name')->implode(', ') }}.</p>
            @endif
        </div>

        {{-- Settings --}}
        <form id="ladder-form" method="POST" action="{{ route('speed-to-lead.update') }}" class="card p-5 space-y-4">
            @csrf
            @method('PUT')
            <h3 class="text-base font-semibold text-gray-800">Ladder timings</h3>
            <div class="grid grid-cols-3 gap-3">
                <div><label class="block text-xs text-gray-500 mb-1">Rep (min)</label><input type="number" name="rep_minutes" value="{{ old('rep_minutes', $settings->rep_minutes) }}" min="1" max="120" class="w-full rounded-lg border-gray-300 text-sm"></div>
                <div><label class="block text-xs text-gray-500 mb-1">Manager (min)</label><input type="number" name="manager_minutes" value="{{ old('manager_minutes', $settings->manager_minutes) }}" min="2" max="240" class="w-full rounded-lg border-gray-300 text-sm"></div>
                <div><label class="block text-xs text-gray-500 mb-1">Owner (min)</label><input type="number" name="owner_minutes" value="{{ old('owner_minutes', $settings->owner_minutes) }}" min="5" max="480" class="w-full rounded-lg border-gray-300 text-sm"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs text-gray-500 mb-1">Workload limit (hot leads per rep)</label><input type="number" name="workload_limit" value="{{ old('workload_limit', $settings->workload_limit) }}" min="1" max="20" class="w-full rounded-lg border-gray-300 text-sm"></div>
                <div><label class="block text-xs text-gray-500 mb-1">Manager phone (for WhatsApp alerts)</label><input type="text" name="manager_phone" value="{{ old('manager_phone', $settings->manager_phone) }}" placeholder="+91 98…" class="w-full rounded-lg border-gray-300 text-sm"></div>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Auto WhatsApp to the lead at the owner step</label>
                <textarea name="owner_auto_reply_text" rows="2" class="w-full rounded-lg border-gray-300 text-sm">{{ old('owner_auto_reply_text', $settings->owner_auto_reply_text) }}</textarea>
                <p class="text-[11px] text-gray-400 mt-1">{name} is replaced with the lead's name. Needs a WhatsApp conversation on the business number.</p>
            </div>
            <div class="grid sm:grid-cols-2 gap-2">
                @php
                    $toggles = [
                        ['enabled', 'Escalation ladder active'],
                        ['owner_auto_reply', 'Send the auto WhatsApp at the owner step'],
                        ['smart_assignment', 'Smart assignment (language / area rules)'],
                        ['language_match', 'Match lead language to rep language'],
                        ['area_routing', 'Route by lead city / area'],
                    ];
                @endphp
                @foreach ($toggles as [$key, $label])
                    <label class="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="{{ $key }}" value="1" {{ $settings->{$key} ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-blue-600"> {{ $label }}</label>
                @endforeach
            </div>
        </form>
    </div>

    <div class="grid lg:grid-cols-5 gap-6 mb-6">
        {{-- Assignment rules --}}
        <div class="lg:col-span-3 card overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100">
                <h3 class="text-base font-semibold text-gray-800">Smart assignment rules</h3>
                <p class="text-gray-500 text-sm">Beyond round-robin — match the lead to the rep most likely to close it. Higher rules win; busy reps are skipped automatically.</p>
            </div>
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500"><tr><th class="px-5 py-3 text-left">If</th><th class="px-3 py-3 text-left">Rep</th><th class="px-5 py-3 text-right"></th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($rules as $rule)
                        <tr>
                            <td class="px-5 py-3 text-gray-800">{{ $rule->type === 'language' ? 'Lead speaks' : 'Lead city contains' }} <b>{{ $rule->match_value }}</b></td>
                            <td class="px-3 py-3 text-gray-600">{{ $rule->rep?->name }}</td>
                            <td class="px-5 py-3 text-right"><form method="POST" action="{{ route('speed-to-lead.rules.destroy', $rule) }}">{{ method_field('DELETE') }}@csrf<button class="text-gray-400 hover:text-red-600"><x-icon name="trash" class="h-4 w-4" /></button></form></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-6 text-center text-gray-500">No rules yet — leads go to the rep with the fewest waiting hot leads.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <form method="POST" action="{{ route('speed-to-lead.rules.store') }}" class="px-5 py-4 border-t border-gray-100 grid sm:grid-cols-[auto_1fr_1fr_auto] gap-2 items-end">
                @csrf
                <div><label class="block text-xs text-gray-500 mb-1">Type</label><select name="type" class="rounded-lg border-gray-300 text-sm"><option value="language">Language</option><option value="area">Area</option></select></div>
                <div><label class="block text-xs text-gray-500 mb-1">Value</label><input type="text" name="match_value" required placeholder="Hindi / Wakad" class="w-full rounded-lg border-gray-300 text-sm"></div>
                <div><label class="block text-xs text-gray-500 mb-1">Rep</label><select name="rep_user_id" class="w-full rounded-lg border-gray-300 text-sm">@foreach ($reps as $rep)<option value="{{ $rep->id }}">{{ $rep->name }}</option>@endforeach</select></div>
                <button type="submit" class="btn-primary btn-sm">Add rule</button>
            </form>
        </div>

        {{-- Availability --}}
        <div class="lg:col-span-2 card p-5">
            <h3 class="text-base font-semibold text-gray-800">Team availability now</h3>
            <p class="text-gray-500 text-sm mb-4">Busy reps are skipped for hot leads until they are free.</p>
            <div class="space-y-2">
                @foreach ($reps as $rep)
                    @php $a = $availability[$rep->id]; @endphp
                    <div class="flex items-center gap-3 p-2.5 rounded-lg hover:bg-gray-50">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-50 text-xs font-semibold text-blue-600 uppercase">{{ substr($rep->name, 0, 1) }}</span>
                        <div class="min-w-0 flex-1"><p class="text-sm font-medium text-gray-800 truncate">{{ $rep->name }}</p><p class="text-[11px] text-gray-500">{{ $waiting[$rep->id] }} hot waiting{{ $a->until ? ' · back ' . $a->until->diffForHumans() : '' }}</p></div>
                        <span class="badge {{ $a->status === 'available' ? 'bg-emerald-50 text-emerald-700' : ($a->status === 'busy' ? 'bg-amber-50 text-amber-700' : 'bg-gray-100 text-gray-600') }}">{{ ucfirst($a->status) }}</span>
                    </div>
                @endforeach
                @if ($reps->isEmpty())<p class="text-sm text-gray-400">Add team members under Settings → Team to use the ladder.</p>@endif
            </div>
            @if ($myAvailability)
                <form method="POST" action="{{ route('my-availability') }}" class="mt-4 pt-4 border-t border-gray-100">
                    @csrf
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-2">My status</p>
                    <div class="flex gap-2">
                        @foreach (['available', 'busy', 'off'] as $s)
                            <button type="submit" name="status" value="{{ $s }}" class="flex-1 py-1.5 rounded-lg border text-sm font-medium {{ $myAvailability->status === $s ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-gray-200 text-gray-600 hover:bg-gray-50' }}">{{ ucfirst($s) }}</button>
                        @endforeach
                    </div>
                </form>
            @endif
        </div>
    </div>

    {{-- Event log --}}
    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100"><h3 class="text-base font-semibold text-gray-800">Recent escalations</h3></div>
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500"><tr><th class="px-5 py-3 text-left">Lead</th><th class="px-3 py-3 text-left">Rep</th><th class="px-3 py-3 text-left">Reached</th><th class="px-3 py-3 text-left">Status</th><th class="px-5 py-3 text-left">Started</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($events as $event)
                    <tr>
                        <td class="px-5 py-3 font-medium text-gray-800">@include('partials.lead-link', ['lead' => $event->lead, 'class' => 'text-sm text-gray-800']){{ $event->lead ? '' : 'Lead' }}{{ $event->simulated ? ' <span class="text-xs text-gray-400">(sim)</span>' : '' }}</td>
                        <td class="px-3 py-3 text-gray-600">{{ $event->rep?->name ?? '—' }}</td>
                        <td class="px-3 py-3 text-gray-600">{{ $levelLabels[$event->level] ?? '—' }}</td>
                        <td class="px-3 py-3"><span class="badge {{ $event->status === 'waiting' ? 'bg-amber-50 text-amber-700' : ($event->status === 'breached' ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700') }}">{{ ucfirst($event->status) }}</span></td>
                        <td class="px-5 py-3 text-gray-500">{{ $event->created_at?->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-6 text-center text-gray-500">No escalations yet. They start the moment a lead turns hot.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
