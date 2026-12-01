<?php

namespace App\Events;

use App\Models\Call;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CallTimelineUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Call $call)
    {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('business.' . $this->call->user_id)];
    }

    public function broadcastAs(): string
    {
        return 'call.timeline.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'call' => [
                'id' => $this->call->id,
                'conversation_id' => $this->call->conversation_id,
                'status' => $this->call->status,
                'duration_seconds' => $this->call->duration_seconds,
                'started_at' => optional($this->call->started_at)?->toIso8601String(),
            ],
        ];
    }
}
