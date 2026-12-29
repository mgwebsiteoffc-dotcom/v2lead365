<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One intent event on a lead, with the points it moved the score by. */
class LeadSignal extends Model
{
    protected $table = 'lead_signals';

    protected $fillable = ['lead_id', 'user_id', 'key', 'label', 'points', 'meta'];

    protected $casts = ['meta' => 'array', 'points' => 'integer'];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }
}
