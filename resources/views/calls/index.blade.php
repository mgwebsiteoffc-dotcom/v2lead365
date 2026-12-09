<x-app-layout>
    <x-slot:title>Call Tracking</x-slot:title>

    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-gray-800"><x-icon name="phone" class="h-4 w-4 inline" /> Call Tracking</h2>
            <p class="text-gray-500 text-sm">Track and log all your calls in one place</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('calls.tracking-numbers') }}" class="btn-secondary btn-sm text-xs"><x-icon name="hash" class="h-4 w-4 inline" /> Tracking Numbers</a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="card p-4">
            <p class="text-2xl font-bold text-gray-800">{{ $stats['total'] }}</p>
            <p class="text-sm text-gray-500">Total Calls</p>
            <div class="flex items-center gap-2 mt-1 text-xs text-gray-400">
                <span><x-icon name="upload" class="h-4 w-4 inline" /> {{ $stats['outbound'] }} out</span>
                <span><x-icon name="phone" class="h-4 w-4 inline" /> {{ $stats['inbound'] }} in</span>
            </div>
        </div>
        <div class="card p-4">
            <p class="text-2xl font-bold text-green-600">{{ $stats['completed'] }}</p>
            <p class="text-sm text-gray-500">Connected</p>
            <p class="text-xs text-gray-400 mt-1">{{ $stats['connection_rate'] }}% connection rate</p>
        </div>
        <div class="card p-4">
            <p class="text-2xl font-bold text-red-500">{{ $stats['missed'] }}</p>
            <p class="text-sm text-gray-500">Missed/Busy</p>
        </div>
        <div class="card p-4">
            <p class="text-2xl font-bold text-blue-600">{{ $stats['avg_duration_formatted'] }}</p>
            <p class="text-sm text-gray-500">Avg Duration</p>
            <p class="text-xs text-gray-400 mt-1">Total: {{ $stats['total_duration_formatted'] }}</p>
        </div>
    </div>

    <!-- Provider Setup Info -->
    @if($callLogs->isEmpty())
        <div class="card p-6 mb-6 bg-blue-50 border-blue-100">
            <h3 class="font-semibold text-blue-800 mb-3"><x-icon name="phone" class="h-4 w-4 inline" /> Setup Call Tracking</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div class="bg-white rounded-xl p-4">
                    <h4 class="font-semibold text-gray-800 mb-2">Manual Call Logging</h4>
                    <p class="text-xs text-gray-500 mb-2">Log calls manually from any lead's detail page</p>
                    <span class="badge badge-green text-xs">No setup needed</span>
                </div>
                <div class="bg-white rounded-xl p-4">
                    <h4 class="font-semibold text-gray-800 mb-2">Exotel / Knowlarity</h4>
                    <p class="text-xs text-gray-500 mb-2">Auto-log calls via webhook</p>
                    <div class="text-xs font-mono bg-gray-50 p-1.5 rounded">POST /webhook/calls/exotel</div>
                </div>
                <div class="bg-white rounded-xl p-4">
                    <h4 class="font-semibold text-gray-800 mb-2">Mcube / Others</h4>
                    <p class="text-xs text-gray-500 mb-2">Universal webhook endpoint</p>
                    <div class="text-xs font-mono bg-gray-50 p-1.5 rounded">POST /webhook/calls/generic</div>
                </div>
            </div>
        </div>
    @endif

    <!-- Agent Stats -->
    @if(!empty($stats['agent_stats']))
        <div class="card p-5 mb-6">
            <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="users" class="h-4 w-4 inline" /> Agent Performance (This Month)</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left py-2 text-gray-500">Agent</th>
                            <th class="text-right py-2 text-gray-500">Calls</th>
                            <th class="text-right py-2 text-gray-500">Avg Duration</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stats['agent_stats'] as $agent)
                            <tr class="border-b border-gray-50">
                                <td class="py-2 font-medium text-gray-700">{{ $agent['user'] }}</td>
                                <td class="py-2 text-right text-gray-600">{{ $agent['calls'] }}</td>
                                <td class="py-2 text-right text-gray-600">
                                    @php
                                        $mins = intdiv($agent['avg_duration'], 60);
                                        $secs = $agent['avg_duration'] % 60;
                                    @endphp
                                    {{ $mins }}:{{ str_pad($secs, 2, '0', STR_PAD_LEFT) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Filters -->
    <div class="card p-4 mb-4">
        <form method="GET" action="{{ route('calls.index') }}" class="flex flex-wrap gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="input-field flex-1 min-w-[200px] text-sm py-2" placeholder=" Search by name or number...">
            <select name="status" class="input-field text-sm py-2 w-36">
                <option value="">All Status</option>
                @foreach(['completed' => '<x-icon name="check-circle" class="h-4 w-4 inline" /> Connected', 'no_answer' => '<x-icon name="phone-off" class="h-4 w-4 inline" /> No Answer', 'busy' => '<x-icon name="circle" class="h-4 w-4 inline" /> Busy', 'failed' => '<x-icon name="x-circle" class="h-4 w-4 inline" /> Failed', 'canceled' => '<x-icon name="ban" class="h-4 w-4 inline" /> Canceled'] as $val => $label)
                    <option value="{{ $val }}" {{ request('status') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <select name="direction" class="input-field text-sm py-2 w-32">
                <option value="">All</option>
                <option value="outbound" {{ request('direction') === 'outbound' ? 'selected' : '' }}> Outbound</option>
                <option value="inbound" {{ request('direction') === 'inbound' ? 'selected' : '' }}> Inbound</option>
            </select>
            <select name="user_id" class="input-field text-sm py-2 w-36">
                <option value="">All Agents</option>
                @foreach($teamMembers as $member)
                    <option value="{{ $member->id }}" {{ request('user_id') == $member->id ? 'selected' : '' }}>{{ $member->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary btn-sm">Filter</button>
            <a href="{{ route('calls.index') }}" class="btn-secondary btn-sm">Clear</a>
        </form>
    </div>

    <!-- Call Logs Table -->
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="py-3 px-4 text-left font-medium text-gray-600">Lead</th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600 hidden md:table-cell">Number</th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600">Status</th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600 hidden lg:table-cell">Duration</th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600 hidden lg:table-cell">Agent</th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600 hidden md:table-cell">Provider</th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600 hidden xl:table-cell">Notes</th>
                        <th class="py-3 px-4 text-left font-medium text-gray-600">Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($callLogs as $log)
                        <tr class="border-b border-gray-50 hover:bg-gray-50 transition-colors">
                            <td class="py-3 px-4">
                                @if($log->lead)
                                    <a href="{{ route('leads.show', $log->lead) }}" class="font-medium text-gray-800 hover:text-blue-600">
                                        {{ $log->lead->name }}
                                    </a>
                                @else
                                    <span class="text-gray-400 text-xs">Unknown</span>
                                @endif
                                <p class="text-xs text-gray-400">{{ $log->direction_icon }} {{ ucfirst($log->direction) }}</p>
                            </td>
                            <td class="py-3 px-4 text-gray-600 hidden md:table-cell">
                                {{ $log->direction === 'inbound' ? $log->from_number : $log->to_number }}
                            </td>
                            <td class="py-3 px-4">
                                @php $color = $log->status_color; @endphp
                                <span class="badge badge-{{ $color }} text-xs">
                                    <x-icon :name="$log->status_icon" class="h-4 w-4 inline" /> {{ ucfirst(str_replace('_', ' ', $log->status)) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-600 hidden lg:table-cell">
                                {{ $log->formatted_duration }}
                            </td>
                            <td class="py-3 px-4 hidden lg:table-cell">
                                @if($log->user)
                                    <div class="flex items-center gap-1">
                                        <img src="{{ $log->user->avatar_url }}" class="w-5 h-5 rounded-full" alt="">
                                        <span class="text-xs text-gray-600">{{ $log->user->name }}</span>
                                    </div>
                                @else
                                    <span class="text-gray-300 text-xs">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 hidden md:table-cell">
                                <span class="badge badge-gray text-xs capitalize">{{ $log->provider }}</span>
                                @if($log->recording_url)
                                    <a href="{{ $log->recording_url }}" target="_blank" class="ml-1 text-blue-500 hover:text-blue-700 text-xs">
                                        <x-icon name="mic" class="h-4 w-4 inline" />
                                    </a>
                                @endif
                            </td>
                            <td class="py-3 px-4 hidden xl:table-cell">
                                @if($log->notes)
                                    <span class="text-xs text-gray-500 max-w-xs truncate block">{{ $log->notes }}</span>
                                @else
                                    <span class="text-gray-200 text-xs">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-gray-400 text-xs whitespace-nowrap">
                                {{ $log->created_at->diffForHumans() }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-16 text-center">
                                <div class="text-4xl mb-3"><x-icon name="phone" class="h-10 w-10" /></div>
                                <p class="text-gray-500 font-medium">No call logs yet</p>
                                <p class="text-gray-400 text-sm mt-1">Log calls manually from lead detail pages or set up a call provider webhook</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($callLogs->hasPages())
            <div class="px-4 py-3 border-t border-gray-100">
                {{ $callLogs->links() }}
            </div>
        @endif
    </div>

    <!-- Webhook URLs Info -->
    <div class="card p-6 mt-6">
        <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="link" class="h-4 w-4 inline" /> Webhook Endpoints</h3>
        <div class="space-y-3">
            @foreach([
                ['Exotel', route('calls.webhook.exotel'), 'Popular in India (₹1-3/min)'],
                ['Knowlarity', route('calls.webhook.knowlarity'), 'Enterprise grade, CRM integrations'],
                ['Mcube', route('calls.webhook.mcube'), 'Affordable Indian provider'],
                ['Generic/Universal', route('calls.webhook.generic'), 'Works with any call provider'],
            ] as [$name, $url, $desc])
                <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg" x-data="{ copied: false }">
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-700">{{ $name }}</p>
                        <p class="text-xs text-gray-400">{{ $desc }}</p>
                        <code class="text-xs font-mono text-gray-600" id="url-{{ Str::slug($name) }}">{{ $url }}</code>
                    </div>
                    <button @click="navigator.clipboard.writeText('{{ $url }}'); copied = true; setTimeout(() => copied = false, 2000)"
                            class="btn-secondary btn-sm text-xs whitespace-nowrap">
                        <span x-show="!copied">Copy URL</span>
                        <span x-show="copied"><x-icon name="check-circle" class="h-4 w-4 inline" /> Copied</span>
                    </button>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>