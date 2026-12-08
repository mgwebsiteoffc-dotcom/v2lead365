<x-app-layout>
    <x-slot:title>Payroll · {{ $run->month }}</x-slot:title>

    @php $monthLabel = \Illuminate\Support\Carbon::createFromFormat('Y-m', $run->month)->format('F Y'); @endphp
    @include('modules.partials.header', [
        'title' => 'Payroll · ' . $monthLabel,
        'subtitle' => 'Review the numbers, then mark the run as paid once salaries are transferred.',
        'icon' => 'indian-rupee',
        'backUrl' => route('payroll.index'),
    ])

    <div class="no-print mb-4 flex flex-wrap items-center gap-2">
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"><x-icon name="download" class="h-4 w-4" /> Print</button>
        @if ($run->status === 'draft')
            <form method="POST" action="{{ route('payroll.pay', $run) }}">
                @csrf @method('PATCH')
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700"><x-icon name="check-circle" class="h-4 w-4" /> Mark as paid</button>
            </form>
        @else
            <span class="badge badge-green">Paid</span>
        @endif
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-100 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr><th class="px-4 py-3 font-medium">Member</th><th class="px-4 py-3 font-medium">Designation</th><th class="px-4 py-3 text-right font-medium">Salary</th><th class="px-4 py-3 text-right font-medium">Present</th><th class="px-4 py-3 text-right font-medium">Leave</th><th class="px-4 py-3 text-right font-medium">Days in month</th><th class="px-4 py-3 text-right font-medium">Net pay</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach ($run->items as $item)
                        <tr>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $item->user?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $item->designation ?: '—' }}</td>
                            <td class="px-4 py-3 text-right text-gray-700">₹{{ number_format($item->monthly_salary) }}</td>
                            <td class="px-4 py-3 text-right text-gray-700">{{ $item->days_present }}</td>
                            <td class="px-4 py-3 text-right text-gray-700">{{ $item->leave_days }}</td>
                            <td class="px-4 py-3 text-right text-gray-700">{{ $item->days_in_month }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-900">₹{{ number_format($item->net_pay) }}</td>
                        </tr>
                    @endforeach
                    <tr class="bg-gray-50">
                        <td colspan="6" class="px-4 py-3 text-right font-semibold text-gray-800">Total</td>
                        <td class="px-4 py-3 text-right text-base font-bold text-gray-900">₹{{ number_format($total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
