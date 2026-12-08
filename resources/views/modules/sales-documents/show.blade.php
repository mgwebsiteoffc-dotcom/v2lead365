<x-app-layout>
    <x-slot:title>{{ $document->number }}</x-slot:title>

    @include('modules.partials.header', [
        'title' => $document->number,
        'subtitle' => $statuses[$document->status] ?? $document->status . ' · ' . ($document->type === 'quotation' ? 'Quotation' : 'Invoice') . ' for ' . $document->customer_name,
        'icon' => 'file-spreadsheet',
        'backUrl' => route('sales-documents.index', ['type' => $document->type]),
    ])

    <div class="no-print mb-4 flex flex-wrap items-center gap-2">
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"><x-icon name="download" class="h-4 w-4" /> Print / Save PDF</button>
        @if ($document->customer_phone)
            <a href="{{ $waLink }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700"><x-icon name="whatsapp" class="h-4 w-4" /> Share on WhatsApp</a>
        @endif
        @if ($document->customer_email)
            <a href="mailto:{{ $document->customer_email }}?subject={{ rawurlencode($document->number . ' — ' . $businessName) }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"><x-icon name="mail" class="h-4 w-4" /> Email</a>
        @endif
        <span class="flex-1"></span>
        @if (in_array($document->status, ['draft', 'sent']))
            <a href="{{ route('sales-documents.edit', $document) }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"><x-icon name="settings" class="h-4 w-4" /> Edit</a>
        @endif
        @if ($document->type === 'invoice' && in_array($document->status, ['draft', 'sent']))
            <form method="POST" action="{{ route('sales-documents.status', $document) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="{{ $document->status === 'draft' ? 'sent' : 'paid' }}">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-700"><x-icon name="{{ $document->status === 'draft' ? 'send' : 'check-circle' }}" class="h-4 w-4" /> {{ $document->status === 'draft' ? 'Mark as sent' : 'Mark as paid' }}</button>
            </form>
        @elseif ($document->type === 'quotation' && in_array($document->status, ['draft', 'sent']))
            <form method="POST" action="{{ route('sales-documents.status', $document) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="{{ $document->status === 'draft' ? 'sent' : 'accepted' }}">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-700"><x-icon name="{{ $document->status === 'draft' ? 'send' : 'check-circle' }}" class="h-4 w-4" /> {{ $document->status === 'draft' ? 'Mark as sent' : 'Mark as accepted' }}</button>
            </form>
        @endif
        @if ($document->type === 'quotation' && $document->status !== 'cancelled')
            <form method="POST" action="{{ route('sales-documents.convert', $document) }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gray-800 px-3.5 py-2 text-xs font-semibold text-white hover:bg-gray-700"><x-icon name="arrow-right" class="h-4 w-4" /> Convert to invoice</button>
            </form>
        @endif
        @if (in_array($document->status, ['draft', 'sent']))
            <form method="POST" action="{{ route('sales-documents.status', $document) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="cancelled">
                <button type="submit" class="text-xs font-medium text-red-500 hover:text-red-700" onclick="return confirm('Cancel this document?')">Cancel</button>
            </form>
        @endif
    </div>

    <div class="card print:border-0 print:shadow-none">
        <div class="border-b border-gray-100 p-8 print:p-6">
            <div class="flex flex-wrap items-start justify-between gap-6">
                <div>
                    <p class="text-2xl font-bold text-gray-900">{{ $businessName }}</p>
                    @if ($businessAddress)<p class="mt-1 text-xs text-gray-500">{{ $businessAddress }}</p>@endif
                    @if ($businessGstin)<p class="mt-1 text-xs text-gray-500">GSTIN: <strong class="text-gray-700">{{ $businessGstin }}</strong></p>@endif
                </div>
                <div class="text-right">
                    <p class="text-xl font-bold uppercase tracking-wide text-gray-900">{{ $document->type === 'quotation' ? 'Quotation' : ($document->isGst() ? 'Tax Invoice' : 'Invoice') }}</p>
                    <p class="mt-1 text-sm text-gray-600">{{ $document->number }}</p>
                    <p class="text-xs text-gray-500">{{ $document->document_date?->format('d M Y') }}</p>
                </div>
            </div>
            <div class="mt-6 flex flex-wrap justify-between gap-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Bill to</p>
                    <p class="mt-1 font-semibold text-gray-900">{{ $document->customer_name }}</p>
                    @if ($document->customer_gstin)<p class="text-xs text-gray-600">GSTIN: {{ $document->customer_gstin }}</p>@endif
                    @if ($document->customer_phone || $document->customer_email)<p class="text-xs text-gray-500">{{ trim(($document->customer_phone ?? '') . ' · ' . ($document->customer_email ?? ''), ' ·') }}</p>@endif
                </div>
                <div class="text-right text-xs text-gray-600">
                    @if ($document->due_date)<p>Due date: <strong class="text-gray-800">{{ $document->due_date->format('d M Y') }}</strong></p>@endif
                    <span class="mt-1 inline-block rounded-full {{ ['paid' => 'bg-emerald-50 text-emerald-700', 'sent' => 'bg-blue-50 text-blue-700', 'accepted' => 'bg-emerald-50 text-emerald-700', 'cancelled' => 'bg-red-50 text-red-600', 'draft' => 'bg-gray-100 text-gray-600'][$document->status] ?? 'bg-gray-100 text-gray-600' }} px-2.5 py-0.5 text-[11px] font-semibold uppercase">{{ $statuses[$document->status] ?? $document->status }}</span>
                </div>
            </div>
        </div>

        <div class="px-8 py-6 print:px-6">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-left text-xs uppercase tracking-wide text-gray-500">
                        <th class="py-2 font-semibold">#</th><th class="py-2 font-semibold">Description</th><th class="py-2 text-right font-semibold">Qty</th><th class="py-2 text-right font-semibold">Rate</th><th class="py-2 text-right font-semibold">GST</th><th class="py-2 text-right font-semibold">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($document->items() as $index => $item)
                        <tr>
                            <td class="py-2.5 text-gray-500">{{ $index + 1 }}</td>
                            <td class="py-2.5 text-gray-800">{{ $item['description'] }}</td>
                            <td class="py-2.5 text-right text-gray-600">{{ rtrim(rtrim(number_format((float) $item['qty'], 2, '.', ''), '0'), '.') }}</td>
                            <td class="py-2.5 text-right text-gray-600">₹{{ number_format((float) $item['rate'], 2) }}</td>
                            <td class="py-2.5 text-right text-gray-600">{{ (float) ($item['gst'] ?? 0) }}%</td>
                            <td class="py-2.5 text-right font-medium text-gray-800">₹{{ number_format((float) ($item['amount'] ?? 0), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-6 ml-auto w-full max-w-sm space-y-1.5 text-sm">
                <div class="flex justify-between text-gray-600"><span>Subtotal</span><span class="font-medium text-gray-800">₹{{ number_format($document->subtotal, 2) }}</span></div>
                <div class="flex justify-between text-gray-600"><span>GST</span><span class="font-medium text-gray-800">₹{{ number_format($document->tax_amount, 2) }}</span></div>
                <div class="flex justify-between border-t border-gray-200 pt-2 text-base font-bold text-gray-900"><span>Total</span><span>₹{{ number_format($document->total, 2) }}</span></div>
                @php $words = ''; @endphp
                <p class="pt-1 text-xs text-gray-500">Amount in words: {{ \App\Support\NumberToWords::inr((float) $document->total) }}</p>
            </div>

            @if ($document->note)<div class="mt-8 rounded-lg bg-gray-50 p-4 text-xs leading-5 text-gray-600"><strong class="text-gray-700">Note:</strong> {{ $document->note }}</div>@endif
            <p class="mt-8 text-center text-[11px] text-gray-400">Generated with Lead365 CRM · {{ $businessName }}</p>
        </div>
    </div>
</x-app-layout>
