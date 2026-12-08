<x-app-layout>
    <x-slot:title>Calendar</x-slot:title>

    @php
        $toneClasses = ['emerald' => 'bg-emerald-100 text-emerald-800', 'red' => 'bg-red-100 text-red-700', 'blue' => 'bg-blue-100 text-blue-800', 'violet' => 'bg-violet-100 text-violet-800', 'amber' => 'bg-amber-100 text-amber-800'];
        $typeLabels = ['task' => 'Task', 'meeting' => 'Meeting', 'follow_up' => 'Follow-up'];
    @endphp

    @include('modules.partials.header', [
        'title' => 'Calendar',
        'subtitle' => $totalEvents . ' event(s) this month — task deadlines, meetings and follow-ups in one place.',
        'icon' => 'calendar',
    ])

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-3">
            <a href="{{ route('calendar.index', ['m' => $prev]) }}" class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-sm text-gray-600 hover:bg-gray-50"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Previous</a>
            <p class="text-lg font-bold text-gray-900">{{ $month->format('F Y') }}</p>
            <div class="flex items-center gap-2">
                <a href="{{ route('calendar.index') }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50">Today</a>
                <a href="{{ route('calendar.index', ['m' => $next]) }}" class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-sm text-gray-600 hover:bg-gray-50">Next <x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
        </div>
        <div class="grid grid-cols-7 border-b border-gray-100 text-center text-[11px] font-semibold uppercase tracking-wide text-gray-500">
            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day)<div class="px-1 py-2">{{ $day }}</div>@endforeach
        </div>
        @foreach ($weeks as $week)
            <div class="grid grid-cols-7 border-b border-gray-100 last:border-b-0">
                @foreach ($week as $day)
                    <div class="min-h-[96px] border-r border-gray-100 p-1.5 last:border-r-0 {{ $day['inMonth'] ? 'bg-white' : 'bg-gray-50/70' }}">
                        <p class="mb-1 flex items-center justify-between text-xs">
                            <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full px-1 {{ $day['today'] ? 'bg-blue-600 font-semibold text-white' : 'text-gray-600' }}">{{ $day['date']->day }}</span>
                            @if ($day['inMonth'] && $day['date']->isWeekday() && $day['date']->month === $month->month && auth()->user()->isManager())
                                <a href="{{ route('meetings.create') }}" class="text-gray-300 hover:text-blue-600" title="Schedule a meeting"><x-icon name="plus" class="h-3.5 w-3.5" /></a>
                            @endif
                        </p>
                        <div class="space-y-1">
                            @foreach (array_slice($day['events'], 0, 3) as $event)
                                <a href="{{ $event['url'] }}" class="block truncate rounded px-1.5 py-0.5 text-[11px] font-medium {{ $toneClasses[$event['tone']] ?? $toneClasses['blue'] }}" title="{{ $typeLabels[$event['type']] . ': ' . $event['label'] }}">{{ $event['label'] }}</a>
                            @endforeach
                            @if (count($day['events']) > 3)
                                <p class="px-1.5 text-[11px] text-gray-500">+{{ count($day['events']) - 3 }} more</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    <div class="mt-4 flex flex-wrap gap-4 text-xs text-gray-600">
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded bg-blue-100 ring-1 ring-blue-200"></span> Task due</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded bg-violet-100 ring-1 ring-violet-200"></span> Meeting</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded bg-amber-100 ring-1 ring-amber-200"></span> Follow-up</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded bg-red-100 ring-1 ring-red-200"></span> High priority / overdue</span>
    </div>
</x-app-layout>
