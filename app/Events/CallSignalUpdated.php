<?php

namespace App\Events;

use App\Models\Call;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CallSignalUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param string $type One of: 'answer', 'status', 'terminated'
     * @param array $payload Type-specific data — e.g. ['sdp' => ...] for 'answer',
     *                       ['status' => ...] for 'status', ['reason' => ...] for 'terminated'.
     */
    public function __construct(
        public int $userId,
        public Call $call,
        public string $type,
        public array $payload = []
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('user.' . $this->userId)];
    }

    public function broadcastAs(): string
    {
        return 'call.signal';
    }

    public function broadcastWith(): array
    {
        return [
            'call_id' => $this->call->id,
            'conversation_id' => $this->call->conversation_id,
            'type' => $this->type,
            'status' => $this->call->status,
            'payload' => $this->payload,
        ];
    }
}
