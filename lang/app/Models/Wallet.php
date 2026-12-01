<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = [
        'organization_id',
        'balance',
        'currency',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class)->latest();
    }

    /**
     * Balance minus any pending debit holds — what's actually safe to spend.
     */
    public function getAvailableBalanceAttribute(): float
    {
        $pendingHolds = $this->transactions()
            ->where('type', 'debit')
            ->where('status', 'pending')
            ->sum('amount');

        return (float) $this->balance - (float) $pendingHolds;
    }
}
