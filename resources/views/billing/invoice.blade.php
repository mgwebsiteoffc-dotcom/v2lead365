<x-app-layout>
    <x-slot:title>Invoice {{ $invoice->invoice_number }}</x-slot:title>

    <div class="max-w-2xl mx-auto">
        <div class="flex items-center justify-between mb-4">
            <a href="{{ route('billing.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
                ← Back
            </a>
            <a href="{{ route('billing.download-invoice', $invoice) }}"
               class="btn-primary btn-sm flex items-center gap-1">
                <x-icon name="download" class="h-4 w-4 inline" /> Download PDF
            </a>
        </div>

        <div class="card p-8" id="invoice">
            <!-- Header -->
            <div class="flex items-start justify-between mb-8">
                <div>
                    <div class="flex items-center gap-2 mb-3">
                        <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                        <span class="text-xl font-bold text-gray-800">Lead365</span>
                    </div>
                    <p class="text-sm text-gray-500">Akestech Infotech Pvt. Ltd.</p>
                    <p class="text-sm text-gray-500">Noida, UP, India</p>
                    <p class="text-sm text-gray-500">GSTIN: 09AASCA4031G1ZN</p>
                </div>
                <div class="text-right">
                    <h1 class="text-2xl font-bold text-gray-800 mb-1">TAX INVOICE</h1>
                    <p class="text-sm text-gray-600">{{ $invoice->invoice_number }}</p>
                    <p class="text-sm text-gray-500">Date: {{ $invoice->issued_at?->format('d M Y') }}</p>
                    <span class="badge badge-green mt-1">{{ ucfirst($invoice->status) }}</span>
                </div>
            </div>

            <!-- Bill To -->
            <div class="grid grid-cols-2 gap-6 mb-8 bg-gray-50 rounded-xl p-5">
                <div>
                    <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Bill To</h3>
                    <p class="font-semibold text-gray-800">{{ $invoice->billing_address['name'] ?? '' }}</p>
                    <p class="text-sm text-gray-600">{{ $invoice->billing_address['email'] ?? '' }}</p>
                    <p class="text-sm text-gray-600">{{ $invoice->billing_address['phone'] ?? '' }}</p>
                    <p class="text-sm text-gray-600">{{ $invoice->billing_address['city'] ?? '' }}, {{ $invoice->billing_address['state'] ?? '' }}</p>
                    @if($invoice->billing_address['gstin'] ?? null)
                        <p class="text-sm text-gray-500 mt-1">GSTIN: {{ $invoice->billing_address['gstin'] }}</p>
                    @endif
                </div>
                <div>
                    <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Payment Info</h3>
                    <p class="text-sm text-gray-600">Payment ID: {{ $invoice->payment?->razorpay_payment_id ?? '—' }}</p>
                    <p class="text-sm text-gray-600">Date: {{ $invoice->paid_at?->format('d M Y H:i') }}</p>
                    <p class="text-sm text-gray-600">Method: Online (Razorpay)</p>
                    <p class="text-sm text-gray-600">Currency: INR</p>
                </div>
            </div>

            <!-- Line Items -->
            <table class="w-full mb-6">
                <thead>
                    <tr class="border-b-2 border-gray-800">
                        <th class="text-left py-2 text-sm font-semibold text-gray-700">Description</th>
                        <th class="text-center py-2 text-sm font-semibold text-gray-700">Qty</th>
                        <th class="text-right py-2 text-sm font-semibold text-gray-700">Unit Price</th>
                        <th class="text-right py-2 text-sm font-semibold text-gray-700">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoice->line_items ?? [] as $item)
                        <tr class="border-b border-gray-100">
                            <td class="py-3 text-sm text-gray-700">{{ $item['description'] }}</td>
                            <td class="py-3 text-sm text-gray-700 text-center">{{ $item['quantity'] }}</td>
                            <td class="py-3 text-sm text-gray-700 text-right">₹{{ number_format($item['unit_price'], 2) }}</td>
                            <td class="py-3 text-sm text-gray-700 text-right">₹{{ number_format($item['amount'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Totals -->
            <div class="flex justify-end">
                <div class="w-64">
                    <div class="flex justify-between py-1.5 text-sm">
                        <span class="text-gray-600">Subtotal (excl. GST)</span>
                        <span>₹{{ number_format($invoice->subtotal, 2) }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 text-sm">
                        <span class="text-gray-600">CGST (9%)</span>
                        <span>₹{{ number_format($invoice->tax_amount / 2, 2) }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 text-sm">
                        <span class="text-gray-600">SGST (9%)</span>
                        <span>₹{{ number_format($invoice->tax_amount / 2, 2) }}</span>
                    </div>
                    <div class="flex justify-between py-2.5 font-bold text-gray-800 border-t-2 border-gray-800 mt-1">
                        <span>Total</span>
                        <span>₹{{ number_format($invoice->total, 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="mt-8 pt-6 border-t border-gray-100 text-center text-xs text-gray-400">
                <p>Thank you for your business! <x-icon name="heart" class="h-4 w-4" /></p>
                <p class="mt-1">For any queries, contact us at billing@leadflow.in | +91 98765 43210</p>
                <p class="mt-1">This is a computer-generated invoice and does not require a signature.</p>
            </div>
        </div>
    </div>
</x-app-layout>