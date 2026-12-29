<x-app-layout>
    <x-slot:title>Follow-ups</x-slot:title>

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-gray-800"><x-icon name="calendar" class="h-4 w-4 inline" /> Follow-ups</h2>
            <p class="text-gray-500 text-sm">Manage your scheduled follow-ups</p>
        </div>
        @if (auth()->user()->canAccessModule('follow-ups') && in_array(auth()->user()->role, ['admin', 'manager'], true))
            <a href="{{ route('follow-ups.sequences.index') }}" class="btn-secondary btn-sm"><x-icon name="workflow" class="h-4 w-4 inline" /> Smart sequences</a>
        @endif
    </div>

    <!-- Filter Tabs -->
    <div class="flex flex-col md:flex-row md:items-center gap-3 mb-6">
        <div class="flex gap-2 overflow-x-auto">
            @foreach(['today' => ['calendar', 'Today'], 'upcoming' => ['clock', 'Upcoming'], 'overdue' => ['alert-triangle', 'Overdue'], 'completed' => ['check-circle', 'Completed']] as $key => [$tabIcon, $label])
                <a href="{{ route('follow-ups.index', ['filter' => $key]) }}"
                   class="px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors
                          {{ $filter === $key ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200' }}">
                    <x-icon :name="$tabIcon" class="h-4 w-4 inline" /> {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('follow-ups.index') }}" class="flex items-center gap-2 md:ml-auto">
            @php($rangeClass = $filter === 'range' ? 'border-blue-500 ring-1 ring-blue-500' : '')
            <input type="date" name="date_from" value="{{ $dateFrom?->format('Y-m-d') }}" title="From"
                   class="input-field text-sm py-2 {{ $rangeClass }}">
            <span class="text-xs text-gray-400">to</span>
            <input type="date" name="date_to" value="{{ $dateTo?->format('Y-m-d') }}" title="To"
                   class="input-field text-sm py-2 {{ $rangeClass }}">
            <button type="submit" class="btn-sm bg-blue-600 text-white hover:bg-blue-700 rounded-lg px-3 py-2 text-xs font-medium">
                Go
            </button>
            @if($filter === 'range')
                <a href="{{ route('follow-ups.index') }}" class="text-xs text-gray-500 hover:text-gray-700">Clear</a>
            @endif
        </form>
    </div>

    @php($rangeLabel = $dateFrom && $dateTo
        ? ($dateFrom->isSameDay($dateTo) ? $dateFrom->format('d M Y') : $dateFrom->format('d M Y') . ' – ' . $dateTo->format('d M Y'))
        : ($dateFrom ? 'from ' . $dateFrom->format('d M Y') : ($dateTo ? 'up to ' . $dateTo->format('d M Y') : '')))
    @if($filter === 'range')
        <p class="text-sm text-gray-500 mb-4">
            Showing follow-ups <span class="font-medium text-gray-700">{{ $rangeLabel }}</span>
        </p>
    @endif

    <!-- Follow-ups List -->
    @php
        [$emptyIcon, $emptyTitle] = match($filter) {
            'overdue' => ['sparkles', 'No overdue follow-ups'],
            'completed' => ['inbox', 'No completed follow-ups yet'],
            'today' => ['calendar', 'No follow-ups for today'],
            'range' => ['calendar', 'No follow-ups ' . $rangeLabel],
            default => ['calendar', 'No upcoming follow-ups'],
        };
    @endphp
    <div class="space-y-3">
        @forelse($followUps as $followUp)
            <div class="card p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3
                        {{ $followUp->isOverdue() ? 'border-red-200 bg-red-50' : '' }}">
                <div class="flex items-center gap-4">
                    <span class="text-2xl">
                        <x-icon :name="match($followUp->type) { 'call' => 'phone', 'whatsapp' => 'message-circle', 'email' => 'mail', 'meeting' => 'user-check', default => 'file-text' }" class="h-6 w-6" />
                    </span>
                    <div>
                        <a href="{{ route('leads.show', $followUp->lead_id) }}" class="font-medium text-gray-800 hover:text-blue-600">
                            {{ $followUp->lead?->name }}
                        </a>
                        <p class="text-sm text-gray-500">
                            {{ ucfirst($followUp->type) }} •
                            {{ $followUp->scheduled_at->format('d M Y, h:i A') }}
                            <span class="{{ $followUp->isOverdue() ? 'text-red-500 font-medium' : 'text-gray-400' }}">
                                ({{ $followUp->scheduled_at->diffForHumans() }})
                            </span>
                        </p>
                        @if($followUp->notes)
                            <p class="text-xs text-gray-400 mt-0.5">{{ Str::limit($followUp->notes, 80) }}</p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2 ml-auto">
                    @if($followUp->isPending())
                        <form method="POST" action="{{ route('follow-ups.mark-done', $followUp) }}" class="inline">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn-sm bg-green-100 text-green-700 hover:bg-green-200 rounded-lg px-3 py-1.5 text-xs font-medium">
                                <x-icon name="check-circle" class="h-4 w-4 inline" /> Done
                            </button>
                        </form>

                        <div x-data="{ open: false }" class="relative">
                            <button @click="open = !open" class="btn-sm bg-gray-100 text-gray-700 hover:bg-gray-200 rounded-lg px-3 py-1.5 text-xs font-medium">
                                <x-icon name="sync" class="h-4 w-4 inline" /> Reschedule
                            </button>
                            <div x-show="open" @click.away="open = false" class="absolute right-0 mt-1 bg-white rounded-lg shadow-lg border p-3 z-10 w-64">
                                <form method="POST" action="{{ route('follow-ups.reschedule', $followUp) }}">
                                    @csrf @method('PATCH')
                                    <input type="datetime-local" name="scheduled_at" class="input-field text-sm mb-2" required
                                           min="{{ now()->format('Y-m-d\TH:i') }}">
                                    <button type="submit" class="btn-primary btn-sm w-full">Save</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <span class="badge badge-green">Completed</span>
                    @endif

                    @if($followUp->lead?->phone)
                        <a href="tel:{{ $followUp->lead->phone }}" class="text-blue-500 hover:text-blue-700" title="Call"><x-icon name="phone" class="h-4 w-4" /></a>
                        <a href="https://wa.me/91{{ $followUp->lead->phone }}" target="_blank" class="text-green-500 hover:text-green-700" title="WhatsApp"><x-icon name="message-circle" class="h-4 w-4" /></a>
                    @endif
                </div>
            </div>
        @empty
            <div class="card">
                <x-empty-state :icon="$emptyIcon" :title="$emptyTitle" />
            </div>
        @endforelse
    </div>

    @if($followUps->hasPages())
        <div class="mt-6">
            {{ $followUps->links() }}
        </div>
    @endif
</x-app-layout>