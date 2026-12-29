<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\HasDatabaseNotifications;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasDatabaseNotifications, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'name',
        'email',
        'phone',
        'email_verified_at',
        'phone_verified_at',
        'password',
        'avatar',
        'role',
        'module_access',
        'dashboard_modules',
        'default_module',
        'is_active',
        'otp',
        'otp_expires_at',
        'last_login_at',
        'notification_preferences',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'otp_expires_at' => 'datetime',
        'last_login_at' => 'datetime',
        'is_active' => 'boolean',
        'notification_preferences' => 'array',
        'module_access' => 'array',
        'dashboard_modules' => 'array',
        'password' => 'hashed',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_to');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }

    // --------------------------------------------------------------------
    // Business ownership, team and plan helpers used across the messaging,
    // campaign, contact and inbox modules.
    // --------------------------------------------------------------------

    public function team(): HasOne
    {
        return $this->hasOne(Team::class, 'user_id');
    }

    public function whatsappAccounts(): HasMany
    {
        return $this->hasMany(WhatsappAccount::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function walletTransactions(): HasManyThrough
    {
        return $this->hasManyThrough(WalletTransaction::class, Wallet::class, 'organization_id', 'wallet_id', 'organization_id', 'id');
    }

    /**
     * The user whose WhatsApp numbers, contacts and wallet this member works
     * under. Admins and managers own their data; an agent works under the owner
     * of the team they belong to, or under the organisation's admin.
     */
    public function getBusinessOwner(): ?self
    {
        if ($this->isManager()) {
            return $this;
        }

        $membership = TeamMember::where('member_user_id', $this->id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        if ($membership) {
            $owner = Team::find($membership->team_id)?->owner;
            if ($owner) {
                return $owner;
            }
        }

        $admin = $this->organization_id
            ? self::where('organization_id', $this->organization_id)->where('role', 'admin')->where('is_active', true)->orderBy('id')->first()
            : null;

        return $admin ?? $this;
    }

    public function canManageAllConversations(): bool
    {
        return $this->isManager();
    }

    public function isAgent(): bool
    {
        return $this->role === 'agent';
    }

    /**
     * The organisation's active subscription. When no subscription row exists
     * (plans are admin-managed from the organisation's plan key), one is built
     * from that plan so plan gates such as shared_inbox or ai_agents still work.
     */
    public function getActiveSubscription(): ?Subscription
    {
        $organization = $this->organization;

        if (! $organization) {
            return null;
        }

        $subscription = Subscription::where('organization_id', $organization->id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        if ($subscription) {
            return $subscription;
        }

        $plan = $organization->planModel();

        if (! $plan) {
            return null;
        }

        return (new Subscription)->forceFill([
            'organization_id' => $organization->id,
            'user_id' => $this->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
        ])->setRelation('plan', $plan);
    }

    /**
     * Plan limit check: true when the plan sets no limit for the feature, or
     * when usage this month is still below it. Unknown features are allowed.
     */
    public function canUseFeature(string $feature): bool
    {
        $plan = $this->getActiveSubscription()?->plan;
        $limit = $plan ? $plan->{$feature} : null;

        if ($limit === null || $limit === '' || (int) $limit === -1) {
            return true;
        }

        $used = $this->featureUsage($feature);

        return $used === null || $used < (int) $limit;
    }

    protected function featureUsage(string $feature): ?int
    {
        $ownerId = $this->getBusinessOwner()?->id ?? $this->id;
        $organizationId = $this->organization_id;

        return match ($feature) {
            'messages_per_month' => Message::where('user_id', $ownerId)
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->count(),
            'contacts_limit' => Contact::where('user_id', $ownerId)->count(),
            'leads_limit' => $organizationId ? Lead::where('organization_id', $organizationId)->count() : null,
            'users_limit' => $organizationId ? self::where('organization_id', $organizationId)->count() : null,
            default => null,
        };
    }

    /**
     * Module-based access (config('leadflow.modules')). Admins get everything; other
     * members use their explicit list (module_access) or the module's role defaults.
     */
    public function canAccessModule(string $key): bool
    {
        $organization = $this->organization;

        if (!$organization || !$organization->hasModule($key)) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        $access = $this->module_access;

        if (is_array($access)) {
            return in_array($key, $access, true);
        }

        return in_array($this->role, (array) config("leadflow.modules.{$key}.roles", ['admin', 'manager', 'agent']), true);
    }

    /** Modules this member can open right now (live modules only, in catalog order). */
    public function accessibleModules(): array
    {
        return array_keys(array_filter((array) config('leadflow.modules', []), fn ($module, $key) => is_array($module) && ($module['status'] ?? 'live') === 'live' && $this->canAccessModule((string) $key), ARRAY_FILTER_USE_BOTH));
    }

    /** Modules this member keeps on the dashboard (empty = every accessible module). */
    public function pinnedModules(): array
    {
        return array_values(array_filter(array_map('strval', (array) ($this->dashboard_modules ?? [])), fn ($key) => $this->canAccessModule($key)));
    }

    public function pinModules(array $keys): void
    {
        $allowed = $this->accessibleModules();
        $this->update(['dashboard_modules' => array_values(array_intersect($allowed, $keys))]);
    }

    /** The module that opens first for this member, if they can still access it. */
    public function defaultModule(): ?string
    {
        $key = (string) ($this->default_module ?? '');
        if ($key === '' || !in_array($key, $this->accessibleModules(), true)) {
            return null;
        }

        return $this->organization && !$this->organization->hasModule($key) ? null : $key;
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin']);
    }

    public function isManager(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'manager']);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function hasOtp(): bool
    {
        return $this->otp && $this->otp_expires_at && $this->otp_expires_at->isFuture();
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/' . $this->avatar);
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&color=3B82F6&background=EFF6FF';
    }
}