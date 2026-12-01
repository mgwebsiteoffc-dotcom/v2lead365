<?php

namespace App\Events;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ConversationMessageUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Message $message,
        public Conversation $conversation,
        public int $inboxUnreadCount
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('business.' . $this->conversation->user_id)];
    }

    public function broadcastAs(): string
    {
        return 'conversation.message.updated';
    }

    public function broadcastWith(): array
    {
        $contact = $this->conversation->contact;
        $assignedAgent = $this->conversation->assignedAgent;

        return [
            'message' => [
                'id' => $this->message->id,
                'conversation_id' => $this->message->conversation_id,
                'direction' => $this->message->direction,
                'type' => $this->message->type,
                'content' => $this->message->content,
                'media' => $this->message->media,
                'interactive_data' => $this->message->interactive_data,
                'status' => $this->message->status,
                'error_message' => $this->message->error_message,
                'sent_by' => $this->message->sent_by,
                'is_bot_response' => (bool) $this->message->is_bot_response,
                'created_at' => optional($this->message->created_at)?->toIso8601String(),
            ],
            'conversation' => [
                'id' => $this->conversation->id,
                'status' => $this->conversation->status,
                'last_message' => $this->conversation->last_message,
                'last_message_at' => optional($this->conversation->last_message_at)?->toIso8601String(),
                'unread_count' => $this->conversation->unread_count,
                'contact_name' => $contact?->name ?? $contact?->phone ?? 'Unknown',
                'contact_phone' => $contact?->phone,
                'assigned_agent_id' => $this->conversation->assigned_agent_id,
                'assigned_agent_name' => $assignedAgent?->name,
            ],
            'inbox_unread_count' => $this->inboxUnreadCount,
        ];
    }
}
