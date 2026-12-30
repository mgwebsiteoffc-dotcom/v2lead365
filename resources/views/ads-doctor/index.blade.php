<x-app-layout>
    <x-slot:title>Ads Doctor &amp; Retargeting</x-slot:title>

    @php
        $statusTone = ['ok' => 'bg-emerald-50 text-emerald-700', 'warn' => 'bg-amber-50 text-amber-700', 'fail' => 'bg-red-50 text-red-700'];
        $findingTone = ['good' => 'border-l-emerald-500', 'warn' => 'border-l-amber-500', 'info' => 'border-l-blue-500'];
        $findings = $report?->insights['findings'] ?? [];
        $campaigns = $report?->insights['campaigns'] ?? [];
        $healthChecks = $health['checks'] ?? [];
        $wonCount = \App\Models\Lead::where('organization_id', auth()->user()->getBusinessOwner()?->organization_id)->whereHas('stage', fn ($s) => $s->where('is_won', true))->count();
        $openCount = \App\Models\Lead::where('organization_id', auth()->user()->getBusinessOwner()?->organization_id)->whereHas('stage', fn ($s) => $s->where('is_won', false)->where('is_lost', false))->count();
        $junkCount = \App\Models\Lead::where('organization_id', auth()->user()->getBusinessOwner()?->organization_id)->where('is_junk', true)->count();
    @endphp

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="page-title"><x-icon name="shield" class="h-4 w-4 inline text-blue-600" /> Ads Doctor &amp; Cost Saver</h2>
            <p class="text-gray-500 text-sm">Stop wasting spend, not just capturing leads. Sync health, junk filtering, audience exclusion and a weekly AI report — so cost per qualified lead keeps falling.</p>
        </div>
        <div class="flex items-center gap-2">
            @if ($health)<span class="badge {{ $statusTone[$health['status']] }}">Sync health: {{ ucfirst($health['status']) }}</span>@endif
            <form method="POST" action="{{ route('ads-doctor.check') }}" class="inline">@csrf<button class="btn-secondary btn-sm"><x-icon name="sync" class="h-4 w-4 inline" /> Run check</button></form>
            <form method="POST" action="{{ route('ads-doctor.report') }}" class="inline">@csrf<button class="btn-primary btn-sm"><x-icon name="sparkles" class="h-4 w-4 inline" /> Diagnose now</button></form>
        </div>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Junk blocked today</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $junk['junk_today'] }}</p><p class="text-[11px] text-gray-500">{{ $junk['duplicates_week'] }} duplicates merged this week</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Junk this week</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $junk['junk_week'] }}</p><p class="text-[11px] text-gray-500">{{ $junk['out_of_area_week'] }} out of area → nurture only</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Excluded from cold ads</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ number_format($wonCount + $openCount + $junkCount) }}</p><p class="text-[11px] text-gray-500">{{ number_format($wonCount) }} won · {{ number_format($openCount) }} open · {{ number_format($junkCount) }} junk</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Warm audience pool</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ number_format($warmPool) }}</p><p class="text-[11px] text-gray-500">people across {{ $audiences->where('enabled', true)->count() }} audiences</p></div>
    </div>

    @if (! $metaConnected)
        <div class="card p-4 mb-6 flex items-start gap-3 border-amber-200 bg-amber-50">
            <x-icon name="info" class="h-5 w-5 text-amber-600 mt-0.5" />
            <p class="text-sm text-amber-800">Meta is not connected for this workspace. Connect your Facebook Page and ad account under WhatsApp / Meta settings to switch on audience exclusion, retargeting sync and the junk signal to Meta.</p>
        </div>
    @endif

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        {{-- Sync health --}}
        <div class="card overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <div><h3 class="text-base font-semibold text-gray-800">Lead Sync Health Monitor</h3><p class="text-gray-500 text-sm">Checked every hour. You are alerted when a channel goes silent.</p></div>
                <form method="POST" action="{{ route('ads-doctor.check') }}">@csrf<button class="text-sm font-medium text-blue-600 hover:underline">Run check</button></form>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse ($healthChecks as $check)
                    <div class="flex items-center gap-3 px-5 py-3">
                        <span class="h-2.5 w-2.5 rounded-full shrink-0 {{ $check['status'] === 'ok' ? 'bg-emerald-500' : ($check['status'] === 'warn' ? 'bg-amber-500' : 'bg-red-500') }}"></span>
                        <div class="min-w-0 flex-1"><p class="text-sm font-medium text-gray-800">{{ $check['name'] }}</p><p class="text-xs text-gray-500 truncate">{{ $check['detail'] }}</p></div>
                        <span class="badge {{ $statusTone[$check['status']] }}">{{ ucfirst($check['status']) }}</span>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-gray-500">No check has run yet. Press “Run check” — it takes a second.</p>
                @endforelse
            </div>
            <p class="px-5 py-3 text-[11px] text-gray-400 border-t border-gray-100">A new failure notifies the workspace owner immediately (in-app + push). The hourly schedule keeps watching between visits.</p>
        </div>

        {{-- Junk shield --}}
        <div class="card p-5">
            <div class="flex items-center justify-between mb-3">
                <div><h3 class="text-base font-semibold text-gray-800">🛡 Junk Shield</h3><p class="text-gray-500 text-sm">Runs before a lead reaches your reps. Junk is sent to Meta as a negative signal.</p></div>
                <form method="POST" action="{{ route('ads-doctor.rescreen') }}" class="inline">@csrf<button class="btn-secondary btn-sm">Re-screen leads</button></form>
            </div>
            <div class="space-y-2 mb-4">
                @foreach (['test_number' => 'Test / pattern numbers', 'velocity' => 'Same phone 3+ times in 24h', 'out_of_area' => 'Outside service area', 'duplicate' => 'Same phone as an existing lead'] as $key => $label)
                    <div class="flex items-center justify-between text-sm"><span class="text-gray-700">{{ $label }}</span><span class="text-gray-500">{{ ['test_number' => 'Blocked', 'velocity' => '1 kept, rest nurture', 'out_of_area' => 'Nurture only', 'duplicate' => 'Merged + logged'][$key] }}</span></div>
                @endforeach
            </div>
            <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-2">Recent catches</h4>
            <div class="space-y-1.5 max-h-40 overflow-y-auto pr-1 mb-4">
                @forelse ($recentJunk->merge($recentDuplicates) as $lead)
                    <div class="flex items-center gap-2 text-sm">
                        <span class="badge {{ $lead->is_junk ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700' }}">{{ $lead->is_junk ? 'Junk' : 'Duplicate' }}</span>
                        <span class="truncate">@include('partials.lead-link', ['lead' => $lead, 'class' => 'text-sm text-gray-800'])</span>
                        <span class="text-gray-400 text-xs truncate">{{ $lead->city ?? '' }} · {{ $lead->created_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">Nothing caught yet.</p>
                @endforelse
            </div>
            <form method="POST" action="{{ route('ads-doctor.settings') }}" class="space-y-3 border-t border-gray-100 pt-4">
                @csrf @method('PUT')
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Service areas (cities or areas, comma or line separated)</label>
                    <textarea name="service_areas" rows="2" placeholder="Koregaon Park, Wakad, Hinjewadi, Pune" class="w-full rounded-lg border-gray-300 text-sm">{{ implode(', ', $settings->service_areas ?? []) }}</textarea>
                </div>
                <div class="flex flex-wrap gap-4">
                    <label class="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="block_test_numbers" value="1" {{ $settings->block_test_numbers ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-blue-600"> Block test numbers</label>
                    <label class="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="anti_waste_enabled" value="1" {{ $settings->anti_waste_enabled ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-blue-600"> Anti-waste exclusion audience</label>
                    <label class="flex items-center gap-2 text-sm text-gray-700">Velocity limit <input type="number" name="velocity_limit" value="{{ $settings->velocity_limit }}" min="2" max="10" class="w-16 rounded-lg border-gray-300 text-sm"></label>
                </div>
                <button type="submit" class="btn-primary btn-sm">Save junk rules</button>
            </form>
        </div>
    </div>

    {{-- Weekly diagnosis + pre-qualify --}}
    <div class="grid lg:grid-cols-5 gap-6 mb-6">
        <div class="lg:col-span-3 card p-5">
            <div class="flex items-center justify-between mb-4">
                <div><h3 class="text-base font-semibold text-gray-800">🩹 Ads Doctor — this week's diagnosis</h3><p class="text-gray-500 text-sm">Generated every Monday from the last 30 days of leads. Also sent to the owner.</p></div>
                @if ($report)<span class="text-xs text-gray-400">Week of {{ $report->week_of->format('d M') }}</span>@endif
            </div>
            @forelse ($findings as $i => $f)
                <div class="border-l-4 {{ $findingTone[$f['type']] }} rounded-r-xl bg-gray-50 p-4 mb-3">
                    <p class="text-sm font-semibold text-gray-800">{{ $f['title'] }}</p>
                    <p class="text-sm text-gray-600 mt-1">{{ $f['body'] }}</p>
                    <div class="flex flex-wrap items-center gap-3 mt-3">
                        <p class="text-xs text-gray-500"><b>Suggestion:</b> {{ $f['fix'] }}</p>
                        @if (! empty($f['saving']))<span class="badge bg-emerald-50 text-emerald-700">Est. saving ₹{{ number_format($f['saving']) }}/mo</span>@endif
                        <form method="POST" action="{{ route('ads-doctor.report.apply', [$report, $i]) }}">@csrf<button class="text-xs font-semibold text-blue-600 hover:underline">{{ isset($report->applied[$i]) ? '✓ Applied' : 'Apply fix' }}</button></form>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">No report yet. Press “Diagnose now” — it reads your campaigns' junk and hot rates and writes the findings.</p>
            @endforelse
            @if ($campaigns)
                <table class="min-w-full text-sm mt-2">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500"><tr><th class="px-3 py-2 text-left">Campaign</th><th class="px-3 py-2 text-right">Leads</th><th class="px-3 py-2 text-right">Junk</th><th class="px-3 py-2 text-right">Hot</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($campaigns as $c)
                            <tr><td class="px-3 py-2 text-gray-800">{{ $c['name'] }}</td><td class="px-3 py-2 text-right text-gray-600">{{ $c['leads'] }}</td><td class="px-3 py-2 text-right {{ $c['junk_pct'] >= 25 ? 'text-red-600 font-semibold' : 'text-gray-600' }}">{{ $c['junk_pct'] }}%</td><td class="px-3 py-2 text-right text-gray-600">{{ $c['hot_pct'] }}%</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="lg:col-span-2 space-y-6">
            <div class="card p-5">
                <h3 class="text-base font-semibold text-gray-800">🛡 Anti-Waste Audience Shield</h3>
                <p class="text-gray-500 text-sm mb-3">Daily sync to Meta: stop paying to reach people already in your CRM.</p>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-gray-700">Won customers</span><b class="text-gray-800">{{ number_format($wonCount) }}</b></div>
                    <div class="flex justify-between"><span class="text-gray-700">Open pipeline leads</span><b class="text-gray-800">{{ number_format($openCount) }}</b></div>
                    <div class="flex justify-between"><span class="text-gray-700">Junk / wrong numbers (negative signal)</span><b class="text-gray-800">{{ number_format($junkCount) }}</b></div>
                </div>
                <p class="text-[11px] text-gray-400 mt-3">Phones are SHA-256 hashed before upload. Consent wording is stored with every audience record.</p>
                <p class="text-xs text-gray-500 mt-2">Last synced: {{ $settings->last_audience_sync_at?->diffForHumans() ?? 'never' }}</p>
                <form method="POST" action="{{ route('ads-doctor.audiences.sync') }}" class="mt-3">@csrf<button class="btn-primary btn-sm w-full">Sync audiences now</button></form>
                @if ($settings->audience_sync_log)
                    <ul class="mt-3 text-[11px] text-gray-500 space-y-0.5">
                        @foreach ($settings->audience_sync_log as $line)<li>• {{ $line }}</li>@endforeach
                    </ul>
                @endif
            </div>

            <div class="card p-5">
                <h3 class="text-base font-semibold text-gray-800">Pre-qualify on the Meta form itself</h3>
                <p class="text-gray-500 text-sm mb-3">Add these custom questions to your lead form in Meta Ads Manager. Answers arrive with the lead, so the AI never re-asks them.</p>
                <ol class="space-y-2 text-sm text-gray-700">
                    <li class="p-2.5 rounded-lg bg-gray-50"><b>1. Your budget range?</b><span class="block text-xs text-gray-500 mt-0.5">Multiple choice · Under 50L · 50–80L · 80L+</span></li>
                    <li class="p-2.5 rounded-lg bg-gray-50"><b>2. Preferred location?</b><span class="block text-xs text-gray-500 mt-0.5">Multiple choice · your service areas</span></li>
                    <li class="p-2.5 rounded-lg bg-gray-50"><b>3. When do you want to move / start?</b><span class="block text-xs text-gray-500 mt-0.5">This month · 1–3 months · Just exploring</span></li>
                </ol>
                <p class="text-xs text-gray-500 mt-3">Form answers are stored on the lead and already feed the AI score (budget stated = +25).</p>
            </div>
        </div>
    </div>

    {{-- Retargeting audiences --}}
    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <div><h3 class="text-base font-semibold text-gray-800">🎁 Auto Retargeting Audiences</h3><p class="text-gray-500 text-sm">Warm ads are cheaper than cold ads. Audiences are built from behaviour and CRM stage, refreshed daily at 6 AM, and won customers leave automatically.</p></div>
            <form method="POST" action="{{ route('ads-doctor.audiences.sync') }}" class="inline">@csrf<button class="btn-primary btn-sm">Sync now</button></form>
        </div>
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500"><tr><th class="px-5 py-3 text-left">Audience</th><th class="px-3 py-3 text-left">Auto-entry rule</th><th class="px-3 py-3 text-right">Size</th><th class="px-3 py-3 text-right">Est. CPL</th><th class="px-3 py-3 text-left">Last sync</th><th class="px-5 py-3 text-right">On</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($audiences as $audience)
                    <tr class="{{ $audience->enabled ? '' : 'opacity-60' }}">
                        <td class="px-5 py-3 font-medium text-gray-800">{{ $audience->name }}</td>
                        <td class="px-3 py-3 text-gray-500 text-xs">{{ $audience->description }} <span class="text-gray-400">· {{ $audience->window_days }}-day window</span></td>
                        <td class="px-3 py-3 text-right text-gray-800">{{ number_format($audience->size) }}</td>
                        <td class="px-3 py-3 text-right text-gray-600">₹{{ $audience->est_cpl }}</td>
                        <td class="px-3 py-3 text-gray-500">{{ $audience->last_synced_at?->diffForHumans() ?? 'never' }}</td>
                        <td class="px-5 py-3 text-right"><form method="POST" action="{{ route('ads-doctor.audiences.toggle', $audience) }}">@csrf<button class="text-xs font-semibold {{ $audience->enabled ? 'text-red-600' : 'text-emerald-600' }}">{{ $audience->enabled ? 'Pause' : 'Enable' }}</button></form></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="px-5 py-3 text-[11px] text-gray-400 border-t border-gray-100">Signals such as brochure clicks and pricing revisits arrive from the website pixel and WhatsApp link clicks; audiences grow as those signals are recorded.</p>
    </div>
</x-app-layout>
