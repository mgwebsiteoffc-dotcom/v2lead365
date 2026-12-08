<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Meeting extends Model
{
    protected $fillable = ['organization_id', 'lead_id', 'created_by', 'title', 'contact_name', 'contact_phone', 'location', 'starts_at', 'ends_at', 'notes', 'status'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public const STATUSES = ['scheduled' => 'Scheduled', 'done' => 'Done', 'cancelled' => 'Cancelled'];
}
