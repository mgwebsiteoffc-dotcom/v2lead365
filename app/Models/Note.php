<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Note extends Model
{
    protected $fillable = ['organization_id', 'user_id', 'lead_id', 'title', 'body', 'pinned'];

    protected $casts = ['pinned' => 'boolean'];
}
