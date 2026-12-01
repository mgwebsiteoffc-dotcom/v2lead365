<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'plan_key',
        'description',
        'monthly_price',
        'annual_price',
        'leads_limit',
        'users_limit',
        'forms_limit',
        'widgets_limit',
        'features',
        'razorpay_monthly_plan_id',
        'razorpay_annual_plan_id',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'features' => 'array',
        'is_active' => 'boolean',
        'monthly_price' => 'decimal:2',
        'annual_price' => 'decimal:2',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function getAnnualSavingsAttribute(): float
    {
        $monthlyTotal = $this->monthly_price * 12;
        return $monthlyTotal - $this->annual_price;
    }

    public function getAnnualSavingsPercentAttribute(): float
    {
        if ($this->monthly_price <= 0) return 0;
        return round(($this->annual_savings / ($this->monthly_price * 12)) * 100);
    }

    public function getFormattedMonthlyPriceAttribute(): string
    {
        return '₹' . number_format($this->monthly_price, 0);
    }

    public function getFormattedAnnualPriceAttribute(): string
    {
        return '₹' . number_format($this->annual_price, 0);
    }

    public function getRazorpayPlanId(string $cycle): ?string
    {
        return $cycle === 'annual'
            ? $this->razorpay_annual_plan_id
            : $this->razorpay_monthly_plan_id;
    }
}