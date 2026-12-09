<x-app-layout>
    <x-slot:title>Support</x-slot:title>

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-gray-800"><x-icon name="ticket" class="h-4 w-4 inline" /> Support</h2>
            <p class="text-gray-500 text-sm">Raise a ticket and track replies from our team</p>
        </div>
        <a href="{{ route('support.create') }}" class="btn-primary btn-sm inline-flex items-center gap-1.5 self-start">
            <span class="text-base leading-none">＋</span> New Ticket
        </a>
    </div>

    <div class="grid grid-cols-2 gap-4 mb-6 max-w-sm">
        <div class="card p-4">
            <p class="text-2xl font-bold text-blue-600">{{ $stats['open'] }}</p>
            <p class="text-sm text-gray-500">Open</p>
        </div>
        <div class="card p-4">
            <p class="text-2xl font-bold text-gray-500">{{ $stats['resolved'] }}</p>
            <p class="text-sm text-gray-500">Resolved</p>
        </div>
    </div>

    <div class="flex gap-2 overflow-x-auto mb-4">
        @php $active = request('status'); @endphp
        <a href="{{ route('support.index') }}"
           class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ !$active ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' }}">All</a>
        @foreach(['open' => 'Open', 'in_progress' => 'In Progress', 'waiting' => 'Waiting', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $key => $label)
            <a href="{{ route('support.index', ['status' => $key]) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap {{ $active === $key ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card divide-y divide-gray-100">
        @forelse($tickets as $ticket)
            <a href="{{ route('support.show', $ticket) }}" class="flex items-start gap-4 p-4 hover:bg-gray-50 transition-colors">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <p class="font-medium text-gray-800 truncate">{{ $ticket->subject }}</p>
                        <span class="badge {{ $ticket->status_badge }}">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span>
                        <span class="badge {{ $ticket->priority_badge }}">{{ ucfirst($ticket->priority) }}</span>
                    </div>
                    <p class="text-xs text-gray-400 mt-1">
                        {{ $ticket->ticket_number }} · {{ ucfirst(str_replace('_', ' ', $ticket->category)) }}
                        · opened {{ $ticket->created_at->diffForHumans() }}
                        @if($ticket->replies_count > 0) · {{ $ticket->replies_count }} {{ \Illuminate\Support\Str::plural('reply', $ticket->replies_count) }} @endif
                    </p>
                </div>
                <span class="text-gray-300 text-lg leading-none mt-0.5">›</span>
            </a>
        @empty
            <div class="p-12 text-center text-gray-400 text-sm">
                <p class="mb-3">No tickets yet.</p>
                <a href="{{ route('support.create') }}" class="btn-primary btn-sm inline-block">Open your first ticket</a>
            </div>
        @endforelse
    </div>

    @if($tickets->hasPages())
        <div class="mt-4">{{ $tickets->links() }}</div>
    @endif
</x-app-layout>
