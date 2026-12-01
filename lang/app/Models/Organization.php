<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Organization extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'industry',
        'phone',
        'email',
        'website',
        'city',
        'state',
        'country',
        'gstin',
        'logo',
        'plan',
        'leads_count',
        'plan_expires_at',
        'is_active',
        'settings',
    ];

    protected $casts = [
        'settings' => 'array',
        'plan_expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Organization $organization) {
            if (empty($organization->slug)) {
                $organization->slug = Str::slug($organization->name) . '-' . Str::random(6);
            }
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function pipelineStages(): HasMany
    {
        return $this->hasMany(PipelineStage::class)->orderBy('position');
    }

    public function forms(): HasMany
    {
        return $this->hasMany(LeadForm::class);
    }

    public function widgets(): HasMany
    {
        return $this->hasMany(Widget::class);
    }

    public function metaIntegrations(): HasMany
    {
        return $this->hasMany(MetaIntegration::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function getPlanLimits(): array
    {
        $plan = $this->plan ?: 'free';
        $limits = config('leadflow.plans.' . $plan);

        // Fall back to the free plan if the org has an unknown/blank plan.
        if (!is_array($limits) || !array_key_exists('leads_limit', $limits)) {
            $limits = config('leadflow.plans.free');
        }

        return $limits;
    }

    public function canAddLead(): bool
    {
        $limits = $this->getPlanLimits();
        if ($limits['leads_limit'] === -1) return true;
        return $this->leads_count < $limits['leads_limit'];
    }

    public function canAddUser(): bool
    {
        $limits = $this->getPlanLimits();
        if ($limits['users_limit'] === -1) return true;
        return $this->users()->count() < $limits['users_limit'];
    }

    public function isOnPlan(string $plan): bool
    {
        return $this->plan === $plan;
    }

    public function isPlanActive(): bool
    {
        if ($this->plan === 'free') return true;
        return $this->plan_expires_at && $this->plan_expires_at->isFuture();
    }
}