<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class PayrollItem extends Model
{
    protected $fillable = ['payroll_run_id', 'user_id', 'designation', 'monthly_salary', 'days_in_month', 'days_present', 'leave_days', 'net_pay'];
}
