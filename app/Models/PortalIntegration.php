<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PortalIntegration extends Model
{
    public const PORTALS = [
        'magicbricks' => ['name' => 'MagicBricks', 'icon' => 'building'],
        'justdial' => ['name' => 'JustDial', 'icon' => 'book-open'],
    ];

    protected $fillable = [
        'organization_id',
        'portal',
        'webhook_token',
        'webhook_secret',
        'is_active',
        'last_webhook_at',
        'total_leads',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_webhook_at' => 'datetime',
    ];

    protected $hidden = ['webhook_secret'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Get (or create) the integration for an organization + portal.
     */
    public static function forOrganization(int $organizationId, string $portal): self
    {
        return static::firstOrCreate(
            ['organization_id' => $organizationId, 'portal' => $portal],
            [
                'webhook_token' => Str::random(40),
                'webhook_secret' => encrypt(Str::random(40)),
            ]
        );
    }

    public function regenerate(): void
    {
        $this->update([
            'webhook_token' => Str::random(40),
            'webhook_secret' => encrypt(Str::random(40)),
        ]);
    }

    public function webhookUrl(): string
    {
        return route('portal.webhook', ['portal' => $this->portal, 'token' => $this->webhook_token]);
    }

    public function decryptedSecret(): ?string
    {
        try {
            return decrypt($this->webhook_secret);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
