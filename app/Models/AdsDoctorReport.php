<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdsDoctorReport extends Model
{
    protected $table = 'ads_doctor_reports';

    protected $fillable = ['user_id', 'week_of', 'insights', 'applied', 'sent'];

    protected $casts = ['week_of' => 'date', 'insights' => 'array', 'applied' => 'array', 'sent' => 'boolean'];
}
