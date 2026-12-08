<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class StaffProfile extends Model
{
    protected $fillable = ['organization_id', 'user_id', 'designation', 'department', 'joining_date', 'monthly_salary', 'location', 'monthly_leave_days'];

    protected $casts = ['joining_date' => 'date'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
