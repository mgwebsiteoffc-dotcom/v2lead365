<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One row in the add-on marketplace (Super Admin → Add-ons).
 */
class Addon extends Model
{
    public const PERIODS = ['month' => 'per month', 'year' => 'per year', 'one_time' => 'one-time'];

    protected $fillable = [
        'key', 'name', 'tagline', 'description', 'price', 'currency', 'period', 'icon',
        'features', 'popular', 'status', 'sort_order', 'gates_module',
    ];

    protected $casts = [
        'features' => 'array',
        'popular' => 'boolean',
        'price' => 'decimal:2',
    ];

    public function scopeLive($query)
    {
        return $query->where('status', 'live')->orderBy('sort_order')->orderBy('name');
    }

    /** "₹1,999 / month" — the price line shown on cards and invoices. */
    public function priceLabel(): string
    {
        $amount = number_format((float) $this->price);

        return match ($this->period) {
            'year' => "₹{$amount} / year",
            'one_time' => "₹{$amount} one-time",
            default => "₹{$amount} / month",
        };
    }

    public function periodLabel(): string
    {
        return self::PERIODS[$this->period] ?? self::PERIODS['month'];
    }
}
