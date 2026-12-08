<x-app-layout>
    <x-slot:title>Staff &amp; attendance</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Staff & attendance',
        'subtitle' => 'Team profiles, attendance and leave — the data payroll is built from.',
        'icon' => 'briefcase',
    ])

    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        <div class="card p-4"><p class="text-xs text-gray-500">Team members</p><p class="mt-1 text-2xl font-bold text-gray-900">{{ $members->count() }}</p></div>
        <div class="card p-4"><p class="text-xs text-gray-500">Days present this month</p><p class="mt-1 text-2xl font-bold text-emerald-600">{{ $presentThisMonth }}</p></div>
        <div class="card p-4"><p class="text-xs text-gray-500">Leave requests pending</p><p class="mt-1 text-2xl font-bold text-amber-600">{{ $pendingLeaves }}</p></div>
    </div>

    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('hrms.attendance') }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="calendar-check" class="h-4 w-4" /> Mark attendance</a>
        <a href="{{ route('hrms.leaves') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"><x-icon name="file" class="h-4 w-4" /> Leave requests</a>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-100 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr><th class="px-4 py-3 font-medium">Member</th><th class="px-4 py-3 font-medium">Designation</th><th class="px-4 py-3 font-medium">Department</th><th class="px-4 py-3 font-medium">Joined</th><th class="px-4 py-3 font-medium">Monthly salary</th><th class="px-4 py-3 font-medium">Leave / month</th><th class="px-4 py-3 text-right font-medium">Profile</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach ($members as $member)
                        @php $profile = $profiles[$member->id] ?? null; @endphp
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ $member->name }} @if ($member->id === auth()->id())<span class="text-xs text-gray-400">(you)</span>@endif</p>
                                <p class="text-xs text-gray-500">{{ $member->phone ?: $member->email }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-700">{{ $profile?->designation ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $profile?->department ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $profile?->joining_date?->format('d M Y') ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $profile?->monthly_salary ? '₹' . number_format($profile->monthly_salary) : '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $profile?->monthly_leave_days ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                @if ($profile)
                                    <form method="POST" action="{{ route('hrms.profiles.update', $profile) }}" class="flex flex-wrap items-center justify-end gap-1">
                                        @csrf @method('PUT')
                                        <input type="text" name="designation" value="{{ $profile->designation }}" maxlength="120" class="w-28 rounded-lg border-gray-200 py-1 text-xs" placeholder="Designation">
                                        <input type="number" name="monthly_salary" value="{{ $profile->monthly_salary }}" min="0" class="w-24 rounded-lg border-gray-200 py-1 text-xs" placeholder="Salary">
                                        <button type="submit" class="text-xs font-medium text-blue-600 hover:text-blue-800">Save</button>
                                    </form>
                                @elseif (auth()->user()->isManager())
                                    <form method="POST" action="{{ route('hrms.profiles.store') }}" class="flex flex-wrap items-center justify-end gap-1">
                                        @csrf
                                        <input type="hidden" name="user_id" value="{{ $member->id }}">
                                        <input type="text" name="designation" maxlength="120" class="w-28 rounded-lg border-gray-200 py-1 text-xs" placeholder="Designation">
                                        <input type="number" name="monthly_salary" min="0" class="w-24 rounded-lg border-gray-200 py-1 text-xs" placeholder="Salary">
                                        <button type="submit" class="text-xs font-medium text-blue-600 hover:text-blue-800">Save</button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="px-4 py-3 text-xs text-gray-500">Add a designation and monthly salary for each member to include them in payroll. Leave entitlement defaults to 2 days per month.</p>
    </div>
</x-app-layout>
