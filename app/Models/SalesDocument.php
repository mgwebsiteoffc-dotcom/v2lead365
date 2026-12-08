<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesDocument extends Model
{
    protected $fillable = ['organization_id', 'lead_id', 'created_by', 'type', 'number', 'document_date', 'due_date', 'customer_name', 'customer_phone', 'customer_email', 'customer_gstin', 'items', 'subtotal', 'tax_amount', 'total', 'status', 'note', 'paid_at'];

    protected $casts = ['items' => 'array', 'document_date' => 'date', 'due_date' => 'date', 'paid_at' => 'datetime', 'subtotal' => 'float', 'tax_amount' => 'float', 'total' => 'float'];

    public const TYPES = ['invoice' => 'Invoice', 'quotation' => 'Quotation'];

    public const STATUSES = ['draft' => 'Draft', 'sent' => 'Sent', 'paid' => 'Paid', 'accepted' => 'Accepted', 'cancelled' => 'Cancelled'];

    public function items()
    {
        return array_values(array_filter((array) ($this->items ?? []), fn ($item) => is_array($item) && !empty($item['description'])));
    }

    public function isGst(): bool
    {
        return filled($this->customer_gstin);
    }

    public function waMessage(string $businessName = ''): string
    {
        return ($this->type === 'quotation' ? 'Quotation' : 'Invoice') . ' ' . $this->number . ' - ' . ($businessName ?: 'Lead365') . "\n"
            . 'For: ' . $this->customer_name . "\n"
            . 'Total: ₹' . number_format((float) $this->total, 2) . "\n"
            . 'Due date: ' . ($this->due_date?->format('d M Y') ?? '—') . "\n"
            . 'Thank you for your business!';
    }
}
