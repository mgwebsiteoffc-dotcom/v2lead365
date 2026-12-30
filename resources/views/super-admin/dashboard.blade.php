<x-super-admin-layout>
    <x-slot:title>Dashboard</x-slot:title>

    <!-- Platform Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach([
            ['label' => 'Organizations', 'value' => $stats['organizations']['total'], 'sub' => '+' . $stats['organizations']['this_month'] . ' this month', 'color' => 'blue'],
            ['label' => 'Total Leads', 'value' => number_format($stats['leads']['total']), 'sub' => '+' . number_format($stats['leads']['this_month']) . ' this month', 'color' => 'green'],
            ['label' => 'MRR', 'value' => '₹' . number_format($stats['revenue']['mrr']), 'sub' => '₹' . number_format($stats['revenue']['this_month']) . ' this month', 'color' => 'purple'],
            ['label' => 'Active Subs', 'value' => $stats['subscriptions']['active'], 'sub' => $stats['subscriptions']['churn_rate'] . '% churn rate', 'color' => 'orange'],
        ] as $card)
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <p class="text-3xl font-bold text-{{ $card['color'] }}-400">{{ $card['value'] }}</p>
                <p class="text-sm text-gray-400 mt-1">{{ $card['label'] }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ $card['sub'] }}</p>
            </div>
        @endforeach
    </div>

    <!-- Plan Distribution + Revenue -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Plan Distribution -->
        <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
            <h3 class="font-semibold text-white mb-4"><x-icon name="chart" class="h-4 w-4 inline" /> Plan Distribution</h3>
            <div class="space-y-3">
                @php $totalOrgs = max(1, array_sum($stats['plans'])); @endphp
                @php $barColors = ['bg-gray-500', 'bg-blue-500', 'bg-purple-500', 'bg-orange-500', 'bg-green-500', 'bg-pink-500']; @endphp
                @foreach(array_keys($stats['plans']) as $i => $plan)
                    @php $count = $stats['plans'][$plan] ?? 0; $pct = round(($count / $totalOrgs) * 100); @endphp
                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <span class="text-sm text-gray-300 capitalize">{{ $plan }}</span>
                            <span class="text-sm font-medium text-gray-200">{{ $count }} ({{ $pct }}%)</span>
                        </div>
                        <div class="w-full bg-gray-700 rounded-full h-2">
                            <div class="h-2 rounded-full {{ $barColors[$i % count($barColors)] }}" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
            <h3 class="font-semibold text-white mb-4"><x-icon name="chart" class="h-4 w-4 inline" /> Quick Stats</h3>
            <div class="grid grid-cols-2 gap-3">
                <div class="bg-gray-700/50 rounded-lg p-3">
                    <p class="text-xl font-bold text-white">{{ $stats['users']['total'] }}</p>
                    <p class="text-xs text-gray-400">Total Users</p>
                </div>
                <div class="bg-gray-700/50 rounded-lg p-3">
                    <p class="text-xl font-bold text-white">{{ number_format($stats['leads']['today']) }}</p>
                    <p class="text-xs text-gray-400">Leads Today</p>
                </div>
                <div class="bg-gray-700/50 rounded-lg p-3">
                    <p class="text-xl font-bold text-white">₹{{ number_format($stats['revenue']['total']) }}</p>
                    <p class="text-xs text-gray-400">Total Revenue</p>
                </div>
                <div class="bg-gray-700/50 rounded-lg p-3">
                    <p class="text-xl font-bold text-white">{{ $openTickets }}</p>
                    <p class="text-xs text-gray-400">Open Tickets</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Top Organizations -->
        <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-white"><x-icon name="badge-check" class="h-4 w-4 inline" /> Top Organizations</h3>
                <a href="{{ route('super.organizations.index') }}" class="text-xs text-blue-400 hover:underline">View All</a>
            </div>
            <div class="space-y-2">
                @foreach($topOrgs as $org)
                    <a href="{{ route('super.organizations.show', $org) }}"
                       class="flex items-center justify-between p-2.5 bg-gray-700/30 rounded-lg hover:bg-gray-700/60 transition-colors">
                        <div>
                            <p class="text-sm font-medium text-gray-200">{{ $org->name }}</p>
                            <p class="text-xs text-gray-500">{{ $org->city ?? '—' }} • {{ ucfirst($org->plan) }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-bold text-blue-400">{{ number_format($org->leads_count) }}</p>
                            <p class="text-xs text-gray-500">leads</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
            <h3 class="font-semibold text-white mb-4"><x-icon name="clock" class="h-4 w-4 inline" /> Recent Activity</h3>
            <div class="space-y-3 max-h-96 overflow-y-auto">
                @foreach($recentActivities as $activity)
                    <div class="flex items-start gap-3 text-sm">
                        <span class="mt-0.5 text-gray-400">
                            {{-- Icon name resolved here and rendered as a real component —
                                 a Blade string inside {{ }} would be escaped and printed as text. --}}
                            <x-icon :name="match($activity['type']) {
                                'org_created' => 'building',
                                'payment' => 'credit-card',
                                'subscription' => 'package',
                                default => 'pin',
                            }" class="h-4 w-4 inline" />
                        </span>
                        <div class="flex-1">
                            @switch($activity['type'])
                                @case('org_created')
                                    <p class="text-gray-300">New organization: <strong>{{ $activity['data']->name }}</strong></p>
                                    <p class="text-xs text-gray-500">{{ $activity['data']->industry }} • {{ $activity['data']->city }}</p>
                                    @break
                                @case('payment')
                                    <p class="text-gray-300">Payment: ₹{{ number_format($activity['data']->amount) }} from <strong>{{ $activity['data']->organization?->name }}</strong></p>
                                    @break
                                @case('subscription')
                                    <p class="text-gray-300">Subscription: <strong>{{ $activity['data']->organization?->name }}</strong> → {{ $activity['data']->plan?->name }}</p>
                                    @break
                            @endswitch
                            <p class="text-xs text-gray-500">{{ $activity['time']->diffForHumans() }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Recent System Logs -->
    <div class="bg-gray-800 border border-gray-700 rounded-xl p-5 mt-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-white"><x-icon name="file-text" class="h-4 w-4 inline" /> System Logs</h3>
            <a href="{{ route('super.logs.index') }}" class="text-xs text-blue-400 hover:underline">View All</a>
        </div>
        <div class="space-y-2">
            @foreach($recentLogs as $log)
                <div class="flex items-center gap-3 p-2 bg-gray-700/30 rounded-lg text-sm">
                    <span class="text-xs font-mono bg-gray-700 text-gray-400 px-2 py-0.5 rounded">{{ $log->action }}</span>
                    <span class="text-gray-300 flex-1 truncate">{{ $log->description }}</span>
                    <span class="text-xs text-gray-500 whitespace-nowrap">{{ $log->created_at->diffForHumans() }}</span>
                </div>
            @endforeach
        </div>
    </div>
</x-super-admin-layout>