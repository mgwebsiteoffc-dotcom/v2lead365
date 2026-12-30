<x-app-layout>
    <x-slot:title>Meetings &amp; reminders</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Meetings & reminders',
        'subtitle' => 'Client meetings and check-ins. They appear in your Calendar, and every meeting can carry a reminder note.',
        'icon' => 'clock',
        'actionUrl' => route('meetings.create'),
        'actionLabel' => 'Schedule meeting',
        'actionIcon' => 'calendar-check',
    ])

    <h3 class="mb-2 text-sm font-semibold uppercase tracking-wide text-gray-500">Upcoming</h3>
    <div class="card mb-8 overflow-hidden">
        <ul class="divide-y divide-gray-50">
            @forelse ($upcoming as $meeting)
                <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <a href="{{ route('meetings.edit', $meeting) }}" class="font-medium text-gray-800 hover:text-blue-700">{{ $meeting->title }}</a>
                        <p class="mt-0.5 text-xs text-gray-500">
                            <x-icon name="calendar" class="-mt-0.5 mr-1 inline h-3.5 w-3.5" />{{ $meeting->starts_at->format('D, d M Y · g:i A') }}{{ $meeting->ends_at ? ' – ' . $meeting->ends_at->format('g:i A') : '' }}
                            @if ($meeting->contact_name) · with {{ $meeting->contact_name }}@endif
                            @if ($meeting->location) · {{ $meeting->location }}@endif
                            @if ($meeting->lead_id) · <span class="align-middle">@include('partials.lead-link', ['lead' => $meeting->lead, 'class' => 'text-xs'])</span>@endif
                        </p>
                    </div>
                    <div class="flex items-center gap-3 text-xs">
                        @if ($meeting->contact_phone)
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $meeting->contact_phone) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-medium text-emerald-600 hover:text-emerald-700"><x-icon name="whatsapp" class="h-3.5 w-3.5" /> WhatsApp</a>
                        @endif
                        <form method="POST" action="{{ route('meetings.status', $meeting) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="done">
                            <button type="submit" class="rounded-lg border border-gray-200 px-2.5 py-1 font-medium text-gray-700 hover:bg-gray-50">Mark done</button>
                        </form>
                        <form method="POST" action="{{ route('meetings.status', $meeting) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="cancelled">
                            <button type="submit" class="text-gray-400 hover:text-red-600">Cancel</button>
                        </form>
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-sm text-gray-500">No upcoming meetings. <a href="{{ route('meetings.create') }}" class="font-medium text-blue-600 hover:underline">Schedule one</a>.</li>
            @endforelse
        </ul>
    </div>

    <h3 class="mb-2 text-sm font-semibold uppercase tracking-wide text-gray-500">Past</h3>
    <div class="card overflow-hidden">
        <ul class="divide-y divide-gray-50">
            @forelse ($past as $meeting)
                <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-700">{{ $meeting->title }}</p>
                        <p class="text-xs text-gray-500">{{ $meeting->starts_at->format('d M Y · g:i A') }}@if ($meeting->contact_name) · {{ $meeting->contact_name }}@endif @if ($meeting->lead_id)· @include('partials.lead-link', ['lead' => $meeting->lead, 'class' => 'text-xs'])@endif</p>
                    </div>
                    <span class="badge {{ $meeting->status === 'done' ? 'badge-green' : ($meeting->status === 'cancelled' ? 'badge-gray' : 'badge-blue') }}">{{ $statuses[$meeting->status] ?? $meeting->status }}</span>
                </li>
            @empty
                <li class="p-6 text-center text-sm text-gray-500">No past meetings.</li>
            @endforelse
        </ul>
    </div>
</x-app-layout>
