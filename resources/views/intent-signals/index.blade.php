<x-app-layout>
    <x-slot:title>Intent Signals</x-slot:title>

    @php
        $thisWeek = $signals->filter(fn ($s) => $s->created_at?->isAfter(now()->subWeek()))->count();
        $points = (int) $signals->filter(fn ($s) => $s->created_at?->isAfter(now()->subWeek()))->sum('points');
        $hotNow = $leads->filter(fn ($l) => (int) ($l->lead_score ?? 0) >= $hotThreshold)->count();
        $labelOf = fn (int $score) => $score >= $hotThreshold ? 'HOT' : ($score >= 40 ? 'WARM' : 'COLD');
        $toneOf = fn (int $score) => $score >= $hotThreshold ? 'bg-red-50 text-red-700' : ($score >= 40 ? 'bg-amber-50 text-amber-700' : 'bg-gray-50 text-gray-600');
        $firstLead = $leads->first();
    @endphp

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="page-title"><x-icon name="trending-up" class="h-4 w-4 inline text-blue-600" /> Intent signals</h2>
            <p class="text-gray-500 text-sm">Completed flows, booked visits and budgets in chat move the lead's score, and reps see why. Change the names and points anytime. Other signals in the rule book show points but are not recorded yet.</p>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-50 border border-gray-200 px-3 py-1 text-xs text-gray-600 whitespace-nowrap">
            <x-icon name="layers" class="h-4 w-4 text-gray-400" /> Industry preset: <b class="text-gray-800">{{ $industryLabel }}</b>
        </span>
    </div>

    @if(session('success'))<div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif

    {{-- Summary --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Signals this week</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $thisWeek }}</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Points applied</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $points >= 0 ? '+' : '' }}{{ $points }}</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Hot leads now</p><p class="text-2xl font-bold text-red-600 mt-1">{{ $hotNow }}</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Rules active</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $rules->where('enabled', true)->count() }} / {{ $rules->count() }}</p></div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 mb-6"
         x-data="{
            leadId: {{ $firstLead?->id ?? 0 }}, score: {{ (int) ($firstLead?->lead_score ?? 0) }}, reasons: {{ \Illuminate\Support\Js::from(is_string($firstLead?->score_reasons) ? json_decode($firstLead->score_reasons, true) : ($firstLead?->score_reasons ?? [])) }}, last: null, busy: false, error: null,
            fire(key, note) {
                if (!this.leadId || this.busy) return;
                this.busy = true; this.error = null;
                fetch('{{ route('intent-signals.simulate') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ lead_id: this.leadId, key, note }) })
                .then(r => r.json().then(data => ({ ok: r.ok, data })))
                .then(({ ok, data }) => { if (!ok) { this.error = data.error || 'Signal not applied.'; return; } this.score = data.lead.score; this.reasons = data.reasons || []; this.last = data.signal; })
                .catch(() => { this.error = 'Network error — please try again.'; })
                .finally(() => { this.busy = false; });
            }
         }">
        {{-- Simulator --}}
        <div class="card p-5">
            <h3 class="text-base font-semibold text-gray-800">Simulate a signal</h3>
            <p class="text-gray-500 text-sm mb-4">Pick a lead, then fire signals at them and watch the score move. The signal is written to the lead for real — the same code path production uses.</p>
            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Lead</label>
            <select x-model="leadId" class="w-full rounded-lg border-gray-300 text-sm mb-4">
                @foreach ($leads as $lead)
                    <option value="{{ $lead->id }}">{{ $lead->name ?? 'Unnamed' }} · {{ (int) ($lead->lead_score ?? 0) }} {{ $labelOf((int) ($lead->lead_score ?? 0)) }}</option>
                @endforeach
            </select>
            <div class="flex flex-wrap gap-2">
                @foreach ($rules->where('enabled', true) as $rule)
                    <button type="button" @click="fire('{{ $rule->key }}')" class="px-3 py-2 rounded-xl border text-sm font-medium transition-colors {{ $rule->points >= 0 ? 'border-gray-200 text-gray-700 hover:border-blue-400 hover:bg-blue-50' : 'border-red-200 text-red-700 hover:bg-red-50' }}">
                        {{ $rule->label }} <span class="font-semibold">{{ $rule->points >= 0 ? '+' : '' }}{{ $rule->points }}</span>
                    </button>
                @endforeach
            </div>
            <div class="mt-5 rounded-xl bg-gray-50 p-4">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold text-gray-800">Score now</p>
                </div>
                <div class="flex items-end gap-2 mt-1"><p class="text-4xl font-bold text-gray-800" x-text="score"></p><span class="text-sm text-gray-500 mb-1" x-text="score >= {{ $hotThreshold }} ? 'HOT — rep notified' : (score >= 40 ? 'WARM' : 'COLD')"></span></div>
                <div class="h-2 rounded-full bg-white mt-2 overflow-hidden"><div class="h-full rounded-full bg-blue-600 transition-all" :style="'width:' + score + '%'"></div></div>
                <p class="text-xs text-gray-500 mt-2" x-show="last" x-cloak>Applied <b x-text="last ? last.label : ''"></b> <span x-text="last ? (last.points >= 0 ? '+' : '') + last.points + ' points' : ''"></span></p>
                <p class="text-xs text-red-600 mt-2" x-show="error" x-cloak x-text="error"></p>
                <p class="text-xs text-gray-500 mt-3">Reps trust the score because every signal is on the lead timeline.</p>
            </div>
        </div>

        {{-- Why this score --}}
        <div class="card p-5">
            <h3 class="text-base font-semibold text-gray-800">Why this score?</h3>
            <p class="text-gray-500 text-sm mb-4">The reasons the scorer recorded for the selected lead, newest first.</p>
            <div class="space-y-2 max-h-[22rem] overflow-y-auto pr-1">
                <template x-for="(r, i) in reasons.slice().reverse()" :key="i">
                    <p class="flex items-start gap-2 text-sm text-gray-700"><x-icon name="check" class="h-4 w-4 mt-0.5 shrink-0 text-emerald-600" /><span x-text="r"></span></p>
                </template>
                <p x-show="reasons.length === 0" class="text-sm text-gray-400">No reasons yet — the lead is scored when it is opened in the hot-lead queue.</p>
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-5 gap-6">
        <div class="lg:col-span-3 space-y-6">
        {{-- Rules --}}
        <form method="POST" action="{{ route('intent-signals.rules.update') }}" class="card overflow-hidden">
            @csrf
            @method('PUT')
            <div class="px-5 py-4 border-b border-gray-100">
                <h3 class="text-base font-semibold text-gray-800">Scoring rules <span class="text-xs font-normal text-gray-400">(editable per business)</span></h3>
                <p class="text-gray-500 text-sm">These started from the <b>{{ $industryLabel }}</b> preset. Rename them, change the points, switch them off or remove the ones that do not apply. Changes apply to every lead the next time it is scored.</p>
            </div>
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500"><tr><th class="px-5 py-3 text-left">Signal</th><th class="px-3 py-3 text-left w-28">Points</th><th class="px-3 py-3 text-left w-16">On</th><th class="px-3 py-3 w-12"></th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($rules as $rule)
                        <tr class="{{ $rule->enabled ? '' : 'bg-gray-50' }}">
                            <td class="px-5 py-3">
                                <input type="text" name="labels[{{ $rule->key }}]" value="{{ old('labels.'.$rule->key, $rule->label) }}" class="w-full rounded-md border-gray-200 text-sm text-gray-800 focus:border-blue-500 focus:ring-blue-500 {{ $rule->enabled ? '' : 'text-gray-400' }}" maxlength="80">
                                <p class="mt-1 text-[11px] text-gray-400"><span class="font-mono">{{ $rule->key }}</span>@if($libraryDescriptions[$rule->key] ?? null) · {{ $libraryDescriptions[$rule->key] }}@elseif($rule->isCustom()) · custom signal @endif</p>
                            </td>
                            <td class="px-3 py-3"><input type="number" name="points[{{ $rule->key }}]" value="{{ old('points.'.$rule->key, $rule->points) }}" class="w-24 rounded-lg border-gray-300 text-sm"></td>
                            <td class="px-3 py-3"><input type="checkbox" name="enabled[]" value="{{ $rule->key }}" {{ $rule->enabled ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-blue-600"></td>
                            <td class="px-3 py-3 text-right">
                                <button type="submit" name="remove[]" value="{{ $rule->key }}" title="Remove this signal" class="text-gray-300 hover:text-red-600" onclick="return confirm('Remove this signal? You can add it back from the library below.')" ><x-icon name="trash" class="h-4 w-4" /></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="px-5 py-4 border-t border-gray-100 flex items-center justify-between gap-3">
                <p class="text-xs text-gray-400">Website signals come from the Lead365 pixel; WhatsApp signals from link clicks, flow replies and the AI assistant.</p>
                <button type="submit" class="btn-primary btn-sm">Save rules</button>
            </div>
        </form>

        {{-- Add a signal --}}
        <form method="POST" action="{{ route('intent-signals.rules.store') }}" class="card p-5">
            @csrf
            <h3 class="text-base font-semibold text-gray-800">Add a signal</h3>
            <p class="text-gray-500 text-sm mb-4">Pick one from the {{ $industryLabel }} library, or type your own (for example "Attended open house" or "Asked for home delivery").</p>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-[1fr_1fr_6rem_auto] md:items-end">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">From the library</label>
                    <select name="key" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="">— Custom signal —</option>
                        @foreach ($library as $key => [$label, $points, $description])
                            <option value="{{ $key }}">{{ $label }} ({{ $points >= 0 ? '+' : '' }}{{ $points }}){{ $description ? ' — ' . \Illuminate\Support\Str::limit($description, 60) : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Or a new name</label>
                    <input type="text" name="label" value="{{ old('label') }}" maxlength="80" placeholder="e.g. Attended open house" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Points</label>
                    <input type="number" name="points" value="{{ old('points', 10) }}" min="-100" max="100" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <button type="submit" class="btn-secondary btn-sm justify-center inline-flex items-center gap-1.5"><x-icon name="plus" class="h-4 w-4" /> Add signal</button>
            </div>
            @if (empty($library))
                <p class="mt-3 text-xs text-gray-400">Every library signal for {{ $industryLabel }} is already in your list — add your own above.</p>
            @endif
        </form>
        </div>

        {{-- Live feed --}}
        <div class="lg:col-span-2 card p-5">
            <h3 class="text-base font-semibold text-gray-800">Live signal feed</h3>
            <p class="text-gray-500 text-sm mb-4">Latest 30 signals across your leads.</p>
            <div class="space-y-2 max-h-[26rem] overflow-y-auto pr-1">
                @forelse ($signals as $signal)
                    <div class="flex items-start gap-3 p-2.5 rounded-lg hover:bg-gray-50">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $signal->points >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ $signal->points >= 0 ? '+' : '' }}{{ $signal->points }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-gray-800 truncate"><b>@include('partials.lead-link', ['lead' => $signal->lead, 'class' => 'text-sm text-gray-800']){{ $signal->lead ? '' : 'Lead' }}</b> · {{ $signal->label }}@if($signal->meta['note'] ?? null) — {{ $signal->meta['note'] }}@endif</p>
                            <p class="text-[11px] text-gray-400">{{ $signal->created_at?->diffForHumans() }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">No signals yet. Fire one from the simulator or connect the website pixel.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
