<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiKnowledgeSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'ai_agent_id', 'type', 'title', 'content', 'file_path', 'source_url',
        'status', 'error_message', 'chunk_count', 'last_indexed_at',
    ];

    protected $casts = [
        'last_indexed_at' => 'datetime',
    ];

    public function aiAgent()
    {
        return $this->belongsTo(AiAgent::class);
    }

    public function chunks()
    {
        return $this->hasMany(AiKnowledgeChunk::class);
    }
}
