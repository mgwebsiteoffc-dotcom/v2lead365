<x-app-layout>
    <x-slot:title>Attendance · {{ $member->name }}</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Attendance',
        'subtitle' => 'One status per day. Save the whole month at once — payroll reads these marks.',
        'icon' => 'calendar-check',
        'backUrl' => route('hrms.index'),
    ])

    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        <select name="user" class="input-field w-auto py-1.5 text-sm" onchange="this.form.submit()">
            @foreach ($members as $row)<option value="{{ $row->id }}" {{ $row->id === $member->id ? 'selected' : '' }}>{{ $row->name }}</option>@endforeach
        </select>
        <input type="month" name="month" value="{{ $month }}" class="input-field w-auto py-1.5" onchange="this.form.submit()">
        <a href="{{ route('hrms.attendance', ['user' => $member->id, 'month' => $prev]) }}" class="text-sm text-gray-500 hover:text-gray-800">Previous</a>
        <a href="{{ route('hrms.attendance', ['user' => $member->id, 'month' => $next]) }}" class="text-sm text-gray-500 hover:text-gray-800">Next</a>
    </form>

    <form method="POST" action="{{ route('hrms.attendance.mark') }}" class="card overflow-hidden" x-data="{ fill(status) { this.$root.querySelectorAll('select[data-status]').forEach(el => { const day = el.dataset.weekday; if (day !== '0' && day !== '6') el.value = status; }); } }">
        @csrf
        <input type="hidden" name="user_id" value="{{ $member->id }}">
        <input type="hidden" name="month" value="{{ $month }}">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-4 py-3">
            <p class="text-sm font-semibold text-gray-800">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->format('F Y') }} · {{ $member->name }}</p>
            <div class="flex flex-wrap gap-1.5 text-xs">
                <button type="button" @click="fill('present')" class="rounded-lg border border-gray-200 px-2.5 py-1 font-medium text-gray-700 hover:bg-gray-50">All weekdays present</button>
                <button type="button" @click="fill('absent')" class="rounded-lg border border-gray-200 px-2.5 py-1 font-medium text-gray-700 hover:bg-gray-50">All weekdays absent</button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-100 text-left text-xs uppercase tracking-wide text-gray-500"><tr><th class="px-4 py-2 font-medium">Date</th><th class="px-4 py-2 font-medium">Status</th><th class="px-4 py-2 font-medium">Note</th></tr></thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach ($days as $date)
                        @php $mark = $marked[$date->toDateString()] ?? null; @endphp
                        <tr class="{{ $date->isWeekend() ? 'bg-gray-50/60' : '' }}">
                            <td class="px-4 py-1.5 text-gray-700">{{ $date->format('D, d M') }} @if ($date->isToday())<span class="ml-1 rounded-full bg-blue-50 px-1.5 text-[10px] font-semibold text-blue-700">Today</span>@endif</td>
                            <td class="px-4 py-1.5">
                                <select name="statuses[{{ $date->toDateString() }}]" data-status data-weekday="{{ $date->dayOfWeekIso }}" class="rounded-lg border-gray-200 py-1 text-xs">
                                    <option value="">—</option>
                                    @foreach ($statuses as $value => $label)<option value="{{ $value }}" {{ $mark?->status === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                                </select>
                            </td>
                            <td class="px-4 py-1.5"><input type="text" name="notes[{{ $date->toDateString() }}]" value="{{ $mark?->note }}" maxlength="160" class="w-full max-w-xs rounded-lg border-gray-200 py-1 text-xs" placeholder="Optional"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-100 px-4 py-3">
            <button type="submit" class="btn-primary btn-sm">Save attendance</button>
        </div>
    </form>
</x-app-layout>
