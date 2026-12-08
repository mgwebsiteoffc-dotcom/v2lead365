<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class PayrollRun extends Model
{
    protected $fillable = ['organization_id', 'month', 'status', 'created_by'];

    public function items()
    {
        return $this->hasMany(PayrollItem::class);
    }
}
