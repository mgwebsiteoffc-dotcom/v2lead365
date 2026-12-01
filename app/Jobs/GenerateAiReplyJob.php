<?php

namespace App\Jobs;

use App\Models\AiAgent;
use App\Models\Message;
use App\Services\AiAutoresponderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateAiReplyJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 120;

    public function __construct(
        public AiAgent $agent,
        public Message $message
    ) {}

    public function handle(AiAutoresponderService $autoresponder): void
    {
        try {
            $autoresponder->respond($this->agent, $this->message);
        } catch (\Exception $e) {
            Log::channel('ai')->error('AI autoresponder failed', [
                'ai_agent_id' => $this->agent->id,
                'message_id' => $this->message->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
