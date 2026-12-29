<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowupSequenceStep extends Model
{
    protected $fillable = [
        'followup_sequence_id', 'position', 'offset_minutes', 'kind', 'label', 'message', 'ai_reword',
        'options', 'template_name', 'create_follow_up',
    ];

    protected $casts = ['ai_reword' => 'boolean', 'options' => 'array', 'create_follow_up' => 'boolean'];

    public function sequence()
    {
        return $this->belongsTo(FollowupSequence::class, 'followup_sequence_id');
    }
}
