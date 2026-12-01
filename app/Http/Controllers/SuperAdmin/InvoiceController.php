<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $query = Invoice::with('organization')->latest('issued_at');

        if ($request->filled('organization_id')) {
            $query->where('organization_id', $request->organization_id);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('invoice_number', 'like', "%{$s}%")
                  ->orWhereHas('organization', fn ($o) => $o->where('name', 'like', "%{$s}%"));
            });
        }

        $totalRevenue = (clone $query)->reorder()->sum('total');
        $invoices = $query->paginate(25)->withQueryString();

        return view('super-admin.invoices.index', compact('invoices', 'totalRevenue'));
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['organization', 'payment']);

        return view('super-admin.invoices.show', compact('invoice'));
    }

    public function download(Invoice $invoice)
    {
        $invoice->load(['organization', 'payment']);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('billing.invoice-pdf', compact('invoice'))
            ->download('Invoice-' . $invoice->invoice_number . '.pdf');
    }
}
