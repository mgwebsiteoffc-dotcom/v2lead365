<?php

namespace App\Http\Controllers\Modules;

use App\Models\SalesDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesDocumentController extends ModuleController
{
    public function index(Request $request): View
    {
        $type = $request->get('type', $request->filled('lead') ? 'all' : 'invoice');
        $documents = SalesDocument::with('lead:id,name,phone')->where('organization_id', $this->orgId())
            ->when($request->filled('lead'), fn ($q) => $q->where('lead_id', (int) $request->input('lead')))
            ->when($type !== 'all', fn ($q) => $q->where('type', $type))
            ->latest('id')->paginate(30)->withQueryString();

        return view('modules.sales-documents.index', [
            'documents' => $documents,
            'type' => $type,
            'types' => SalesDocument::TYPES,
            'statuses' => SalesDocument::STATUSES,
            'totals' => [
                'invoice' => SalesDocument::where('organization_id', $this->orgId())->where('type', 'invoice')->whereIn('status', ['sent', 'paid'])->sum('total'),
                'paid' => SalesDocument::where('organization_id', $this->orgId())->where('type', 'invoice')->where('status', 'paid')->sum('total'),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $type = $request->get('type') === 'quotation' ? 'quotation' : 'invoice';

        return $this->form(new SalesDocument([
            'type' => $type,
            'number' => $this->nextNumber($type),
            'document_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
            'items' => [['description' => '', 'qty' => 1, 'rate' => 0, 'gst' => 18]],
            'status' => 'draft',
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['organization_id'] = $this->orgId();
        $data['created_by'] = $request->user()?->id;
        $data['number'] = $this->nextNumber($data['type']);

        $document = SalesDocument::create($this->withTotals($data));

        return redirect()->route('sales-documents.show', $document)->with('success', SalesDocument::TYPES[$document->type] . ' created.');
    }

    public function show(SalesDocument $document): View
    {
        $this->guard($document);
        $organization = $this->organization();

        return view('modules.sales-documents.show', [
            'document' => $document,
            'statuses' => SalesDocument::STATUSES,
            'businessName' => (string) ($organization?->name ?? 'Lead365'),
            'businessGstin' => (string) ($organization?->gstin ?? ''),
            'businessAddress' => trim(implode(', ', array_filter([$organization?->city, $organization?->state]))) . ($organization?->phone ? ' · ' . $organization->phone : ''),
            'waLink' => 'https://wa.me/' . preg_replace('/\D+/', '', (string) $document->customer_phone) . '?text=' . rawurlencode($document->waMessage((string) ($organization?->name ?? ''))),
        ]);
    }

    public function edit(SalesDocument $document): View
    {
        $this->guard($document);
        abort_if(in_array($document->status, ['paid', 'cancelled'], true), 403, 'Paid or cancelled documents cannot be edited.');

        return $this->form($document);
    }

    public function update(Request $request, SalesDocument $document): RedirectResponse
    {
        $this->guard($document);
        abort_if(in_array($document->status, ['paid', 'cancelled'], true), 403, 'Paid or cancelled documents cannot be edited.');

        $data = $this->validated($request);
        $document->update($this->withTotals($data));

        return redirect()->route('sales-documents.show', $document)->with('success', 'Document updated.');
    }

    public function status(Request $request, SalesDocument $document): RedirectResponse
    {
        $this->guard($document);
        $status = (string) $request->input('status');
        $allowed = $document->type === 'quotation' ? ['draft', 'sent', 'accepted', 'cancelled'] : ['draft', 'sent', 'paid', 'cancelled'];
        abort_unless(in_array($status, $allowed, true), 422);

        $document->update(['status' => $status, 'paid_at' => $status === 'paid' ? now() : null]);

        return back()->with('success', 'Status updated to ' . (SalesDocument::STATUSES[$status] ?? $status) . '.');
    }

    /** Quotation → invoice copy with the next invoice number. */
    public function convert(SalesDocument $document): RedirectResponse
    {
        $this->guard($document);
        abort_unless($document->type === 'quotation', 422);

        $attributes = $document->only(array_keys($document->getAttributes()));
        unset($attributes['id'], $attributes['created_at'], $attributes['updated_at']);
        $attributes['type'] = 'invoice';
        $attributes['number'] = $this->nextNumber('invoice');
        $attributes['status'] = 'draft';
        $attributes['document_date'] = now()->toDateString();
        $attributes['due_date'] = now()->addDays(15)->toDateString();
        $attributes['paid_at'] = null;
        $attributes['items'] = json_encode($document->items);

        $invoice = SalesDocument::create($attributes);
        $document->update(['status' => 'accepted']);

        return redirect()->route('sales-documents.show', $invoice)->with('success', 'Invoice ' . $invoice->number . ' created from quotation ' . $document->number . '.');
    }

    public function destroy(SalesDocument $document): RedirectResponse
    {
        $this->guard($document);
        $document->delete();

        return redirect()->route('sales-documents.index', ['type' => $document->type])->with('success', 'Document deleted.');
    }

    protected function form(SalesDocument $document): View
    {
        return view('modules.sales-documents.form', [
            'document' => $document,
            'types' => SalesDocument::TYPES,
            'isEdit' => $document->exists,
        ]);
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'in:invoice,quotation'],
            'document_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:document_date'],
            'customer_name' => ['required', 'string', 'max:160'],
            'customer_phone' => ['nullable', 'string', 'max:24'],
            'customer_email' => ['nullable', 'email', 'max:160'],
            'customer_gstin' => ['nullable', 'string', 'max:20'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'items.*.rate' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'items.*.gst' => ['nullable', 'numeric', 'in:0,5,12,18,28'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    /** Drop empty lines, round money and compute subtotal / GST / total on the server. */
    protected function withTotals(array $data): array
    {
        $items = [];
        foreach ($data['items'] as $item) {
            if (trim((string) ($item['description'] ?? '')) === '') {
                continue;
            }
            $qty = (float) $item['qty'];
            $rate = (float) $item['rate'];
            $gst = (float) ($item['gst'] ?? 0);
            $items[] = ['description' => trim($item['description']), 'qty' => $qty, 'rate' => $rate, 'gst' => $gst, 'amount' => round($qty * $rate, 2)];
        }
        abort_if($items === [], 422, 'Add at least one line item.');

        $subtotal = round(array_sum(array_column($items, 'amount')), 2);
        $tax = round(array_sum(array_map(fn ($item) => $item['amount'] * $item['gst'] / 100, $items)), 2);

        $data['items'] = $items;
        $data['subtotal'] = $subtotal;
        $data['tax_amount'] = $tax;
        $data['total'] = round($subtotal + $tax, 2);
        $data['customer_phone'] = preg_replace('/\D+/', '', (string) ($data['customer_phone'] ?? '')) ?: null;

        return $data;
    }

    /** INV-0001 / QT-0001 — next number for this workspace and type. */
    protected function nextNumber(string $type): string
    {
        $prefix = $type === 'quotation' ? 'QT' : 'INV';
        $latest = SalesDocument::where('organization_id', $this->orgId())->where('type', $type)->latest('id')->first();
        $last = $latest ? (int) preg_replace('/\D+/', '', (string) $latest->number) : 0;

        return $prefix . '-' . str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }
}
