<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletTransaction extends Model
{
    protected $fillable = [
        'wallet_id',
        'organization_id',
        'type',
        'status',
        'amount',
        'balance_after',
        'reference_type',
        'reference_id',
        'description',
        'meta',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'meta' => 'array',
    ];

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Manual adjustments are made by a super admin, a separate auth guard/
     * table from User — resolved manually rather than as an Eloquent
     * relation since created_by has no FK constraint.
     */
    public function getCreatedByAdminAttribute(): ?SuperAdmin
    {
        return $this->created_by ? SuperAdmin::find($this->created_by) : null;
    }
}
