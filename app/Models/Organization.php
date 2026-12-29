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

    public function bookingSetting(): HasOne
    {
        return $this->hasOne(\App\Models\BookingSetting::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(\App\Models\Booking::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(\App\Models\Referral::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    /** Prepaid AI balance (AI features debit this; businesses top it up via Razorpay). */
    public function aiWallet(): HasOne
    {
        return $this->hasOne(\App\Models\AiWallet::class);
    }

    /**
     * The DB plan row matching this organization's plan key (admin-managed).
     */
    public function planModel(): ?SubscriptionPlan
    {
        $key = $this->plan ?: 'free';

        return SubscriptionPlan::where('plan_key', $key)->orderByDesc('is_active')->orderBy('sort_order')->first();
    }

    public function hasIntegration(string $integration): bool
    {
        $plan = $this->planModel();

        // Unknown plan row: don't lock customers out
        return $plan ? $plan->allowsIntegration($integration) : true;
    }

    /**
     * Plan explicitly lists this integration (NULL = plan never restricted = not an
     * explicit grant). Used for paid add-ons that must be granted, never implied.
     */
    public function hasExplicitIntegration(string $integration): bool
    {
        $plan = $this->planModel();

        return $plan && is_array($plan->integrations) && in_array($integration, $plan->integrations, true);
    }

    /**
     * Add-ons switched on for this organisation (config('leadflow.addons') keys),
     * stored under settings.addons[key] = ['enabled' => bool, 'since' => iso, 'price' => float].
     */
    public function addonEnabled(string $key): bool
    {
        $addons = is_array($this->settings['addons'] ?? null) ? $this->settings['addons'] : [];

        return !empty($addons[$key]['enabled'] ?? false);
    }

    public function addons(): array
    {
        return is_array($this->settings['addons'] ?? null) ? $this->settings['addons'] : [];
    }

    public function setAddon(string $key, bool $enabled, ?float $price = null): void
    {
        $settings = is_array($this->settings) ? $this->settings : [];
        $addons = is_array($settings['addons'] ?? null) ? $settings['addons'] : [];

        $addons[$key] = [
            'enabled' => $enabled,
            'since' => $enabled ? now()->toIso8601String() : ($addons[$key]['since'] ?? null),
            'price' => $price ?? ($addons[$key]['price'] ?? null),
        ];
        $settings['addons'] = $addons;

        $this->update(['settings' => $settings]);
    }

    /** Add-on access: switched on for this organisation, or included explicitly by its plan. */
    public function hasAddon(string $key): bool
    {
        return $this->addonEnabled($key) || $this->hasExplicitIntegration($key);
    }

    /** WhatsApp Ads (campaign builder): the paid add-on, or included by the plan explicitly. */
    public function hasWhatsappAds(): bool
    {
        return $this->hasAddon('whatsapp_ads');
    }

    /**
     * Module availability for this workspace (config('leadflow.modules')). A module is
     * available when it is live and the Super Admin has not switched it off for the
     * organisation (settings.modules_disabled[]).
     */
    public function hasModule(string $key): bool
    {
        $module = config("leadflow.modules.{$key}");

        if (!is_array($module) || ($module['status'] ?? 'live') !== 'live') {
            return false;
        }

        // Switched off for every customer by the Super Admin → unavailable here too.
        if (!\App\Support\PlatformModules::isEnabled($key)) {
            return false;
        }

        return !in_array($key, $this->disabledModules(), true);
    }

    public function disabledModules(): array
    {
        $disabled = is_array($this->settings['modules_disabled'] ?? null) ? $this->settings['modules_disabled'] : [];

        return array_values(array_filter($disabled, 'is_string'));
    }

    public function setModuleEnabled(string $key, bool $enabled): void
    {
        $settings = is_array($this->settings) ? $this->settings : [];
        $disabled = is_array($settings['modules_disabled'] ?? null) ? $settings['modules_disabled'] : [];
        $disabled = array_values(array_diff($disabled, [$key]));

        if (!$enabled) {
            $disabled[] = $key;
        }

        $settings['modules_disabled'] = $disabled;
        $this->update(['settings' => $settings]);
    }

    /** When the organisation last asked for an add-on (settings.addon_requests[key] = iso). */
    public function addonRequestedAt(string $key): ?string
    {
        $requests = is_array($this->settings['addon_requests'] ?? null) ? $this->settings['addon_requests'] : [];

        return is_string($requests[$key] ?? null) ? $requests[$key] : null;
    }

    public function markAddonRequested(string $key): void
    {
        $settings = is_array($this->settings) ? $this->settings : [];
        $requests = is_array($settings['addon_requests'] ?? null) ? $settings['addon_requests'] : [];
        $requests[$key] = now()->toIso8601String();
        $settings['addon_requests'] = $requests;

        $this->update(['settings' => $settings]);
    }

    public function getPlanLimits(): array
    {
        $plan = $this->plan ?: 'free';
        $limits = config('leadflow.plans.' . $plan);

        // Admin-managed plans (Super Admin > Plans) override the static config.
        if ($dbPlan = $this->planModel()) {
            $limits = array_merge(is_array($limits) ? $limits : config('leadflow.plans.free'), [
                'name' => $dbPlan->name,
                'price' => (float) $dbPlan->monthly_price,
                'leads_limit' => (int) $dbPlan->leads_limit,
                'users_limit' => (int) $dbPlan->users_limit,
                'forms_limit' => (int) $dbPlan->forms_limit,
                'widgets_limit' => (int) $dbPlan->widgets_limit,
                'meta_pages_limit' => (int) ($dbPlan->meta_pages_limit ?? 1),
            ]);
        }

        // Fall back to the free plan if the org has an unknown/blank plan.
        if (!is_array($limits) || !array_key_exists('leads_limit', $limits)) {
            $limits = config('leadflow.plans.free');
        }

        return $limits;
    }

    /**
     * Facebook Pages this organization may keep connected (-1 = unlimited).
     */
    public function metaPagesLimit(): int
    {
        return (int) ($this->getPlanLimits()['meta_pages_limit'] ?? 1);
    }

    public function activeMetaPagesCount(): int
    {
        return $this->metaIntegrations()->where('is_active', true)->count();
    }

    public function canConnectMetaPages(int $additional = 1): bool
    {
        $limit = $this->metaPagesLimit();

        return $limit === -1 || ($this->activeMetaPagesCount() + $additional) <= $limit;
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