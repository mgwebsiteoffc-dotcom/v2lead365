<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappFlowTemplate extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'industry',
        'description',
        'screens',
    ];

    protected $casts = [
        'screens' => 'array',
    ];
}