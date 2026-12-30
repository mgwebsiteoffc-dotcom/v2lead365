<x-app-layout>
    <x-slot:title>Invoices &amp; quotations</x-slot:title>

    @include('modules.partials.header', [
        'title' => 'Invoices & quotations',
        'subtitle' => 'GST and non-GST invoices and quotations — print, share on WhatsApp, track payments.',
        'icon' => 'file-spreadsheet',
        'actionUrl' => route('sales-documents.create', ['type' => $type === 'all' ? 'invoice' : $type]),
        'actionLabel' => $type === 'quotation' ? 'New quotation' : 'New invoice',
    ])

    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        <div class="card p-4"><p class="text-xs text-gray-500">Invoiced (sent + paid)</p><p class="mt-1 text-xl font-bold text-gray-900">₹{{ number_format($totals['invoice'], 2) }}</p></div>
        <div class="card p-4"><p class="text-xs text-gray-500">Collected</p><p class="mt-1 text-xl font-bold text-emerald-600">₹{{ number_format($totals['paid'], 2) }}</p></div>
        <div class="card p-4"><p class="text-xs text-gray-500">Outstanding</p><p class="mt-1 text-xl font-bold text-amber-600">₹{{ number_format($totals['invoice'] - $totals['paid'], 2) }}</p></div>
    </div>

    <div class="mb-4 inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5" role="group">
        @foreach ($types as $value => $label)
            <a href="{{ route('sales-documents.index', array_merge(request()->only(['lead']), ['type' => $value])) }}" class="rounded-md px-4 py-1.5 text-sm font-semibold {{ $type === $value ? 'bg-white text-gray-900 shadow-sm ring-1 ring-gray-200' : 'text-gray-500 hover:text-gray-700' }}">{{ $label }}s</a>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-100 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr><th class="px-4 py-3 font-medium">Number</th><th class="px-4 py-3 font-medium">Customer</th><th class="px-4 py-3 font-medium">Date</th><th class="px-4 py-3 font-medium">Due</th><th class="px-4 py-3 font-medium text-right">Total</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 text-right font-medium">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($documents as $document)
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-3"><a href="{{ route('sales-documents.show', $document) }}" class="font-medium text-blue-700 hover:text-blue-900">{{ $document->number }}</a></td>
                            <td class="px-4 py-3 text-gray-800">{{ $document->customer_name }}@if ($document->customer_gstin)<span class="ml-1 text-xs text-gray-400">GSTIN</span>@endif
                                @if ($document->lead_id)<div class="mt-0.5 text-xs">@include('partials.lead-link', ['lead' => $document->lead, 'class' => 'text-xs'])</div>@endif
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $document->document_date?->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $document->due_date?->format('d M Y') ?? '—' }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-900">₹{{ number_format($document->total, 2) }}</td>
                            <td class="px-4 py-3"><span class="badge {{ ['paid' => 'badge-green', 'sent' => 'badge-blue', 'accepted' => 'badge-green', 'cancelled' => 'badge-red', 'draft' => 'badge-gray'][$document->status] ?? 'badge-gray' }}">{{ $statuses[$document->status] ?? $document->status }}</span></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-3 text-xs">
                                    <a href="{{ route('sales-documents.show', $document) }}" class="text-gray-500 hover:text-gray-800">Open</a>
                                    @if (in_array($document->status, ['draft', 'sent']))
                                        <a href="{{ route('sales-documents.edit', $document) }}" class="text-blue-600 hover:text-blue-800">Edit</a>
                                    @endif
                                    <form method="POST" action="{{ route('sales-documents.destroy', $document) }}" onsubmit="return confirm('Delete {{ $document->number }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-gray-500">No {{ strtolower($types[$type] ?? 'document') }}s yet. <a href="{{ route('sales-documents.create', ['type' => $type]) }}" class="font-medium text-blue-600 hover:underline">Create the first one</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($documents->hasPages())<div class="border-t border-gray-100 px-4 py-3">{{ $documents->links() }}</div>@endif
    </div>
</x-app-layout>
