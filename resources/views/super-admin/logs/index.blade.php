<x-super-admin-layout>
    <x-slot:title>System Logs</x-slot:title>

    <!-- Filters -->
    <div class="bg-gray-800 border border-gray-700 rounded-xl p-4 mb-6">
        <form method="GET" action="{{ route('super.logs.index') }}" class="flex flex-wrap gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input type="text" name="search" value="{{ request('search') }}"
                       class="w-full pl-10 pr-4 py-2 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400 text-sm"
                       placeholder="Search logs...">
            </div>
            <select name="action" class="px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                <option value="">All Actions</option>
                @foreach($actionTypes as $action)
                    <option value="{{ $action }}" {{ request('action') === $action ? 'selected' : '' }}>{{ $action }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-sm font-medium">Filter</button>
            <a href="{{ route('super.logs.index') }}" class="px-4 py-2 bg-gray-700 text-gray-300 rounded-xl text-sm">Clear</a>
        </form>
    </div>

    <!-- Logs Table -->
    <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-700">
                    <tr>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Time</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Admin</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Action</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Description</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/50">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-700/30">
                            <td class="py-3 px-4 text-gray-500 text-xs whitespace-nowrap">
                                {{ $log->created_at->format('d M Y') }}<br>{{ $log->created_at->format('h:i:s A') }}
                            </td>
                            <td class="py-3 px-4 text-gray-300 text-xs">{{ $log->admin?->name ?? 'System' }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 text-xs rounded bg-gray-700 text-gray-300 font-mono">{{ $log->action }}</span>
                            </td>
                            <td class="py-3 px-4 text-gray-400 text-xs max-w-md truncate">{{ $log->description }}</td>
                            <td class="py-3 px-4 text-gray-500 text-xs font-mono">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-gray-500">No logs found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="p-4 border-t border-gray-700">{{ $logs->links() }}</div>
        @endif
    </div>
</x-super-admin-layout>