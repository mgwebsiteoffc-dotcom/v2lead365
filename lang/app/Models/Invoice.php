<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $fillable = [
        'organization_id',
        'payment_id',
        'invoice_number',
        'subtotal',
        'tax_amount',
        'total',
        'tax_rate',
        'gstin',
        'plan_name',
        'billing_cycle',
        'status',
        'issued_at',
        'paid_at',
        'line_items',
        'billing_address',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'paid_at' => 'datetime',
        'line_items' => 'array',
        'billing_address' => 'array',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function getFormattedTotalAttribute(): string
    {
        return '₹' . number_format($this->total, 0);
    }
}