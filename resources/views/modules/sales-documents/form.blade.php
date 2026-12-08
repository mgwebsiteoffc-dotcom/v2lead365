<x-app-layout>
    <x-slot:title>{{ $isEdit ? 'Edit' : 'New' }} {{ strtolower($types[$document->type]) }}</x-slot:title>

    @include('modules.partials.header', [
        'title' => ($isEdit ? 'Edit ' : 'New ') . strtolower($types[$document->type]),
        'subtitle' => 'Line items with quantities, rates and GST %. Totals are calculated as you type.',
        'icon' => 'file-spreadsheet',
        'backUrl' => route('sales-documents.index', ['type' => $document->type]),
    ])

    @php
        $initialItems = collect($document->items ?? [])->map(fn ($item) => ['description' => $item['description'] ?? '', 'qty' => (float) ($item['qty'] ?? 1), 'rate' => (float) ($item['rate'] ?? 0), 'gst' => (float) ($item['gst'] ?? 18)])->values()->all();
    @endphp

    <form method="POST" action="{{ $isEdit ? route('sales-documents.update', $document) : route('sales-documents.store') }}" class="space-y-6" x-data="invoiceForm(@json($initialItems), '{{ $document->type }}')">
        @csrf
        @if ($isEdit)@method('PUT')@endif
        <input type="hidden" name="type" value="{{ $document->type }}">

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card space-y-3 p-5">
                <h3 class="font-semibold text-gray-800">From</h3>
                <p class="text-sm text-gray-600">{{ auth()->user()->organization?->name }}@if (auth()->user()->organization?->gstin) · GSTIN {{ auth()->user()->organization->gstin }}@endif</p>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Document date</label>
                        <input type="date" name="document_date" value="{{ old('document_date', $document->document_date?->toDateString()) }}" required class="input-field">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Due date</label>
                        <input type="date" name="due_date" value="{{ old('due_date', $document->due_date?->toDateString()) }}" class="input-field">
                    </div>
                </div>
            </div>
            <div class="card space-y-3 p-5">
                <h3 class="font-semibold text-gray-800">Bill to</h3>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Customer name <span class="text-red-500">*</span></label>
                    <input type="text" name="customer_name" value="{{ old('customer_name', $document->customer_name) }}" required maxlength="160" class="input-field" placeholder="Business or person">
                    @error('customer_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Phone (WhatsApp)</label>
                        <input type="tel" name="customer_phone" value="{{ old('customer_phone', $document->customer_phone) }}" maxlength="24" class="input-field" placeholder="98765 43210">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Email</label>
                        <input type="email" name="customer_email" value="{{ old('customer_email', $document->customer_email) }}" maxlength="160" class="input-field" placeholder="buyer@company.com">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">GSTIN <span class="text-xs font-normal text-gray-400">leave empty for non-GST</span></label>
                    <input type="text" name="customer_gstin" value="{{ old('customer_gstin', $document->customer_gstin) }}" maxlength="20" class="input-field" placeholder="22AAAAA0000A1Z5">
                </div>
            </div>
        </div>

        <div class="card p-5">
            <h3 class="mb-3 font-semibold text-gray-800">Items</h3>
            <div class="hidden grid-cols-[minmax(0,1fr)_80px_110px_90px_110px_40px] gap-2 text-xs font-semibold uppercase tracking-wide text-gray-500 md:grid">
                <span>Description</span><span>Qty</span><span>Rate (₹)</span><span>GST %</span><span class="text-right">Amount</span><span></span>
            </div>
            <template x-for="(item, index) in items" :key="index">
                <div class="mt-2 grid grid-cols-2 items-center gap-2 md:grid-cols-[minmax(0,1fr)_80px_110px_90px_110px_40px]">
                    <input type="text" :name="'items[' + index + '][description]'" x-model="item.description" required maxlength="255" class="input-field col-span-2 py-2 text-sm md:col-span-1" placeholder="Product or service">
                    <input type="number" :name="'items[' + index + '][qty]'" x-model.number="item.qty" min="0.01" step="any" required class="input-field py-2 text-sm">
                    <input type="number" :name="'items[' + index + '][rate]'" x-model.number="item.rate" min="0" step="any" required class="input-field py-2 text-sm">
                    <select :name="'items[' + index + '][gst]'" x-model.number="item.gst" class="input-field py-2 text-sm">
                        @foreach ([0, 5, 12, 18, 28] as $rate)<option value="{{ $rate }}">{{ $rate }}%</option>@endforeach
                    </select>
                    <p class="text-right text-sm font-medium text-gray-800" x-text="'₹' + (item.qty * item.rate).toLocaleString('en-IN', { minimumFractionDigits: 2 })"></p>
                    <button type="button" @click="removeItem(index)" class="text-gray-400 hover:text-red-600" title="Remove line"><x-icon name="trash" class="h-4 w-4" /></button>
                </div>
            </template>
            <button type="button" @click="addItem()" class="mt-3 inline-flex items-center gap-1 text-sm font-medium text-blue-600 hover:text-blue-800"><x-icon name="plus" class="h-4 w-4" /> Add line</button>

            <div class="mt-6 ml-auto w-full max-w-sm space-y-1.5 text-sm">
                <div class="flex justify-between text-gray-600"><span>Subtotal</span><span class="font-medium text-gray-800" x-text="'₹' + subtotal.toLocaleString('en-IN', { minimumFractionDigits: 2 })"></span></div>
                <div class="flex justify-between text-gray-600"><span>GST</span><span class="font-medium text-gray-800" x-text="'₹' + tax.toLocaleString('en-IN', { minimumFractionDigits: 2 })"></span></div>
                <div class="flex justify-between border-t border-gray-200 pt-2 text-base font-bold text-gray-900"><span>Total</span><span x-text="'₹' + total.toLocaleString('en-IN', { minimumFractionDigits: 2 })"></span></div>
            </div>
        </div>

        <div class="card space-y-3 p-5">
            <label class="block text-sm font-medium text-gray-700">Note / terms <span class="text-xs font-normal text-gray-400">optional</span></label>
            <textarea name="note" rows="2" maxlength="2000" class="input-field text-sm" placeholder="Payment due in 15 days. Bank transfer or UPI.">{{ old('note', $document->note) }}</textarea>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="btn-primary btn-sm">{{ $isEdit ? 'Save changes' : 'Create ' . strtolower($types[$document->type]) }}</button>
            <a href="{{ route('sales-documents.index', ['type' => $document->type]) }}" class="text-sm text-gray-500 hover:text-gray-800">Cancel</a>
        </div>
    </form>

    @push('scripts')
        <script>
            function invoiceForm(initialItems, type) {
                return {
                    items: initialItems && initialItems.length ? initialItems : [{ description: '', qty: 1, rate: 0, gst: 18 }],
                    addItem() { this.items.push({ description: '', qty: 1, rate: 0, gst: 18 }); },
                    removeItem(index) { if (this.items.length > 1) this.items.splice(index, 1); },
                    get subtotal() { return this.items.reduce((sum, item) => sum + (Number(item.qty) || 0) * (Number(item.rate) || 0), 0); },
                    get tax() { return this.items.reduce((sum, item) => sum + ((Number(item.qty) || 0) * (Number(item.rate) || 0)) * (Number(item.gst) || 0) / 100, 0); },
                    get total() { return this.subtotal + this.tax; },
                };
            }
        </script>
    @endpush
</x-app-layout>
