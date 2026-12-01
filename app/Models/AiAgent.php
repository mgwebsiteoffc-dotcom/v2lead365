<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiAgent extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'whatsapp_account_id', 'name', 'system_prompt',
        'provider', 'use_own_key', 'gemini_model', 'gemini_api_key',
        'openrouter_model', 'openrouter_api_key',
        'temperature', 'status', 'fallback_to_human',
        'handoff_keywords', 'execution_count',
    ];

    protected $hidden = [
        'gemini_api_key', 'openrouter_api_key',
    ];

    protected $casts = [
        'handoff_keywords' => 'array',
        'fallback_to_human' => 'boolean',
        'use_own_key' => 'boolean',
        'temperature' => 'float',
        'gemini_api_key' => 'encrypted',
        'openrouter_api_key' => 'encrypted',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function whatsappAccount()
    {
        return $this->belongsTo(WhatsappAccount::class);
    }

    public function knowledgeSources()
    {
        return $this->hasMany(AiKnowledgeSource::class);
    }

    public function knowledgeChunks()
    {
        return $this->hasMany(AiKnowledgeChunk::class);
    }

    public function conversationLogs()
    {
        return $this->hasMany(AiConversationLog::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function usesOpenRouter(): bool
    {
        return $this->provider === 'openrouter' && !empty($this->openrouter_api_key);
    }

    public function usesOwnGeminiKey(): bool
    {
        return $this->provider === 'gemini' && $this->use_own_key && !empty($this->gemini_api_key);
    }

    /**
     * True when the client's own API key is being used (either provider) —
     * the platform pays nothing for tokens, so billing is a flat fee instead of token cost.
     */
    public function isBringYourOwnKey(): bool
    {
        return $this->usesOpenRouter() || $this->usesOwnGeminiKey();
    }
}
