<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiQualificationQuestion extends Model
{
    protected $table = 'ai_qualification_questions';

    protected $fillable = ['ai_qualification_setting_id', 'type', 'question', 'options', 'sort'];

    protected $casts = ['options' => 'array'];

    public function settings()
    {
        return $this->belongsTo(AiQualificationSettings::class, 'ai_qualification_setting_id');
    }
}
