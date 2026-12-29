<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Per-organisation AI balance — topped up by the business, spent by AI features. */
class AiWallet extends Model
{
    protected $table = 'ai_wallets';

    protected $fillable = ['organization_id', 'balance', 'currency'];

    protected $casts = ['balance' => 'decimal:2'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(AiWalletTransaction::class, 'organization_id', 'organization_id')->latest();
    }
}
