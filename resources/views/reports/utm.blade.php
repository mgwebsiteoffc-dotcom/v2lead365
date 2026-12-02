<x-app-layout>
    <x-slot:title>UTM tracker</x-slot:title>

    @php
        $inr = fn ($amount) => '₹' . number_format((float) $amount, ((float) $amount) > 0 && fmod((float) $amount, 1.0) !== 0.0 ? 2 : 0);
        $num = fn ($value) => number_format((float) $value);
        $pct = fn ($value) => $value === null ? '—' : $value . '%';
        $winRate = fn ($row) => $row['leads'] > 0 ? round($row['won'] / $row['leads'] * 100, 1) : null;

        // Leads list pre-filtered by UTM values (LeadController understands utm_* query params).
        $leadsLink = fn (array $utm) => route('leads.index', array_filter($utm, fn ($value) => $value !== null && $value !== '(not set)'));

        // Toggle one dimension filter on this report, keeping the others and the period.
        $toggleFilter = function (string $dimension, ?string $value) use ($range, $activeFilters) {
            $query = array_merge(['range' => $range['key']], $activeFilters);
            if ($value === null || ($activeFilters[$dimension] ?? null) === $value) {
                unset($query[$dimension]);
            } else {
                $query[$dimension] = $value;
            }

            return route('utm-tracker.index', $query);
        };

        // Switch the preset period while keeping the dimension filters.
        $rangeLink = fn (string $key) => route('utm-tracker.index', array_merge(['range' => $key], $activeFilters));

        // The CSV export understands the same utm_* filters plus date_from / date_to.
        $exportQuery = $activeFilters;
        if ($range['from']) {
            $exportQuery['date_from'] = $range['from']->format('Y-m-d');
        }
        if ($range['to']) {
            $exportQuery['date_to'] = $range['to']->format('Y-m-d');
        }
    @endphp

    <div class="space-y-6">
        {{-- ============================================================
            HEADER + PERIOD
        ============================================================ --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="mb-2 inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                    <x-icon name="target" class="h-3.5 w-3.5" /> Lead attribution
                </div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-900">UTM tracker</h2>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-gray-500">
                    Every lead captured with <code class="rounded bg-gray-100 px-1 py-0.5 text-xs">utm_*</code> parameters, grouped by source, medium, campaign, content and term —
                    with the won deals and revenue behind each channel. Click any value to drill in, or jump straight to the filtered lead list.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="get" action="{{ route('utm-tracker.index') }}" class="flex items-center gap-1 rounded-xl border border-gray-200 bg-white px-2 py-1">
                    @foreach ($activeFilters as $dimension => $value)
                        <input type="hidden" name="{{ $dimension }}" value="{{ $value }}">
                    @endforeach
                    <input type="date" name="from" value="{{ $range['from']?->format('Y-m-d') }}" class="w-[8.5rem] bg-transparent px-1 py-1 text-xs text-gray-700 focus:outline-none" aria-label="From date">
                    <span class="text-xs text-gray-400">→</span>
                    <input type="date" name="to" value="{{ $range['to']?->format('Y-m-d') }}" class="w-[8.5rem] bg-transparent px-1 py-1 text-xs text-gray-700 focus:outline-none" aria-label="To date">
                    <button type="submit" class="rounded-lg bg-gray-900 px-2.5 py-1 text-xs font-semibold text-white hover:bg-gray-700">Apply</button>
                </form>
                <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1" role="group" aria-label="Period">
                    @foreach ($ranges as $r)
                        <a href="{{ $rangeLink($r['key']) }}"
                           class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $range['key'] === $r['key'] ? 'bg-gray-900 text-white' : 'text-gray-600 hover:bg-gray-50' }}"
                           aria-current="{{ $range['key'] === $r['key'] ? 'page' : 'false' }}">{{ $r['label'] }}</a>
                    @endforeach
                </div>
                <a href="{{ route('leads.export', $exportQuery) }}"
                   class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <x-icon name="download" class="mr-2 h-4 w-4" /> Export leads
                </a>
            </div>
        </div>

        {{-- ============================================================
            ACTIVE FILTERS
        ============================================================ --}}
        @if (count($activeFilters) > 0)
            <div class="flex flex-wrap items-center gap-2 rounded-xl border border-blue-100 bg-blue-50/60 px-4 py-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-blue-700">Filtered by</span>
                @foreach ($activeFilters as $dimension => $value)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs font-medium text-gray-700 shadow-sm ring-1 ring-gray-200">
                        {{ ucfirst($dimension) }}: <strong class="text-gray-900">{{ $value }}</strong>
                        <a href="{{ $toggleFilter($dimension, null) }}" class="ml-1 text-gray-400 hover:text-red-600" aria-label="Remove {{ $dimension }} filter">
                            <x-icon name="x" class="h-3.5 w-3.5" />
                        </a>
                    </span>
                @endforeach
                <a href="{{ route('utm-tracker.index', ['range' => $range['key']]) }}" class="ml-1 text-xs font-semibold text-blue-700 hover:underline">Clear all</a>
            </div>
        @endif

        {{-- ============================================================
            KPI CARDS
        ============================================================ --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
            @php
                $cards = [
                    ['label' => 'Tracked leads', 'value' => $num($summary['leads']), 'hint' => $periodTotal > 0 ? ($coverage . '% of ' . $num($periodTotal) . ' leads in period') : 'No leads in period', 'icon' => 'users', 'tone' => 'blue'],
                    ['label' => 'Won deals', 'value' => $num($summary['won']), 'hint' => 'Reached a won stage', 'icon' => 'trophy', 'tone' => 'emerald'],
                    ['label' => 'Won revenue', 'value' => $inr($summary['value']), 'hint' => 'Sum of won deal values', 'icon' => 'indian-rupee', 'tone' => 'violet'],
                    ['label' => 'Win rate', 'value' => $pct($summary['rate']), 'hint' => 'Won ÷ tracked leads', 'icon' => 'target', 'tone' => 'amber'],
                    ['label' => 'Avg. won deal', 'value' => $summary['avg_value'] === null ? '—' : $inr($summary['avg_value']), 'hint' => $summary['sources'] . ' sources · ' . $summary['campaigns'] . ' campaigns', 'icon' => 'trending-up', 'tone' => 'gray'],
                ];
            @endphp
            @foreach ($cards as $card)
                <div class="card p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium text-gray-500">{{ $card['label'] }}</p>
                        <span class="rounded-lg bg-gray-100 p-1.5 text-gray-500"><x-icon :name="$card['icon']" class="h-4 w-4" /></span>
                    </div>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-gray-900">{{ $card['value'] }}</p>
                    <p class="mt-1 text-xs text-gray-400">{{ $card['hint'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- ============================================================
            TREND
        ============================================================ --}}
        <div class="card p-5">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Tracked leads over time</h3>
                    <p class="text-xs text-gray-500">{{ $trend['unit'] === 'day' ? 'Daily' : ($trend['unit'] === 'week' ? 'Weekly' : 'Monthly') }} · {{ $range['label'] }} · bars show leads, dark segment shows won</p>
                </div>
                @if (count($activeFilters) > 0)
                    <span class="text-xs text-gray-400">Current filters applied</span>
                @endif
            </div>
            @if (count($trend['points']) > 0)
                @php
                    $pointCount = count($trend['points']);
                    $labelEvery = $pointCount <= 14 ? 1 : (int) ceil($pointCount / 10);
                @endphp
                <div class="flex h-44 items-end {{ $pointCount > 40 ? 'gap-px' : 'gap-1' }}" aria-label="Tracked leads per {{ $trend['unit'] }}">
                    @foreach ($trend['points'] as $index => $point)
                        @php
                            $height = $point['leads'] > 0 ? max(4, (int) round($point['leads'] / $trend['max'] * 100)) : 2;
                            $wonShare = $point['leads'] > 0 ? $point['won'] / $point['leads'] : 0;
                        @endphp
                        <div class="group relative flex min-w-0 flex-1 flex-col items-center justify-end" style="height: 100%">
                            <div class="relative w-full overflow-hidden rounded-t-md bg-blue-100 transition-colors group-hover:bg-blue-200" style="height: {{ $height }}%">
                                <div class="absolute inset-x-0 bottom-0 bg-blue-600" style="height: {{ (int) round($wonShare * 100) }}%"></div>
                            </div>
                            <span class="pointer-events-none absolute -top-1 left-1/2 z-10 hidden -translate-x-1/2 -translate-y-full whitespace-nowrap rounded-lg bg-gray-900 px-2.5 py-1.5 text-[11px] text-white shadow-lg group-hover:block">
                                {{ $point['label'] }} · {{ $point['leads'] }} leads · {{ $point['won'] }} won · {{ $inr($point['value']) }}
                            </span>
                            @if ($index % $labelEvery === 0)
                                <span class="mt-1 hidden truncate text-[10px] text-gray-400 sm:block">{{ $point['label'] }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <p class="py-10 text-center text-sm text-gray-400">No tracked leads in this period.</p>
            @endif
        </div>

        {{-- ============================================================
            BREAKDOWNS
        ============================================================ --}}
        @if ($summary['leads'] === 0)
            <div class="card p-10 text-center">
                <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                    <x-icon name="target" class="h-6 w-6" />
                </div>
                <h3 class="text-base font-semibold text-gray-900">No UTM-tagged leads yet</h3>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-gray-500">
                    Add <code class="rounded bg-gray-100 px-1 py-0.5 text-xs">utm_source</code>, <code class="rounded bg-gray-100 px-1 py-0.5 text-xs">utm_medium</code> and
                    <code class="rounded bg-gray-100 px-1 py-0.5 text-xs">utm_campaign</code> to any link that brings visitors to your website or WhatsApp —
                    Meta ads, Google ads, WhatsApp broadcasts, QR codes. The moment a visitor becomes a lead, the parameters are stored on the lead and appear here.
                </p>
                <div class="mt-5 flex flex-wrap justify-center gap-2">
                    <a href="{{ route('whatsapp-click-links.index') }}" class="btn-primary btn-sm">Create a tracked WhatsApp link</a>
                    <a href="{{ route('leads.index') }}" class="btn-secondary btn-sm">Open leads</a>
                </div>
            </div>
        @else
            <div class="grid gap-6 lg:grid-cols-2">
                @php
                    $layout = [
                        ['source', ''],
                        ['medium', ''],
                        ['campaign', 'lg:col-span-2'],
                        ['content', ''],
                        ['term', ''],
                    ];
                @endphp
                @foreach ($layout as [$dimension, $span])
                        @php
                            $breakdown = $breakdowns[$dimension];
                        @endphp
                        <div class="card overflow-hidden {{ $span }}">
                            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">By {{ strtolower($breakdown['label']) }}</h3>
                                    <p class="text-xs text-gray-500">
                                        {{ count($breakdown['rows']) }} value{{ count($breakdown['rows']) === 1 ? '' : 's' }}
                                        · {{ $num($breakdown['total']) }} leads
                                        @if ($breakdown['total'] < $summary['leads'])
                                            · top 12 shown
                                        @endif
                                    </p>
                                </div>
                                @if ($breakdown['active'])
                                    <a href="{{ $toggleFilter($dimension, null) }}" class="text-xs font-semibold text-blue-700 hover:underline">Clear {{ $dimension }} filter</a>
                                @endif
                            </div>
                            @if (count($breakdown['rows']) === 0)
                                <p class="px-5 py-8 text-center text-sm text-gray-400">Nothing to show for the current filters.</p>
                            @else
                                <table class="min-w-full divide-y divide-gray-100 text-sm">
                                    <thead>
                                        <tr class="text-left text-xs uppercase tracking-wide text-gray-400">
                                            <th class="px-5 py-2 font-medium">Value</th>
                                            <th class="px-3 py-2 text-right font-medium">Leads</th>
                                            <th class="hidden px-3 py-2 text-right font-medium sm:table-cell">Won</th>
                                            <th class="hidden px-3 py-2 text-right font-medium md:table-cell">Revenue</th>
                                            <th class="px-3 py-2 text-right font-medium">Win rate</th>
                                            <th class="px-5 py-2 text-right font-medium"><span class="sr-only">Actions</span></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-50">
                                        @foreach ($breakdown['rows'] as $row)
                                            @php
                                                $isActive = ($breakdown['active'] ?? null) === $row['bucket'];
                                                $max = max(1, $breakdown['rows'][0]['leads']);
                                                $barWidth = (int) round($row['leads'] / $max * 100);
                                                $isNotSet = $row['bucket'] === '(not set)';
                                                $utmParams = [$breakdown['column'] => $row['bucket']];
                                            @endphp
                                            <tr class="{{ $isActive ? 'bg-blue-50/50' : 'hover:bg-gray-50/60' }}">
                                                <td class="px-5 py-3">
                                                    <div class="flex items-center gap-2">
                                                        <span class="truncate font-medium {{ $isNotSet ? 'text-gray-400 italic' : 'text-gray-800' }}" title="{{ $row['bucket'] }}">{{ $row['bucket'] }}</span>
                                                        @if ($isActive)
                                                            <span class="rounded-full bg-blue-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">filter</span>
                                                        @endif
                                                    </div>
                                                    <div class="mt-1 h-1 w-full max-w-[10rem] overflow-hidden rounded-full bg-gray-100">
                                                        <div class="h-full rounded-full bg-blue-500/70" style="width: {{ $barWidth }}%"></div>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-3 text-right">
                                                    <a href="{{ $leadsLink($utmParams) }}" class="font-semibold text-gray-900 hover:text-blue-700">{{ $num($row['leads']) }}</a>
                                                </td>
                                                <td class="hidden px-3 py-3 text-right text-gray-600 sm:table-cell">{{ $num($row['won']) }}</td>
                                                <td class="hidden px-3 py-3 text-right text-gray-600 md:table-cell">{{ $row['value'] > 0 ? $inr($row['value']) : '—' }}</td>
                                                <td class="px-3 py-3 text-right">
                                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ ($winRate($row) ?? 0) >= 20 ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">{{ $pct($winRate($row)) }}</span>
                                                </td>
                                                <td class="px-5 py-3 text-right">
                                                    <div class="inline-flex items-center gap-1">
                                                        @if (! $isNotSet)
                                                            <a href="{{ $toggleFilter($dimension, $row['bucket']) }}" class="rounded-lg p-1.5 text-gray-400 hover:bg-blue-50 hover:text-blue-700" title="Filter report by this value" aria-label="Filter by {{ $row['bucket'] }}">
                                                                <x-icon name="eye" class="h-4 w-4" />
                                                            </a>
                                                        @endif
                                                        <a href="{{ $leadsLink($utmParams) }}" class="rounded-lg p-1.5 text-gray-400 hover:bg-blue-50 hover:text-blue-700" title="View these leads" aria-label="View leads for {{ $row['bucket'] }}">
                                                            <x-icon name="arrow-right" class="h-4 w-4" />
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                @endforeach
            </div>

            {{-- ============================================================
                WHATSAPP LINK CLICKS (pre-lead)
            ============================================================ --}}
            @if (count($clickCampaigns) > 0)
                <div class="card overflow-hidden">
                    <div class="border-b border-gray-100 px-5 py-4">
                        <h3 class="text-sm font-semibold text-gray-900">Tracked WhatsApp link clicks by campaign</h3>
                        <p class="text-xs text-gray-500">Clicks on your <code class="rounded bg-gray-100 px-1 py-0.5 text-xs">wa.me</code> links with UTM tags, before the visitor becomes a lead. “Captured” = click matched to a saved lead.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-gray-400">
                                    <th class="px-5 py-2 font-medium">Campaign</th>
                                    <th class="px-3 py-2 font-medium">Source</th>
                                    <th class="px-3 py-2 font-medium">Medium</th>
                                    <th class="px-3 py-2 text-right font-medium">Clicks</th>
                                    <th class="px-3 py-2 text-right font-medium">Captured leads</th>
                                    <th class="px-5 py-2 text-right font-medium">Capture rate</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @foreach ($clickCampaigns as $click)
                                    <tr class="hover:bg-gray-50/60">
                                        <td class="px-5 py-3 font-medium text-gray-800">{{ $click['campaign'] }}</td>
                                        <td class="px-3 py-3 text-gray-600">{{ $click['source'] }}</td>
                                        <td class="px-3 py-3 text-gray-600">{{ $click['medium'] }}</td>
                                        <td class="px-3 py-3 text-right font-semibold text-gray-900">{{ $num($click['clicks']) }}</td>
                                        <td class="px-3 py-3 text-right text-gray-600">{{ $num($click['captured']) }}</td>
                                        <td class="px-5 py-3 text-right">{{ $pct($click['clicks'] > 0 ? round($click['captured'] / $click['clicks'] * 100, 1) : null) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endif
    </div>
</x-app-layout>
