<x-super-admin-layout>
    <x-slot:title>Invoices</x-slot:title>

    <div class="bg-gray-800 border border-gray-700 rounded-xl p-4 mb-6">
        <form method="GET" action="{{ route('super.invoices.index') }}" class="flex flex-wrap gap-3 items-center">
            @if(request('organization_id'))
                <input type="hidden" name="organization_id" value="{{ request('organization_id') }}">
            @endif
            <div class="relative flex-1 min-w-[200px]">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input type="text" name="search" value="{{ request('search') }}"
                       class="w-full pl-10 pr-4 py-2 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400 text-sm"
                       placeholder="Invoice number or organization...">
            </div>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-sm font-medium">Filter</button>
            <a href="{{ route('super.invoices.index') }}" class="px-4 py-2 bg-gray-700 text-gray-300 rounded-xl text-sm">Clear</a>
            <span class="text-sm text-gray-400 ml-auto">Total: <strong class="text-white">₹{{ number_format($totalRevenue, 2) }}</strong></span>
        </form>
    </div>

    <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-700">
                    <tr>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Invoice</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Organization</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Plan</th>
                        <th class="text-right py-3 px-4 text-gray-400 font-medium">Total</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Status</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Issued</th>
                        <th class="py-3 px-4"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/50">
                    @forelse($invoices as $invoice)
                        <tr class="hover:bg-gray-700/30">
                            <td class="py-3 px-4"><a href="{{ route('super.invoices.show', $invoice) }}" class="text-blue-400 hover:text-blue-300">{{ $invoice->invoice_number }}</a></td>
                            <td class="py-3 px-4 text-gray-300">
                                @if($invoice->organization)
                                    <a href="{{ route('super.organizations.show', $invoice->organization) }}" class="hover:text-white">{{ $invoice->organization->name }}</a>
                                @else — @endif
                            </td>
                            <td class="py-3 px-4 text-gray-400">{{ $invoice->plan_name }} ({{ ucfirst($invoice->billing_cycle) }})</td>
                            <td class="py-3 px-4 text-right text-gray-200">₹{{ number_format($invoice->total, 2) }}</td>
                            <td class="py-3 px-4 text-xs {{ $invoice->status === 'paid' ? 'text-green-400' : 'text-yellow-400' }}">{{ ucfirst($invoice->status) }}</td>
                            <td class="py-3 px-4 text-gray-500 text-xs whitespace-nowrap">{{ $invoice->issued_at?->format('d M Y') }}</td>
                            <td class="py-3 px-4 text-right"><a href="{{ route('super.invoices.download', $invoice) }}" class="text-xs text-gray-400 hover:text-white"><x-icon name="download" class="h-4 w-4 inline" /> PDF</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-gray-500">No invoices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $invoices->links() }}</div>
</x-super-admin-layout>
