<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = [
        'organization_id',
        'user_id',
        'name',
        'token',
        'permissions',
        'last_used_at',
        'expires_at',
        'is_active',
    ];

    protected $casts = [
        'permissions' => 'array',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected $hidden = ['token'];

    public static function generate(
        int $organizationId,
        int $userId,
        string $name,
        array $permissions = ['*']
    ): self {
        return self::create([
            'organization_id' => $organizationId,
            'user_id' => $userId,
            'name' => $name,
            'token' => 'lf_' . Str::random(60),
            'permissions' => $permissions,
            'is_active' => true,
        ]);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasPermission(string $permission): bool
    {
        $permissions = $this->permissions ?? ['*'];
        return in_array('*', $permissions) || in_array($permission, $permissions);
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }
}