<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoogleAdsIntegration extends Model
{
    protected $fillable = [
        'organization_id',
        'google_email',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'accessible_accounts',
        'customer_id',
        'customer_name',
        'login_customer_id',
        'currency_code',
        'time_zone',
        'available_forms',
        'selected_form_ids',
        'conversion_actions',
        'webhook_token',
        'webhook_key',
        'webhook_verified_at',
        'last_webhook_at',
        'status',
        'last_error',
        'is_active',
        'last_sync_at',
        'last_full_sync_at',
        'total_leads_synced',
    ];

    protected $casts = [
        'accessible_accounts' => 'array',
        'available_forms' => 'array',
        'selected_form_ids' => 'array',
        'conversion_actions' => 'array',
        'token_expires_at' => 'datetime',
        'webhook_verified_at' => 'datetime',
        'last_webhook_at' => 'datetime',
        'last_sync_at' => 'datetime',
        'last_full_sync_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected $hidden = [
        'access_token',
        'refresh_token',
        'webhook_key',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(GoogleAdsSyncLog::class)->latest();
    }

    public function needsReauth(): bool
    {
        return $this->status === 'reauth_required';
    }

    public function hasAccountSelected(): bool
    {
        return !empty($this->customer_id);
    }

    /**
     * Webhook URL to paste into the Google Ads lead form asset.
     */
    public function webhookUrl(): string
    {
        return route('google-ads.webhook', ['token' => $this->webhook_token]);
    }

    public function decryptedWebhookKey(): ?string
    {
        try {
            return decrypt($this->webhook_key);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Empty selection = accept every form.
     */
    public function isFormSelected(?string $formId): bool
    {
        $selected = $this->selected_form_ids ?? [];
        if (empty($selected) || !$formId) return true;
        return in_array((string) $formId, array_map('strval', $selected), true);
    }

    public function getFormName(?string $formId): ?string
    {
        foreach ($this->available_forms ?? [] as $form) {
            if ((string) ($form['id'] ?? '') === (string) $formId) {
                return $form['name'] ?? null;
            }
        }
        return null;
    }
}
