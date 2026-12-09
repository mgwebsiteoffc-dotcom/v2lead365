<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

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