<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\MessageService;
use Illuminate\Http\Request;

class ConversationApiController extends Controller
{
    public function __construct(protected MessageService $messageService) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $owner = $user->getBusinessOwner() ?? $user;

        $conversations = Conversation::where('user_id', $owner->id)
            ->when($user->isAgent(), function ($q) use ($user) {
                // Agents see assigned + unassigned
                $q->where(function ($q2) use ($user) {
                    $q2->where('assigned_agent_id', $user->id)
                       ->orWhereNull('assigned_agent_id');
                });
            })
            ->with(['contact', 'assignedAgent:id,name', 'latestMessage'])
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->orderBy('last_message_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return response()->json($conversations);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        $owner = $user->getBusinessOwner() ?? $user;

        if ($conversation->user_id !== $owner->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $this->messageService->markConversationAsRead($conversation);
        $conversation->load(['contact', 'assignedAgent:id,name', 'whatsappAccount:id,phone_number,display_name']);

        return response()->json($conversation);
    }

    public function messages(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        $owner = $user->getBusinessOwner() ?? $user;

        if ($conversation->user_id !== $owner->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $this->messageService->markConversationAsRead($conversation);

        if ($request->filled('since_id')) {
            $messages = Message::where('conversation_id', $conversation->id)
                ->where('id', '>', $request->integer('since_id'))
                ->orderBy('id', 'asc')
                ->get();

            return response()->json(['data' => $messages]);
        }

        $messages = Message::where('conversation_id', $conversation->id)
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 50);

        return response()->json($messages);
    }

    public function reply(Request $request, Conversation $conversation)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:4096',
        ]);

        $user = $request->user();
        $owner = $user->getBusinessOwner() ?? $user;

        if ($conversation->user_id !== $owner->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $message = $this->messageService->sendText(
            $owner,
            $conversation->whatsappAccount,
            $conversation->contact,
            $validated['message'],
            $user->name
        );

        if (!$message) {
            return response()->json(['error' => 'Failed to send. Check wallet balance.'], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $message->fresh(),
        ]);
    }

    public function sendMedia(Request $request, Conversation $conversation)
    {
        $validated = $request->validate([
            'media_file' => 'required|file|max:16384',
            'caption' => 'nullable|string|max:1024',
        ]);

        $user = $request->user();
        $owner = $user->getBusinessOwner() ?? $user;

        if ($conversation->user_id !== $owner->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $file = $request->file('media_file');
        $extension = strtolower($file->getClientOriginalExtension());

        $mediaType = match (true) {
            in_array($extension, ['jpg', 'jpeg', 'png', 'webp']) => 'image',
            in_array($extension, ['mp4', '3gp']) => 'video',
            in_array($extension, ['mp3', 'aac', 'ogg', 'm4a']) => 'audio',
            default => 'document',
        };

        $path = $file->store('whatsapp-media', 'public');
        $filePath = storage_path('app/public/' . $path);
        $mimeType = $file->getMimeType();

        $whatsappApi = app(\App\Services\WhatsappApiService::class);
        $upload = $whatsappApi->uploadMedia($conversation->whatsappAccount, $filePath, $mimeType);

        if (!$upload['success']) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
            return response()->json(['error' => 'Media upload failed: ' . ($upload['error'] ?? 'Could not upload to WhatsApp.')], 422);
        }

        $mediaId = $upload['media_id'];
        $mediaUrl = asset('storage/' . $path);

        $message = $this->messageService->sendMedia(
            $owner, $conversation->whatsappAccount, $conversation->contact,
            $mediaType, $mediaUrl,
            $validated['caption'] ?? null,
            $file->getClientOriginalName(),
            $mediaId
        );

        if (!$message) {
            return response()->json(['error' => 'Failed to send. Check wallet balance.'], 422);
        }

        return response()->json(['success' => true, 'message' => $message->fresh()]);
    }

    public function assign(Request $request, Conversation $conversation)
    {
        $validated = $request->validate([
            'agent_id' => 'nullable|exists:users,id',
        ]);

        $user = $request->user();
        $owner = $user->getBusinessOwner() ?? $user;

        if ($conversation->user_id !== $owner->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $conversation->update(['assigned_agent_id' => $validated['agent_id']]);

        return response()->json([
            'success' => true,
            'message' => 'Conversation assigned.',
        ]);
    }

    public function updateStatus(Request $request, Conversation $conversation)
    {
        $validated = $request->validate([
            'status' => 'required|in:open,pending,resolved,closed',
        ]);

        $user = $request->user();
        $owner = $user->getBusinessOwner() ?? $user;

        if ($conversation->user_id !== $owner->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $conversation->update(['status' => $validated['status']]);

        return response()->json([
            'success' => true,
            'message' => 'Status updated.',
        ]);
    }

    public function sendTemplate(Request $request, Conversation $conversation)
{
    $validated = $request->validate([
        'template_id' => 'required|exists:message_templates,id',
        'body_params' => 'nullable|array',
        'header_params' => 'nullable|array',
        'header_media_url' => 'nullable|url|max:2048',
    ]);

    $user = $request->user();
    $owner = $user->getBusinessOwner() ?? $user;

    if ($conversation->user_id !== $owner->id) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    $template = \App\Models\MessageTemplate::where('id', $validated['template_id'])
        ->where('user_id', $owner->id)
        ->where('status', 'approved')
        ->firstOrFail();

    $headerType = $template->header['type'] ?? 'none';
    $isMediaHeader = in_array($headerType, ['image', 'video', 'document'], true);
    $headerMedia = null;

    if ($isMediaHeader) {
        $mediaUrl = $validated['header_media_url'] ?? ($template->header['media_url'] ?? null);

        if (!$mediaUrl) {
            return response()->json([
                'error' => "This template has a {$headerType} header — pass header_media_url with a publicly reachable {$headerType} URL.",
            ], 422);
        }

        $headerMedia = ['type' => $headerType, 'url' => $mediaUrl];
    }

    $message = $this->messageService->sendTemplate(
        $owner, $conversation->whatsappAccount, $conversation->contact,
        $template, $validated['body_params'] ?? [], $validated['header_params'] ?? [],
        headerMedia: $headerMedia
    );

    if (!$message) {
        return response()->json(['error' => 'Failed to send.'], 422);
    }

    return response()->json(['success' => true, 'message' => $message->fresh()]);
}

public function toggleBot(Request $request, Conversation $conversation)
{
    $user = $request->user();
    $owner = $user->getBusinessOwner() ?? $user;

    if ($conversation->user_id !== $owner->id) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    $conversation->update([
        'is_bot_active' => !$conversation->is_bot_active,
        'bot_paused_until' => null,
    ]);

    return response()->json([
        'success' => true,
        'is_bot_active' => $conversation->fresh()->is_bot_active,
    ]);
}

public function toggleAiAgent(Request $request, Conversation $conversation)
{
    $user = $request->user();
    $owner = $user->getBusinessOwner() ?? $user;

    if ($conversation->user_id !== $owner->id) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    $conversation->update([
        'ai_agent_enabled' => !$conversation->ai_agent_enabled,
    ]);

    return response()->json([
        'success' => true,
        'ai_agent_enabled' => $conversation->fresh()->ai_agent_enabled,
    ]);
}

public function addNote(Request $request, Conversation $conversation)
{
    $validated = $request->validate(['note' => 'required|string|max:2000']);

    $user = $request->user();
    $owner = $user->getBusinessOwner() ?? $user;

    if ($conversation->user_id !== $owner->id) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    $note = \App\Models\InternalNote::create([
        'conversation_id' => $conversation->id,
        'user_id' => $user->id,
        'note' => $validated['note'],
    ]);

    return response()->json(['success' => true, 'note' => $note->load('user:id,name')]);
}
}
