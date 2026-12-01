<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetaIntegration extends Model
{
    protected $fillable = [
        'organization_id',
        'page_id',
        'page_name',
        'ad_account_id',
        'ad_accounts',
        'selected_ad_account_id',
        'access_token',
        'page_access_token',
        'token_expires_at',
        'subscribed_forms',
        'selected_form_ids',
        'available_forms',
        'subscribed_pages',
        'is_active',
        'last_sync_at',
        'last_full_sync_at',
        'total_leads_synced',
    ];

    protected $casts = [
        'subscribed_forms' => 'array',
        'selected_form_ids' => 'array',
        'available_forms' => 'array',
        'ad_accounts' => 'array',
        'subscribed_pages' => 'array',
        'token_expires_at' => 'datetime',
        'last_sync_at' => 'datetime',
        'last_full_sync_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected $hidden = [
        'access_token',
        'page_access_token',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(MetaSyncLog::class)->latest();
    }

    /**
     * Check if a form ID is selected for sync
     */
    public function isFormSelected(string $formId): bool
    {
        $selected = $this->selected_form_ids ?? [];
        // If no forms selected, sync all
        if (empty($selected)) return true;
        return in_array($formId, $selected);
    }

    /**
     * Get selected form names
     */
    public function getSelectedFormNames(): array
    {
        $selected = $this->selected_form_ids ?? [];
        $available = $this->available_forms ?? [];

        if (empty($selected)) return ['All forms'];

        $names = [];
        foreach ($available as $form) {
            if (in_array($form['id'] ?? '', $selected)) {
                $names[] = $form['name'] ?? $form['id'];
            }
        }

        return $names;
    }
}