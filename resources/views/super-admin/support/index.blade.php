<x-super-admin-layout>
    <x-slot:title>Support Tickets</x-slot:title>

    <!-- Stats -->
    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="bg-gray-800 border border-gray-700 rounded-xl p-4">
            <p class="text-2xl font-bold text-blue-400">{{ $stats['open'] }}</p>
            <p class="text-sm text-gray-400">Open Tickets</p>
        </div>
        <div class="bg-gray-800 border border-gray-700 rounded-xl p-4">
            <p class="text-2xl font-bold text-purple-400">{{ $stats['in_progress'] }}</p>
            <p class="text-sm text-gray-400">In Progress</p>
        </div>
        <div class="bg-gray-800 border border-gray-700 rounded-xl p-4">
            <p class="text-2xl font-bold text-gray-400">{{ $stats['total_today'] }}</p>
            <p class="text-sm text-gray-400">Today</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-gray-800 border border-gray-700 rounded-xl p-4 mb-6">
        <form method="GET" action="{{ route('super.support.index') }}" class="flex flex-wrap gap-3">
            <select name="status" class="px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                <option value="">All Status</option>
                @foreach(['open', 'in_progress', 'waiting', 'resolved', 'closed'] as $s)
                    <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                @endforeach
            </select>
            <select name="priority" class="px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                <option value="">All Priority</option>
                @foreach(['urgent', 'high', 'medium', 'low'] as $p)
                    <option value="{{ $p }}" {{ request('priority') === $p ? 'selected' : '' }}>{{ ucfirst($p) }}</option>
                @endforeach
            </select>
            <select name="category" class="px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-300 text-sm">
                <option value="">All Categories</option>
                @foreach(['bug', 'feature_request', 'billing', 'integration', 'general'] as $c)
                    <option value="{{ $c }}" {{ request('category') === $c ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $c)) }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-sm font-medium">Filter</button>
            <a href="{{ route('super.support.index') }}" class="px-4 py-2 bg-gray-700 text-gray-300 rounded-xl text-sm">Clear</a>
        </form>
    </div>

    <!-- Tickets -->
    <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-700">
                    <tr>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Ticket</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Organization</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Status</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Priority</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Category</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Assigned</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Created</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/50">
                    @forelse($tickets as $ticket)
                        <tr class="hover:bg-gray-700/30">
                            <td class="py-3 px-4">
                                <a href="{{ route('super.support.show', $ticket) }}" class="hover:text-blue-400">
                                    <p class="font-medium text-gray-200">{{ $ticket->subject }}</p>
                                    <p class="text-xs text-gray-500">{{ $ticket->ticket_number }}</p>
                                </a>
                            </td>
                            <td class="py-3 px-4 text-gray-300">{{ $ticket->organization?->name }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 text-xs rounded-full {{ match($ticket->status) {
                                    'open' => 'bg-blue-900/50 text-blue-300',
                                    'in_progress' => 'bg-purple-900/50 text-purple-300',
                                    'waiting' => 'bg-yellow-900/50 text-yellow-300',
                                    'resolved' => 'bg-green-900/50 text-green-300',
                                    'closed' => 'bg-gray-700 text-gray-400',
                                    default => 'bg-gray-700 text-gray-400',
                                } }}">
                                    {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 text-xs rounded-full {{ match($ticket->priority) {
                                    'urgent' => 'bg-red-900/50 text-red-300',
                                    'high' => 'bg-orange-900/50 text-orange-300',
                                    'medium' => 'bg-blue-900/50 text-blue-300',
                                    'low' => 'bg-gray-700 text-gray-400',
                                    default => 'bg-gray-700 text-gray-400',
                                } }}">
                                    {{ ucfirst($ticket->priority) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-400 text-xs capitalize">{{ str_replace('_', ' ', $ticket->category) }}</td>
                            <td class="py-3 px-4 text-gray-400 text-xs">{{ $ticket->assignedAdmin?->name ?? '—' }}</td>
                            <td class="py-3 px-4 text-gray-500 text-xs">{{ $ticket->created_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-gray-500">No tickets found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tickets->hasPages())
            <div class="p-4 border-t border-gray-700">{{ $tickets->links() }}</div>
        @endif
    </div>
</x-super-admin-layout>