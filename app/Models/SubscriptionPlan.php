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
        'meta_pages_limit',
        'features',
        'integrations',
        'addons',
        'razorpay_monthly_plan_id',
        'razorpay_annual_plan_id',
        'is_active',
        'trial_enabled',
        'trial_price',
        'trial_days',
        'sort_order',
    ];

    protected $casts = [
        'features' => 'array',
        'integrations' => 'array',
        'addons' => 'array',
        'is_active' => 'boolean',
        'trial_enabled' => 'boolean',
        'trial_price' => 'decimal:2',
        'monthly_price' => 'decimal:2',
        'annual_price' => 'decimal:2',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * The plan currently offered as the paid website trial (null when trials are off).
     */
    public static function trialPlan(): ?self
    {
        return static::where('trial_enabled', true)
            ->where('trial_price', '>', 0)
            ->where('trial_days', '>', 0)
            ->orderBy('sort_order')
            ->first();
    }

    public function getTrialPriceLabelAttribute(): string
    {
        return '₹' . rtrim(rtrim(number_format((float) $this->trial_price, 2), '0'), '.');
    }

    /** Keys of the add-ons (marketplace) this plan package includes. */
    public function includedAddons(): array
    {
        return is_array($this->addons) ? array_values(array_filter($this->addons, 'is_string')) : [];
    }

    public function includesAddon(string $key): bool
    {
        return in_array($key, $this->includedAddons(), true);
    }

    public function allowsIntegration(string $key): bool
    {
        // NULL means the plan has never been restricted
        return $this->integrations === null || in_array($key, $this->integrations, true);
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