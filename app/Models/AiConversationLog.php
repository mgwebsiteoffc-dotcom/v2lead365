<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiConversationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'ai_agent_id', 'conversation_id', 'message_id', 'reply_message_id',
        'retrieved_chunk_ids', 'prompt_tokens', 'completion_tokens',
        'cost', 'handed_off',
    ];

    protected $casts = [
        'retrieved_chunk_ids' => 'array',
        'handed_off' => 'boolean',
    ];

    public function aiAgent()
    {
        return $this->belongsTo(AiAgent::class);
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function message()
    {
        return $this->belongsTo(Message::class);
    }

    public function replyMessage()
    {
        return $this->belongsTo(Message::class, 'reply_message_id');
    }
}
