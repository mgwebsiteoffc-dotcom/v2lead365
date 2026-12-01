<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiKnowledgeChunk extends Model
{
    use HasFactory;

    protected $fillable = [
        'ai_knowledge_source_id', 'ai_agent_id', 'content',
        'embedding', 'token_count', 'chunk_index',
    ];

    protected $casts = [
        'embedding' => 'array',
    ];

    public function source()
    {
        return $this->belongsTo(AiKnowledgeSource::class, 'ai_knowledge_source_id');
    }

    public function aiAgent()
    {
        return $this->belongsTo(AiAgent::class);
    }
}
