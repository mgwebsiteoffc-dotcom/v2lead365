<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $table = 'attendance';

    protected $fillable = ['organization_id', 'user_id', 'date', 'status', 'note'];

    protected $casts = ['date' => 'date'];

    public const STATUSES = ['present' => 'Present', 'absent' => 'Absent', 'leave' => 'Leave', 'half_day' => 'Half day'];
}
