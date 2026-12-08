<x-app-layout>
    <x-slot:title>Payroll</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Payroll',
        'subtitle' => 'Generate a month in one click from staff salary + attendance, review, then mark as paid.',
        'icon' => 'indian-rupee',
    ])

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('payroll.generate') }}" class="card h-fit space-y-3 p-5">
            @csrf
            <h3 class="font-semibold text-gray-800">Generate payroll</h3>
            <p class="text-xs text-gray-500">{{ $staffWithSalary }} staff member(s) have a monthly salary set in <a href="{{ route('hrms.index') }}" class="text-blue-600 hover:underline">Staff &amp; attendance</a>.</p>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Month</label>
                <input type="month" name="month" value="{{ $currentMonth }}" required class="input-field">
            </div>
            <button type="submit" class="btn-primary btn-sm w-full" onclick="return confirm('Generate (or rebuild) payroll for this month?')">Generate</button>
            <p class="text-xs text-gray-400">Net pay = monthly salary × paid days ÷ days in month, where paid days = present + half days (½) + approved leave.</p>
        </form>

        <div class="card overflow-hidden lg:col-span-2">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-100 text-left text-xs uppercase tracking-wide text-gray-500"><tr><th class="px-4 py-3 font-medium">Month</th><th class="px-4 py-3 font-medium">Staff</th><th class="px-4 py-3 font-medium text-right">Net pay</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 text-right font-medium"></th></tr></thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($runs as $run)
                        <tr>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $run->month)->format('M Y') }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $run->items()->count() }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-900">₹{{ number_format((float) $run->items()->sum('net_pay')) }}</td>
                            <td class="px-4 py-3"><span class="badge {{ $run->status === 'paid' ? 'badge-green' : 'badge-gray' }}">{{ ucfirst($run->status) }}</span></td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('payroll.show', $run) }}" class="text-xs font-medium text-blue-600 hover:text-blue-800">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center text-sm text-gray-500">No payroll runs yet. Pick a month and generate.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
