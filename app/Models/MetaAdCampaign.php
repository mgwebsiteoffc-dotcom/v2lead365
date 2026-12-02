<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A click-to-WhatsApp ad campaign created from the dashboard. Mirrors the
 * Meta objects it owns (campaign → ad set → creative → ad) and keeps the
 * last synced insights so the list page can show spend, clicks, conversations.
 */
class MetaAdCampaign extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHING = 'publishing';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_ERROR = 'error';

    public const STATUS_DELETED = 'deleted';

    public const OBJECTIVES = [
        'OUTCOME_ENGAGEMENT' => 'Engagement (messages) — recommended for click-to-WhatsApp',
        'OUTCOME_LEADS' => 'Leads',
        'OUTCOME_SALES' => 'Sales',
        'OUTCOME_TRAFFIC' => 'Traffic',
    ];

    protected $fillable = [
        'organization_id',
        'meta_integration_id',
        'created_by',
        'page_id',
        'page_name',
        'ad_account_id',
        'ad_account_name',
        'whatsapp_phone',
        'name',
        'objective',
        'publish_mode',
        'currency',
        'status',
        'effective_status',
        'last_error',
        'meta_campaign_id',
        'meta_adset_id',
        'meta_creative_id',
        'meta_ad_id',
        'image_hash',
        'budget_type',
        'budget_amount',
        'start_date',
        'end_date',
        'timezone',
        'targeting',
        'creative',
        'spend',
        'impressions',
        'clicks',
        'conversations',
        'published_at',
        'last_synced_at',
    ];

    protected $casts = [
        'targeting' => 'array',
        'creative' => 'array',
        'budget_amount' => 'integer',
        'impressions' => 'integer',
        'clicks' => 'integer',
        'conversations' => 'integer',
        'spend' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'published_at' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    // ──────────────────────────────────
    // Relationships
    // ──────────────────────────────────

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function integration(): BelongsTo
    {
        return $this->belongsTo(MetaIntegration::class, 'meta_integration_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ──────────────────────────────────
    // Scopes
    // ──────────────────────────────────

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('meta_ad_id');
    }

    // ──────────────────────────────────
    // Accessors / helpers
    // ──────────────────────────────────

    /** "act_<id>" as the Marketing API expects in URLs. */
    public function actId(): string
    {
        $id = preg_replace('/\D+/', '', (string) $this->ad_account_id);

        return 'act_' . $id;
    }

    /** Digits-only phone with country code, e.g. 919876543210. */
    public function phoneDigits(): string
    {
        return preg_replace('/\D+/', '', (string) $this->whatsapp_phone) ?: '';
    }

    public function isPublished(): bool
    {
        return !empty($this->meta_ad_id);
    }

    /** Published and currently delivering according to Meta. */
    public function isLive(): bool
    {
        return $this->isPublished() && strtoupper((string) $this->effective_status) === 'ACTIVE';
    }

    public function budgetLabel(): string
    {
        $amount = (float) $this->budget_amount;
        $decimals = fmod($amount, 1.0) !== 0.0 ? 2 : 0;

        return $this->currencySymbol() . number_format($amount, $decimals) . ($this->budget_type === 'daily' ? ' / day' : ' total');
    }

    /** Estimated total spend for the planned duration (daily budget × days, capped to ≤ 365 days). */
    public function estimatedTotal(): ?float
    {
        if ($this->budget_amount <= 0) {
            return null;
        }

        if ($this->budget_type === 'lifetime') {
            return (float) $this->budget_amount;
        }

        if (!$this->end_date) {
            return null;
        }

        $start = $this->start_date ?: now()->startOfDay();

        return (float) $this->budget_amount * max(1, min(365, $start->diffInDays($this->end_date) + 1));
    }

    public function daysPlanned(): ?int
    {
        if ($this->budget_type === 'lifetime' || !$this->end_date) {
            return null;
        }

        return max(1, ($this->start_date ?: now()->startOfDay())->diffInDays($this->end_date) + 1);
    }

    public function currencySymbol(): string
    {
        return match (strtoupper((string) $this->currency)) {
            'INR' => '₹',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'AED' => 'AED ',
            default => strtoupper((string) $this->currency) . ' ',
        };
    }

    public function costPerConversation(): ?float
    {
        return $this->conversations > 0 ? round((float) $this->spend / $this->conversations, 2) : null;
    }

    public function statusBadge(): array
    {
        $effective = strtoupper((string) $this->effective_status);

        if ($this->status === self::STATUS_ERROR) {
            return ['label' => 'Needs attention', 'class' => 'bg-red-50 text-red-700 ring-red-100'];
        }

        if ($this->status === self::STATUS_PUBLISHING) {
            return ['label' => 'Publishing…', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100'];
        }

        if ($this->status === self::STATUS_DRAFT) {
            return ['label' => 'Draft', 'class' => 'bg-gray-100 text-gray-600 ring-gray-200'];
        }

        return match ($effective) {
            'ACTIVE' => ['label' => 'Active', 'class' => 'bg-emerald-50 text-emerald-700 ring-emerald-100'],
            'IN_PROCESS', 'PENDING_REVIEW' => ['label' => 'In review', 'class' => 'bg-blue-50 text-blue-700 ring-blue-100'],
            'DISAPPROVED', 'WITH_ISSUES' => ['label' => 'Rejected', 'class' => 'bg-red-50 text-red-700 ring-red-100'],
            'PAUSED', 'ADSET_PAUSED', 'CAMPAIGN_PAUSED' => ['label' => 'Paused', 'class' => 'bg-gray-100 text-gray-600 ring-gray-200'],
            'DELETED', 'ARCHIVED' => ['label' => 'Deleted', 'class' => 'bg-gray-100 text-gray-500 ring-gray-200'],
            default => ['label' => $this->status === self::STATUS_ACTIVE ? 'Active' : ucfirst($this->status), 'class' => 'bg-emerald-50 text-emerald-700 ring-emerald-100'],
        };
    }

    public function targetingSummary(): string
    {
        $targeting = is_array($this->targeting) ? $this->targeting : [];
        $countries = array_map('strtoupper', array_filter((array) ($targeting['countries'] ?? [])));
        $parts = [];

        $parts[] = $countries ? implode(', ', $countries) : 'All countries';
        $ageMin = (int) ($targeting['age_min'] ?? 18);
        $ageMax = (int) ($targeting['age_max'] ?? 65);
        $parts[] = $ageMax >= 65 ? "{$ageMin}+" : "{$ageMin}–{$ageMax}";
        $genders = array_map('intval', array_filter((array) ($targeting['genders'] ?? [])));
        $parts[] = match (true) {
            count($genders) === 1 && in_array(1, $genders, true) => 'Men',
            count($genders) === 1 && in_array(2, $genders, true) => 'Women',
            default => 'All genders',
        };

        return implode(' · ', $parts);
    }
}
