<x-app-layout>
    <x-slot:title>Leave requests</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Leave requests',
        'subtitle' => auth()->user()->isManager() ? 'Apply for leave and approve your team\'s requests. Approved leave is marked in attendance.' : 'Apply for leave — your manager approves it here.',
        'icon' => 'calendar-check',
        'backUrl' => route('hrms.index'),
    ])

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('hrms.leaves.store') }}" class="card h-fit space-y-3 p-5">
            @csrf
            <h3 class="font-semibold text-gray-800">Apply for leave</h3>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="mb-1 block text-sm font-medium text-gray-700">From</label><input type="date" name="from_date" required class="input-field px-3"></div>
                <div><label class="mb-1 block text-sm font-medium text-gray-700">To</label><input type="date" name="to_date" required class="input-field px-3"></div>
            </div>
            <input type="text" name="reason" maxlength="255" class="input-field py-2 text-sm" placeholder="Reason (optional)">
            <button type="submit" class="btn-primary btn-sm w-full">Submit request</button>
        </form>

        <div class="card overflow-hidden lg:col-span-2">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-100 text-left text-xs uppercase tracking-wide text-gray-500"><tr><th class="px-4 py-3 font-medium">Member</th><th class="px-4 py-3 font-medium">Dates</th><th class="px-4 py-3 font-medium">Days</th><th class="px-4 py-3 font-medium">Reason</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 text-right font-medium">Actions</th></tr></thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($leaves as $leave)
                        <tr>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $leave->user?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $leave->from_date->format('d M') }} – {{ $leave->to_date->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $leave->days() }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $leave->reason ?: '—' }}</td>
                            <td class="px-4 py-3"><span class="badge {{ ['pending' => 'badge-orange', 'approved' => 'badge-green', 'rejected' => 'badge-red'][$leave->status] ?? 'badge-gray' }}">{{ ucfirst($leave->status) }}</span></td>
                            <td class="px-4 py-3">
                                @if ($leave->status === 'pending' && auth()->user()->isManager())
                                    <div class="flex justify-end gap-3 text-xs">
                                        <form method="POST" action="{{ route('hrms.leaves.status', $leave) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button type="submit" class="font-medium text-emerald-600 hover:text-emerald-700">Approve</button></form>
                                        <form method="POST" action="{{ route('hrms.leaves.status', $leave) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><button type="submit" class="font-medium text-red-500 hover:text-red-700">Reject</button></form>
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-gray-500">No leave requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
