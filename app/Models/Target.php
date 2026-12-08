<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Target extends Model
{
    protected $fillable = ['organization_id', 'user_id', 'period', 'metric', 'target', 'created_by'];

    protected $casts = ['target' => 'float'];

    public const METRICS = ['deals' => 'Deals won', 'revenue' => 'Revenue (₹)', 'calls' => 'Calls made'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
