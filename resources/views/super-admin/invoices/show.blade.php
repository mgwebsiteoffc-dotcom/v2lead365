<x-super-admin-layout>
    <x-slot:title>Invoice {{ $invoice->invoice_number }}</x-slot:title>

    <div class="max-w-2xl">
        <div class="flex items-center justify-between mb-4">
            <a href="{{ route('super.invoices.index') }}" class="text-sm text-gray-400 hover:text-gray-200">← Back</a>
            <a href="{{ route('super.invoices.download', $invoice) }}" class="px-3 py-1.5 bg-blue-600 text-white rounded-lg text-xs font-medium hover:bg-blue-700"><x-icon name="download" class="h-4 w-4 inline" /> Download PDF</a>
        </div>

        <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 space-y-6">
            <div class="flex justify-between items-start">
                <div>
                    <h2 class="text-xl font-bold text-white">{{ $invoice->invoice_number }}</h2>
                    <p class="text-xs text-gray-500">Issued {{ $invoice->issued_at?->format('d M Y') }} • <span class="{{ $invoice->status === 'paid' ? 'text-green-400' : 'text-yellow-400' }}">{{ ucfirst($invoice->status) }}</span></p>
                </div>
                <div class="text-right text-sm text-gray-300">
                    <p class="font-semibold text-white">{{ $invoice->billing_address['name'] ?? $invoice->organization?->name }}</p>
                    <p class="text-xs text-gray-500">{{ $invoice->billing_address['email'] ?? '' }}</p>
                    <p class="text-xs text-gray-500">{{ $invoice->billing_address['phone'] ?? '' }}</p>
                    @if($invoice->gstin)<p class="text-xs text-gray-500">GSTIN: {{ $invoice->gstin }}</p>@endif
                </div>
            </div>

            <table class="w-full text-sm">
                <thead class="border-b border-gray-700 text-gray-400">
                    <tr><th class="text-left py-2">Description</th><th class="text-right py-2">Qty</th><th class="text-right py-2">Amount</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-700/50 text-gray-300">
                    @foreach($invoice->line_items ?? [] as $item)
                        <tr>
                            <td class="py-2">{{ $item['description'] ?? '' }}</td>
                            <td class="py-2 text-right">{{ $item['quantity'] ?? 1 }}</td>
                            <td class="py-2 text-right">₹{{ number_format($item['amount'] ?? 0, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="text-sm space-y-1 text-right">
                <p class="text-gray-400">Subtotal: ₹{{ number_format($invoice->subtotal, 2) }}</p>
                <p class="text-gray-400">GST ({{ $invoice->tax_rate }}%): ₹{{ number_format($invoice->tax_amount, 2) }}</p>
                <p class="text-white font-bold text-base">Total: ₹{{ number_format($invoice->total, 2) }}</p>
            </div>

            @if($invoice->payment?->razorpay_payment_id)
                <p class="text-xs text-gray-500">Razorpay payment: {{ $invoice->payment->razorpay_payment_id }}</p>
            @endif
        </div>
    </div>
</x-super-admin-layout>
