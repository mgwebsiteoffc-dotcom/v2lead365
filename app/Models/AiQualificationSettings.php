<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Per-business AI qualification setup: which channels trigger the agent, which
 * language and tone it uses, when it hands a lead to a rep, and the questions
 * it asks. Knowledge lives on the linked AiAgent (knowledge sources + chunks).
 */
class AiQualificationSettings extends Model
{
    protected $table = 'ai_qualification_settings';

    protected $fillable = [
        'user_id', 'ai_agent_id', 'language', 'tone', 'hot_threshold', 'booking_url',
        'handover_phrases', 'trigger_meta_ads', 'trigger_website', 'trigger_whatsapp_ads',
        'trigger_imported', 'status',
    ];

    protected $casts = [
        'handover_phrases' => 'array',
        'trigger_meta_ads' => 'boolean',
        'trigger_website' => 'boolean',
        'trigger_whatsapp_ads' => 'boolean',
        'trigger_imported' => 'boolean',
        'status' => 'boolean',
        'hot_threshold' => 'integer',
    ];

    public const DEFAULT_HANDOVER = ['call me', 'human se baat karo', 'price batao', 'stop messaging', 'stop messages'];

    public const DEFAULT_QUESTIONS = [
        ['type' => 'choice', 'question' => 'Which option are you looking for?', 'options' => ['2 BHK', '3 BHK', 'Not sure yet']],
        ['type' => 'choice', 'question' => 'What is your budget range?', 'options' => ['Under 50L', '50L – 80L', '80L+']],
        ['type' => 'choice', 'question' => 'When do you plan to buy?', 'options' => ['This month', '1–3 months', 'Just exploring']],
        ['type' => 'text', 'question' => 'Which area do you prefer?', 'options' => null],
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function agent()
    {
        return $this->belongsTo(AiAgent::class, 'ai_agent_id');
    }

    public function questions()
    {
        return $this->hasMany(AiQualificationQuestion::class, 'ai_qualification_setting_id')->orderBy('sort');
    }
}
