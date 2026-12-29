<x-app-layout>
    <x-slot:title>Call Intelligence</x-slot:title>

    @php
        $scoreTone = ['Hot' => 'bg-red-50 text-red-700', 'Warm' => 'bg-amber-50 text-amber-700', 'Cold' => 'bg-sky-50 text-sky-700', '—' => 'bg-gray-100 text-gray-500'];
        $sentimentTone = ['positive' => 'bg-emerald-50 text-emerald-700', 'neutral' => 'bg-gray-100 text-gray-600', 'negative' => 'bg-red-50 text-red-600'];
        $statusTone = ['done' => 'bg-emerald-50 text-emerald-700', 'failed' => 'bg-red-50 text-red-600', 'no_recording' => 'bg-gray-100 text-gray-500', 'pending' => 'bg-blue-50 text-blue-700', 'transcribing' => 'bg-blue-50 text-blue-700', 'summarizing' => 'bg-blue-50 text-blue-700'];
        $statusLabel = ['done' => 'Analysed', 'failed' => 'Failed', 'no_recording' => 'No recording', 'pending' => 'Queued', 'transcribing' => 'Transcribing', 'summarizing' => 'Summarising'];
        $filters = ['all' => 'All calls', 'hot' => 'Hot', 'warm' => 'Warm', 'processing' => 'In progress', 'failed' => 'Needs attention'];
        $sentimentTotal = max(1, array_sum($insights['sentiments']));
        $interestTotal = max(1, array_sum($insights['interest']));
    @endphp

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-gray-800"><x-icon name="mic" class="h-4 w-4 inline text-blue-600" /> Call Intelligence</h2>
            <p class="text-gray-500 text-sm">Every recorded call becomes a transcript, an AI summary, the commitments made, the objections raised and the next action — automatically, from any telephony provider.</p>
        </div>
        <div class="flex items-center gap-2">
            @if ($stats['recorded_calls'] > 0)
                <form method="POST" action="{{ route('call-intelligence.backfill') }}" class="inline">@csrf<button class="btn-secondary btn-sm"><x-icon name="download" class="h-4 w-4 inline" /> Analyse {{ $stats['recorded_calls'] }} recorded calls</button></form>
            @endif
            <a href="{{ route('calls.index') }}" class="btn-secondary btn-sm"><x-icon name="phone" class="h-4 w-4 inline" /> Call Tracking</a>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Analysed</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $stats['analysed'] }}</p><p class="text-[11px] text-gray-500">{{ $stats['processing'] }} in progress</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Hot calls</p><p class="text-2xl font-bold text-red-600 mt-1">{{ $stats['hot'] }}</p><p class="text-[11px] text-gray-500">score 70+ · +25 intent each</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Average intent score</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $stats['avg_score'] !== null ? round($stats['avg_score']) : '—' }}</p><p class="text-[11px] text-gray-500">out of 100</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Positive calls</p><p class="text-2xl font-bold text-emerald-700 mt-1">{{ $sentimentTotal > 0 ? round(($insights['sentiments']['positive'] ?? 0) / $sentimentTotal * 100) : 0 }}%</p><p class="text-[11px] text-gray-500">{{ $insights['sentiments']['neutral'] ?? 0 }} neutral · {{ $insights['sentiments']['negative'] ?? 0 }} negative</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Needs attention</p><p class="text-2xl font-bold {{ $stats['failed'] > 0 ? 'text-amber-600' : 'text-gray-800' }} mt-1">{{ $stats['failed'] }}</p><p class="text-[11px] text-gray-500">failed or without a recording</p></div>
    </div>

    @if (! $aiReady)
        <div class="card p-4 mb-6 flex flex-col sm:flex-row sm:items-center gap-3 border-amber-200 bg-amber-50">
            <x-icon name="info" class="h-5 w-5 text-amber-600 shrink-0" />
            <p class="text-sm text-amber-800 flex-1">AI is not enabled on this Lead365 installation yet. Call transcription and summaries need an AI provider key (Gemini, OpenRouter or ChatGPT) configured by the platform team. Purchase a subscription with AI or contact the Lead365 team to enable it.</p>
            <a href="{{ config('whatify.ai.support_url', '#') }}" class="btn-secondary btn-sm shrink-0">Contact Lead365</a>
        </div>
    @endif

    <div class="grid lg:grid-cols-3 gap-6 mb-6">
        {{-- Calls --}}
        <div class="card overflow-hidden lg:col-span-2" x-data="callDrawer()">
            <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-800">Calls</h3>
                    <p class="text-gray-500 text-sm">Click a call to read the transcript and the AI summary.</p>
                </div>
                <div class="flex gap-1 flex-wrap">
                    @foreach ($filters as $key => $label)
                        <a href="{{ route('call-intelligence.index', ['filter' => $key]) }}" class="px-3 py-1.5 rounded-md text-xs font-medium {{ $filter === $key ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>

            @if ($rows->isEmpty())
                <div class="p-12 text-center">
                    <x-icon name="mic" class="h-10 w-10 text-gray-300 mx-auto mb-3" />
                    <h3 class="text-base font-semibold text-gray-800 mb-1">No analysed calls yet</h3>
                    <p class="text-sm text-gray-500 mb-4">Recordings are analysed automatically when a call completes. {{ $stats['recorded_calls'] > 0 ? 'There are ' . $stats['recorded_calls'] . ' recorded calls waiting — press “Analyse recorded calls”.' : 'Connect a telephony provider under Call Tracking to start recording.' }}</p>
                    <a href="{{ route('calls.index') }}" class="btn-secondary btn-sm"><x-icon name="phone" class="h-4 w-4 inline" /> Call Tracking</a>
                </div>
            @else
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Call</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Lead</th>
                            <th class="px-5 py-3 text-center text-xs font-medium text-gray-500 uppercase">Score</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sentiment</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Next action</th>
                            <th class="px-5 py-3 text-right text-xs font-medium text-gray-500 uppercase"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($rows as $row)
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-5 py-3">
                                    <button type="button" @click="open({{ $row->id }})" class="text-left">
                                        <p class="text-sm font-medium text-gray-900 hover:text-emerald-600">{{ $row->callLog?->started_at?->format('d M, g:i A') ?? '—' }}</p>
                                        <p class="text-xs text-gray-500">{{ ucfirst((string) ($row->callLog?->direction ?? 'call')) }} · {{ $row->callLog?->formatted_duration ?? '—' }} · {{ ucfirst((string) ($row->callLog?->provider ?? 'call')) }}</p>
                                    </button>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($row->lead ?? $row->callLog?->lead)
                                        <a href="{{ route('leads.show', $row->lead?->id ?? $row->callLog->lead_id) }}" class="text-sm text-gray-900 hover:text-emerald-600">{{ $row->lead?->name ?? $row->callLog?->lead?->name }}</a>
                                        <p class="text-xs text-gray-500">{{ $row->lead?->phone ?? $row->callLog?->lead?->phone }}</p>
                                    @else
                                        <span class="text-xs text-gray-400">Unlinked</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-center"><span class="badge {{ $scoreTone[$row->scoreLabel()] }}">{{ $row->scoreLabel() }}{{ $row->score !== null ? ' · ' . $row->score : '' }}</span></td>
                                <td class="px-5 py-3"><span class="badge {{ $sentimentTone[$row->sentiment] ?? $sentimentTone['neutral'] }}">{{ $row->sentiment ? ucfirst($row->sentiment) : '—' }}</span></td>
                                <td class="px-5 py-3 text-xs text-gray-600 max-w-[220px]">
                                    @if (($row->summary['next_action']['action'] ?? null))
                                        <p class="line-clamp-2">{{ $row->summary['next_action']['action'] }}</p>
                                        @if (! empty($row->summary['next_action']['due_date']))<p class="text-gray-400 mt-0.5">by {{ $row->summary['next_action']['due_date'] }}</p>@endif
                                    @else
                                        <span class="text-gray-400">{{ $statusLabel[$row->status] ?? $row->status }}{{ $row->error ? ' — ' . \Illuminate\Support\Str::limit($row->error, 60) : '' }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        @if (in_array($row->status, ['failed', 'no_recording'], true))
                                            <form method="POST" action="{{ route('call-intelligence.retry', $row) }}">@csrf<button class="btn-secondary btn-sm">Retry</button></form>
                                        @endif
                                        <button type="button" @click="open({{ $row->id }})" class="btn-secondary btn-sm"><x-icon name="eye" class="h-4 w-4" /></button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="px-5 py-3">{{ $rows->links() }}</div>
            @endif

            {{-- Drawer --}}
            <div class="fixed inset-0 z-50 bg-gray-900/40" x-show="visible" x-cloak @click="visible = false"></div>
            <aside class="fixed top-0 right-0 h-full w-full max-w-xl bg-white shadow-2xl z-50 overflow-y-auto" x-show="visible" x-cloak x-transition.opacity>
                <template x-if="visible">
                    <div class="p-6 space-y-5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-gray-800" x-text="title"></h3>
                                <p class="text-xs text-gray-500 mt-0.5" x-text="subtitle"></p>
                            </div>
                            <button type="button" @click="visible = false" class="text-gray-400 hover:text-gray-600"><x-icon name="x" class="h-5 w-5" /></button>
                        </div>

                        <div x-show="loading" class="text-sm text-gray-500">Loading…</div>

                        <template x-if="!loading && item">
                            <div class="space-y-5">
                                <div class="flex flex-wrap gap-2">
                                    <span class="badge" :class="scoreClass" x-text="scoreText"></span>
                                    <span class="badge" :class="sentimentClass" x-text="sentimentText"></span>
                                    <span class="badge bg-blue-50 text-blue-700" x-show="item.summary?.interest_level" x-text="'Interest: ' + (item.summary?.interest_level || '')"></span>
                                    <a x-show="item.lead" :href="item.lead ? '{{ url('leads') }}/' + item.lead.id : '#'" class="badge bg-gray-100 text-gray-700 hover:bg-gray-200">Open lead</a>
                                    <a x-show="item.call?.recording_url" :href="item.call?.recording_url" target="_blank" rel="noopener" class="badge bg-gray-100 text-gray-700 hover:bg-gray-200">Recording</a>
                                </div>

                                <div x-show="item.status !== 'done'" class="rounded-md bg-amber-50 border border-amber-200 p-3 text-sm text-amber-800" x-text="'Analysis ' + (item.status || '') + (item.error ? ' — ' + item.error : '')"></div>

                                <template x-if="item.summary?.ai_summary">
                                    <div>
                                        <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">AI summary</h4>
                                        <p class="text-sm text-gray-800 leading-relaxed whitespace-pre-line" x-text="item.summary.ai_summary"></p>
                                    </div>
                                </template>

                                <div class="grid grid-cols-2 gap-3" x-show="item.summary">
                                    <div class="rounded-md border border-gray-200 p-3"><p class="text-[11px] uppercase tracking-wider text-gray-400 font-semibold">Budget mentioned</p><p class="text-sm text-gray-800 mt-1" x-text="item.summary?.budget_mentioned || '—'"></p></div>
                                    <div class="rounded-md border border-gray-200 p-3"><p class="text-[11px] uppercase tracking-wider text-gray-400 font-semibold">Timeline mentioned</p><p class="text-sm text-gray-800 mt-1" x-text="item.summary?.timeline_mentioned || '—'"></p></div>
                                </div>

                                <template x-if="item.summary?.commitments?.length">
                                    <div>
                                        <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Commitments</h4>
                                        <ul class="space-y-1">
                                            <template x-for="(c, i) in item.summary.commitments" :key="i">
                                                <li class="text-sm text-gray-800 flex gap-2"><span class="text-emerald-600 mt-0.5"><x-icon name="check" class="h-4 w-4" /></span><span><b class="capitalize" x-text="c.who"></b>: <span x-text="c.what"></span> <span class="text-gray-400" x-show="c.when" x-text="c.when ? 'by ' + c.when : ''"></span></span></li>
                                            </template>
                                        </ul>
                                    </div>
                                </template>

                                <template x-if="item.summary?.objections?.length">
                                    <div>
                                        <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Objections</h4>
                                        <div class="flex flex-wrap gap-1.5">
                                            <template x-for="(o, i) in item.summary.objections" :key="i"><span class="badge bg-amber-50 text-amber-700" x-text="typeof o === 'string' ? o : (o.text || '')"></span></template>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="item.summary?.next_action?.action">
                                    <div class="rounded-md bg-emerald-50 border border-emerald-100 p-3">
                                        <p class="text-[11px] uppercase tracking-wider text-emerald-700 font-semibold">Next action</p>
                                        <p class="text-sm text-emerald-900 mt-1" x-text="item.summary.next_action.action + (item.summary.next_action.due_date ? ' — by ' + item.summary.next_action.due_date : '')"></p>
                                        <p class="text-[11px] text-emerald-700 mt-1" x-show="item.summary.next_action.due_date">A follow-up task was created for the rep.</p>
                                    </div>
                                </template>

                                <template x-if="item.transcript">
                                    <div>
                                        <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Transcript</h4>
                                        <div class="rounded-md border border-gray-200 bg-gray-50 p-4 text-sm text-gray-800 whitespace-pre-line leading-relaxed max-h-96 overflow-y-auto" x-text="item.transcript"></div>
                                    </div>
                                </template>

                                <p class="text-[11px] text-gray-400" x-show="item.cost > 0" x-text="'AI cost: ₹' + Number(item.cost).toFixed(2)"></p>
                            </div>
                        </template>
                    </div>
                </template>
            </aside>
        </div>

        <div class="space-y-6">
            {{-- Objection intelligence --}}
            <div class="card overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-800">Objection intelligence</h3>
                    <p class="text-gray-500 text-sm">What stops buyers, across the last {{ $insights['analysed'] }} analysed calls.</p>
                </div>
                <div class="p-5 space-y-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-2">Top objections</p>
                        @if (empty($insights['objections']))
                            <p class="text-xs text-gray-400">Objections appear as calls are analysed.</p>
                        @else
                            <ul class="space-y-1.5">
                                @foreach ($insights['objections'] as $objection => $count)
                                    <li class="text-sm text-gray-700 flex justify-between gap-3"><span class="capitalize">{{ $objection }}</span><span class="badge bg-amber-50 text-amber-700">{{ $count }}</span></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                    @if (! empty($insights['keywords']))
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-2">Watched terms</p>
                            <div class="flex flex-wrap gap-1.5">@foreach ($insights['keywords'] as $keyword => $count)<span class="badge bg-blue-50 text-blue-700">{{ $keyword }} · {{ $count }}</span>@endforeach</div>
                        </div>
                    @endif
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-2">Interest level</p>
                        <div class="flex h-2 rounded-full overflow-hidden bg-gray-100">
                            <span class="bg-red-500" style="width: {{ round(($insights['interest']['hot'] ?? 0) / $interestTotal * 100) }}%"></span>
                            <span class="bg-amber-400" style="width: {{ round(($insights['interest']['warm'] ?? 0) / $interestTotal * 100) }}%"></span>
                            <span class="bg-sky-400" style="width: {{ round(($insights['interest']['cold'] ?? 0) / $interestTotal * 100) }}%"></span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">{{ $insights['interest']['hot'] ?? 0 }} hot · {{ $insights['interest']['warm'] ?? 0 }} warm · {{ $insights['interest']['cold'] ?? 0 }} cold</p>
                    </div>
                </div>
            </div>

            {{-- Settings --}}
            <div class="card overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-800">Settings</h3>
                    <p class="text-gray-500 text-sm">Recordings from Exotel, Knowlarity, Mcube or any provider that stores a recording URL.</p>
                </div>
                <form method="POST" action="{{ route('call-intelligence.settings') }}" class="p-5 space-y-4">
                    @csrf
                    @method('PUT')
                    <label class="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="auto_process" value="1" {{ $settings->auto_process ? 'checked' : '' }} class="rounded border-gray-300"> Analyse new recordings automatically</label>
                    <label class="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="create_follow_ups" value="1" {{ $settings->create_follow_ups ? 'checked' : '' }} class="rounded border-gray-300"> Create a rep task from the next action</label>
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Call language</label>
                        <select name="language" class="w-full rounded-md border-gray-300 text-sm px-3 py-2">
                            @foreach (['auto' => 'Detect automatically', 'hi' => 'Hindi', 'en' => 'English', 'hi-en' => 'Hindi / English (Hinglish)', 'en-hi' => 'English / Hindi'] as $value => $label)
                                <option value="{{ $value }}" {{ $settings->language === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Watched terms <span class="text-gray-400">(competitors, products — comma separated)</span></label>
                        <textarea name="keywords" rows="2" class="w-full rounded-md border-gray-300 text-sm px-3 py-2" placeholder="Competitor A, Competitor B, home loan">{{ implode(', ', $settings->keywords ?? []) }}</textarea>
                    </div>
                    <button class="btn-primary btn-sm">Save settings</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

@push('scripts')
<script>
    function callDrawer() {
        return {
            visible: false,
            loading: false,
            item: null,
            title: '',
            subtitle: '',
            async open(id) {
                this.visible = true;
                this.loading = true;
                this.item = null;
                this.title = 'Call analysis';
                this.subtitle = '';
                try {
                    const res = await fetch('{{ url('call-intelligence') }}/' + id, { headers: { 'Accept': 'application/json' } });
                    this.item = await res.json();
                    this.title = this.item.lead ? this.item.lead.name : 'Call analysis';
                    this.subtitle = [this.item.call?.started_at, this.item.call?.duration ? this.item.call.duration + ' call' : '', this.item.call?.provider].filter(Boolean).join(' · ');
                } catch (e) {
                    this.item = { status: 'failed', error: 'Could not load this call.' };
                } finally {
                    this.loading = false;
                }
            },
            get scoreText() {
                const s = this.item?.score;
                if (s === null || s === undefined) return 'Not scored';
                return (s >= 70 ? 'Hot' : s >= 40 ? 'Warm' : 'Cold') + ' · ' + s;
            },
            get scoreClass() {
                const s = this.item?.score || 0;
                return s >= 70 ? 'bg-red-50 text-red-700' : s >= 40 ? 'bg-amber-50 text-amber-700' : 'bg-sky-50 text-sky-700';
            },
            get sentimentText() {
                return this.item?.sentiment ? this.item.sentiment.charAt(0).toUpperCase() + this.item.sentiment.slice(1) : 'Sentiment —';
            },
            get sentimentClass() {
                return this.item?.sentiment === 'positive' ? 'bg-emerald-50 text-emerald-700' : this.item?.sentiment === 'negative' ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-600';
            },
        };
    }
</script>
@endpush
