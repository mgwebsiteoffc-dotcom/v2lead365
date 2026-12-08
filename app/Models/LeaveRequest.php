<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model
{
    protected $fillable = ['organization_id', 'user_id', 'from_date', 'to_date', 'reason', 'status', 'approved_by'];

    protected $casts = ['from_date' => 'date', 'to_date' => 'date'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function days(): int
    {
        return $this->from_date && $this->to_date ? max(1, $this->from_date->diffInDays($this->to_date) + 1) : 1;
    }
}
