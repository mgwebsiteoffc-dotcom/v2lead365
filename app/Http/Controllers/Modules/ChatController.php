<?php

namespace App\Http\Controllers\Modules;

use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends ModuleController
{
    public function index(): View
    {
        return view('modules.chat.index', [
            'messages' => $this->recent(null),
            'pollUrl' => route('chat.messages'),
            'storeUrl' => route('chat.store'),
        ]);
    }

    /** Latest messages, or everything after ?after=<id> for polling. */
    public function messages(Request $request): JsonResponse
    {
        $after = (int) $request->get('after', 0);

        return response()->json(['messages' => $this->recent($after)->values()]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $body = trim((string) ($request->input('body') ?? ''));
        abort_if($body === '', 422);

        $message = ChatMessage::create(['organization_id' => $this->orgId(), 'user_id' => $request->user()?->id, 'body' => mb_substr($body, 0, 2000)]);
        $message->setRelation('user', $request->user());

        if ($request->expectsJson()) {
            return response()->json(['message' => $this->format($message)]);
        }

        return back();
    }

    protected function recent(?int $after)
    {
        return ChatMessage::where('organization_id', $this->orgId())
            ->when($after, fn ($q) => $q->where('id', '>', $after))
            ->with('user')
            ->latest('id')
            ->limit($after ? 100 : 50)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (ChatMessage $message) => $this->format($message));
    }

    protected function format(ChatMessage $message): array
    {
        return [
            'id' => $message->id,
            'body' => $message->body,
            'name' => $message->user?->name ?? 'Team member',
            'time' => $message->created_at->format('g:i A'),
            'mine' => $message->user_id === auth()->id(),
        ];
    }
}
