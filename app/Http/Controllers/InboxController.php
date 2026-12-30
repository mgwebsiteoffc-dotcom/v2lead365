<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\InternalNote;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\WhatsappAccount;
use App\Services\MessageService;
use Illuminate\Http\Request;

class InboxController extends Controller
{
    public function __construct(protected MessageService $messageService) {}

    protected function conversationsQuery(Request $request, $owner, $user)
    {
        $connectedAccountIds = $owner->whatsappAccounts()->where('status', 'connected')->pluck('id');

        return Conversation::where('user_id', $owner->id)
            ->whereIn('whatsapp_account_id', $connectedAccountIds)
            ->when(!$user->canManageAllConversations(), fn($q) => $q->where(function ($q2) use ($user) {
                $q2->where('assigned_agent_id', $user->id)->orWhereNull('assigned_agent_id');
            }))
            ->with(['contact:id,name,phone,country_code,email,status', 'assignedAgent:id,name'])
            ->when($request->status && $request->status !== 'all', fn($q) => $q->where('status', $request->status))
            ->when($request->whatsapp_account_id, fn($q) => $q->where('whatsapp_account_id', $request->whatsapp_account_id))
            ->when($request->assigned === 'me', fn($q) => $q->where('assigned_agent_id', $user->id))
            ->when($request->assigned === 'unassigned', fn($q) => $q->whereNull('assigned_agent_id'))
            ->when($request->search, function ($q, $search) {
                $q->whereHas('contact', function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%")
                       ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('last_message_at', 'desc');
    }

    /**
     * Ensures the conversation belongs to the acting user's business, and — for
     * agents who can't manage every conversation — that it's assigned to them
     * or still unassigned. Aborts with 403 otherwise.
     */
    protected function authorizeConversationAccess(Conversation $conversation, $user, $owner): void
    {
        abort_if($conversation->user_id !== $owner->id, 403);

        if ($user->canManageAllConversations()) {
            return;
        }

        abort_if(
            $conversation->assigned_agent_id !== null && $conversation->assigned_agent_id != $user->id,
            403
        );
    }

    public function loadMoreConversations(Request $request)
    {
        $user = auth()->user();
        $owner = $user->getBusinessOwner() ?? $user;

        $conversations = $this->conversationsQuery($request, $owner, $user)
            ->paginate(30)
            ->appends($request->query());

        $html = view('inbox.partials.conversation-items', [
            'conversations' => $conversations,
            'selectedConversationId' => $request->conversation_id,
        ])->render();

        return response()->json([
            'html' => $html,
            'next_page_url' => $conversations->nextPageUrl(),
        ]);
    }

    protected function authorizeFeature($owner): void
    {
        $hasAccess = $owner->getActiveSubscription()?->plan?->shared_inbox ?? false;

        if (!$hasAccess) {
            abort(403, 'Shared Inbox is not available on your plan. Please upgrade.');
        }
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $owner = $user->getBusinessOwner() ?? $user;
        $this->authorizeFeature($owner);
        $canManageAll = $user->canManageAllConversations();

        $conversations = $this->conversationsQuery($request, $owner, $user)
            ->paginate(30)
            ->appends($request->query())
            ->setPath(route('inbox.conversations.more'));

        $accounts = $owner->whatsappAccounts()->where('status', 'connected')->get();
        $connectedAccountIds = $accounts->pluck('id');

        $selectedConversation = null;
        $messages = collect();
        $notes = collect();
        $timeline = collect();

        if ($request->conversation_id) {
            $selectedConversation = Conversation::where('id', $request->conversation_id)
                ->where('user_id', $owner->id)
                ->whereIn('whatsapp_account_id', $connectedAccountIds)
                ->when(!$canManageAll, fn($q) => $q->where(function ($q2) use ($user) {
                    $q2->where('assigned_agent_id', $user->id)->orWhereNull('assigned_agent_id');
                }))
                ->with(['contact.tags', 'assignedAgent:id,name', 'whatsappAccount:id,phone_number,display_name'])
                ->first();

            if ($selectedConversation) {
                $this->messageService->markConversationAsRead($selectedConversation);
                $selectedConversation->refresh();

                $messages = Message::where('conversation_id', $selectedConversation->id)
                    ->orderBy('created_at', 'desc')
                    ->limit(100)
                    ->get()
                    ->sortBy('created_at')
                    ->values();

                $calls = $selectedConversation->calls()->orderBy('started_at')->get();

                $timeline = $messages->map(fn($m) => (object) ['kind' => 'message', 'time' => $m->created_at, 'message' => $m, 'call' => null])
                    ->concat($calls->map(fn($c) => (object) ['kind' => 'call', 'time' => $c->started_at ?? $c->created_at, 'message' => null, 'call' => $c]))
                    ->sortBy('time')
                    ->values();

                $notes = InternalNote::where('conversation_id', $selectedConversation->id)
                    ->with('user:id,name')
                    ->orderBy('created_at', 'desc')
                    ->get();
            }
        }

        // Lead with the same phone number as this conversation's contact → link the two pages.
        $leadMatch = null;
        if ($selectedConversation?->contact && $user->organization_id) {
            $digits = preg_replace('/\D+/', '', (string) $selectedConversation->contact->phone);
            $suffix = substr($digits, -10);
            if (strlen($suffix) >= 8) {
                $leadMatch = \App\Models\Lead::where('organization_id', $user->organization_id)
                    ->where('phone', 'like', '%' . $suffix)
                    ->orderByDesc('id')
                    ->first(['id', 'name', 'phone', 'email']);
            }
        }

        $agents = [];
        if ($canManageAll && $owner->team) {
            $agents = $owner->team->members()
                ->with('member:id,name')
                ->where('status', 'active')
                ->get()
                ->map(fn($m) => $m->member);
        }

        $templates = MessageTemplate::where('user_id', $owner->id)
            ->whereIn('whatsapp_account_id', $connectedAccountIds)
            ->where('status', 'approved')
            ->when($selectedConversation, fn($q) => $q->where('whatsapp_account_id', $selectedConversation->whatsapp_account_id))
            ->get();

        $statusCountsQuery = Conversation::where('user_id', $owner->id)
            ->whereIn('whatsapp_account_id', $connectedAccountIds)
            ->when($request->whatsapp_account_id, fn($q) => $q->where('whatsapp_account_id', $request->whatsapp_account_id))
            ->when(!$canManageAll, fn($q) => $q->where(function ($q2) use ($user) {
                $q2->where('assigned_agent_id', $user->id)->orWhereNull('assigned_agent_id');
            }));

        $statusCounts = [
            'all' => (clone $statusCountsQuery)->count(),
            'open' => (clone $statusCountsQuery)->where('status', 'open')->count(),
            'pending' => (clone $statusCountsQuery)->where('status', 'pending')->count(),
            'resolved' => (clone $statusCountsQuery)->where('status', 'resolved')->count(),
        ];

        $assignedCounts = [
            'mine' => (clone $statusCountsQuery)->where('assigned_agent_id', $user->id)->count(),
            'unassigned' => (clone $statusCountsQuery)->whereNull('assigned_agent_id')->count(),
        ];
    $flows = \App\Models\WhatsappFlow::where('user_id', $owner->id)
    ->whereIn('whatsapp_account_id', $connectedAccountIds)
    ->where('status', 'published')
    ->when($selectedConversation, fn($q) => $q->where('whatsapp_account_id', $selectedConversation->whatsapp_account_id))
    ->orderBy('name')
    ->get();

        $canCall = $owner->getActiveSubscription()?->plan?->whatsapp_calling ?? false;
        $callPermission = null;
        $activeCall = null;

        if ($selectedConversation && $selectedConversation->contact) {
            $callPermission = $selectedConversation->contact->activeCallPermission($selectedConversation->whatsapp_account_id);
            $activeCall = $selectedConversation->calls()->whereIn('status', ['ringing', 'connected'])->latest()->first();
        }

        return view('inbox.index', compact(
            'conversations', 'selectedConversation', 'messages', 'notes', 'timeline',
            'agents', 'accounts', 'templates', 'flows', 'statusCounts', 'assignedCounts',
            'canCall', 'callPermission', 'activeCall', 'canManageAll', 'leadMatch'
        ));
    }

    public function reply(Request $request, Conversation $conversation)
    {
        $user = auth()->user();
        $owner = $user->getBusinessOwner() ?? $user;
        $this->authorizeConversationAccess($conversation, $user, $owner);

        $validated = $request->validate([
            'message' => 'required|string|max:4096',
        ]);

        $message = $this->messageService->sendText(
            $owner,
            $conversation->whatsappAccount,
            $conversation->contact,
            $validated['message'],
            $user->name
        );

        if (!$message) {
            return back()->with('error', 'Wallet balance too low. Please recharge your wallet to send messages.');
        }

        $updates = ['current_handler' => 'human'];

        // Replying to an unassigned chat claims it for the replying agent, so no
        // other agent can see or act on it afterwards.
        if ($conversation->assigned_agent_id === null && !$user->canManageAllConversations()) {
            $updates['assigned_agent_id'] = $user->id;
        }

        $conversation->update($updates);

        return redirect()->route('inbox.index', [
            'conversation_id' => $conversation->id,
            'status' => request('status'),
        ]);
    }

    public function takeOver(Conversation $conversation)
    {
        $user = auth()->user();
        $owner = $user->getBusinessOwner() ?? $user;
        $this->authorizeConversationAccess($conversation, $user, $owner);

        $conversation->update([
            'is_bot_active' => false,
            'ai_agent_enabled' => false,
            'bot_paused_until' => null,
            'current_handler' => 'human',
        ]);

        return back()->with('success', 'You have taken over this chat.');
    }

    public function sendTemplateMessage(Request $request, Conversation $conversation)
    {
        $user = auth()->user();
        $owner = $user->getBusinessOwner() ?? $user;
        $this->authorizeConversationAccess($conversation, $user, $owner);

        $validated = $request->validate([
            'template_id' => 'required|exists:message_templates,id',
            'body_params' => 'nullable|array',
        ]);

        $template = MessageTemplate::where('id', $validated['template_id'])
            ->where('user_id', $owner->id)
            ->where('status', 'approved')
            ->firstOrFail();

        $headerType = $template->header['type'] ?? 'none';
        $isMediaHeader = in_array($headerType, ['image', 'video', 'document'], true);

        $request->validate([
            'header_media' => [
                // Only required if the template needs one and has no default sample media to fall back on
                $isMediaHeader && empty($template->header['media_url']) ? 'required' : 'nullable',
                'file',
                'max:16384',
                'mimes:jpeg,jpg,png,gif,webp,mp4,pdf,doc,docx,ppt,pptx,xls,xlsx',
            ],
        ]);

        // Ensure body_params is a clean sequential array of non-empty strings
        $bodyParams = array_values(
            array_filter(
                array_map('strval', $validated['body_params'] ?? []),
                fn($v) => $v !== ''
            )
        );

        $headerMedia = null;

        if ($isMediaHeader) {
            $account = $conversation->whatsappAccount;

            if ($request->hasFile('header_media')) {
                $file = $request->file('header_media');
                $path = $file->store('inbox-template-media', 'public');
                $filePath = storage_path('app/public/' . $path);

                $whatsappApi = app(\App\Services\WhatsappApiService::class);
                $upload = $whatsappApi->uploadMedia($account, $filePath, $file->getMimeType());

                if (!$upload['success']) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
                    return back()->with('error', 'Attachment upload failed: ' . ($upload['error'] ?? 'Could not upload to WhatsApp.'));
                }

                $headerMedia = ['type' => $headerType, 'id' => $upload['media_id']];
            } else {
                // Fall back to the sample media saved with the template
                $headerMedia = ['type' => $headerType, 'url' => $template->header['media_url']];
            }
        }

        $message = $this->messageService->sendTemplate(
            $owner,
            $conversation->whatsappAccount,
            $conversation->contact,
            $template,
            $bodyParams,
            headerMedia: $headerMedia
        );

        if (!$message) {
            return back()->with('error', 'Wallet balance too low. Please recharge your wallet to send messages.');
        }

        return redirect()->route('inbox.index', ['conversation_id' => $conversation->id]);
    }

    public function sendMediaMessage(Request $request, Conversation $conversation)
    {
        $user = auth()->user();
        $owner = $user->getBusinessOwner() ?? $user;
        $this->authorizeConversationAccess($conversation, $user, $owner);

        $validated = $request->validate([
            'media_file' => 'required|file|max:16384',
            'caption' => 'nullable|string|max:1024',
        ]);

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

        // Upload media to WhatsApp API to get a hosted media_id (avoids "Media upload error"
        // that occurs when WhatsApp tries to fetch a non-publicly-accessible local URL)
        $whatsappApi = app(\App\Services\WhatsappApiService::class);
        $upload = $whatsappApi->uploadMedia($conversation->whatsappAccount, $filePath, $mimeType);

        if (!$upload['success']) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
            return back()->with('error', 'Media upload failed: ' . ($upload['error'] ?? 'Could not upload to WhatsApp.'));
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
            return back()->with('error', 'Wallet balance too low. Please recharge your wallet to send messages.');
        }

        return redirect()->route('inbox.index', ['conversation_id' => $conversation->id]);
    }

    public function assign(Request $request, Conversation $conversation)
    {
        $user = auth()->user();
        $owner = $user->getBusinessOwner() ?? $user;
        $this->authorizeConversationAccess($conversation, $user, $owner);

        $validated = $request->validate([
            'agent_id' => 'nullable|exists:users,id',
        ]);

        if (!$user->canManageAllConversations()) {
            // Agents can only claim an unassigned chat for themselves or release
            // their own — reassigning to someone else is an admin/manager action.
            abort_if(
                $validated['agent_id'] !== null && (int) $validated['agent_id'] !== $user->id,
                403
            );
        } elseif ($validated['agent_id']) {
            $isValidTarget = (int) $validated['agent_id'] === $owner->id
                || $owner->team?->members()
                    ->where('member_user_id', $validated['agent_id'])
                    ->where('status', 'active')
                    ->exists();
            abort_if(!$isValidTarget, 422);
        }

        $conversation->update(['assigned_agent_id' => $validated['agent_id']]);

        if ($validated['agent_id']) {
            app(\App\Services\NotificationService::class)->send(
                \App\Models\User::find($validated['agent_id']),
                'Conversation assigned to you',
                "Contact: {$conversation->contact->name} ({$conversation->contact->phone})",
                'message'
            );
        }

        return back()->with('success', 'Conversation assigned.');
    }

    public function updateStatus(Request $request, Conversation $conversation)
    {
        $user = auth()->user();
        $owner = $user->getBusinessOwner() ?? $user;
        $this->authorizeConversationAccess($conversation, $user, $owner);

        $validated = $request->validate([
            'status' => 'required|in:open,pending,resolved,closed',
        ]);

        $conversation->update(['status' => $validated['status']]);

        return back()->with('success', 'Status updated.');
    }

    public function toggleBot(Conversation $conversation)
    {
        $user = auth()->user();
        $owner = $user->getBusinessOwner() ?? $user;
        $this->authorizeConversationAccess($conversation, $user, $owner);

        $conversation->update([
            'is_bot_active' => !$conversation->is_bot_active,
            'bot_paused_until' => null,
        ]);

        $status = $conversation->is_bot_active ? 'enabled' : 'disabled';
        return back()->with('success', "Bot {$status} for this conversation.");
    }

    public function toggleAiAgent(Conversation $conversation)
    {
        $user = auth()->user();
        $owner = $user->getBusinessOwner() ?? $user;
        $this->authorizeConversationAccess($conversation, $user, $owner);

        $conversation->update([
            'ai_agent_enabled' => !$conversation->ai_agent_enabled,
        ]);

        $status = $conversation->ai_agent_enabled ? 'enabled' : 'disabled';
        return back()->with('success', "AI agent {$status} for this conversation.");
    }

    public function addNote(Request $request, Conversation $conversation)
    {
        $user = auth()->user();
        $owner = $user->getBusinessOwner() ?? $user;
        $this->authorizeConversationAccess($conversation, $user, $owner);

        $validated = $request->validate([
            'note' => 'required|string|max:2000',
        ]);

        InternalNote::create([
            'conversation_id' => $conversation->id,
            'user_id' => auth()->id(),
            'note' => $validated['note'],
        ]);

        return back()->with('success', 'Note added.');
    }

    public function sendFlow(Request $request, Conversation $conversation)
{
    $user = auth()->user();
    $owner = $user->getBusinessOwner() ?? $user;
    $this->authorizeConversationAccess($conversation, $user, $owner);

    $validated = $request->validate([
        'flow_id' => 'required|exists:whatsapp_flows,id',
        'cta' => 'required|string|max:30',
    ]);

    $flow = \App\Models\WhatsappFlow::where('id', $validated['flow_id'])
        ->where('user_id', $owner->id)
        ->where('status', 'published')
        ->firstOrFail();

    $message = app(\App\Services\MessageService::class)->sendWhatsAppFlow(
        $owner,
        $conversation->whatsappAccount,
        $conversation->contact,
        $flow->flow_id_meta,
        $flow->flow_token,
        $validated['cta']
    );

    if (!$message) {
        return back()->with('error', 'Wallet balance too low. Please recharge your wallet to send messages.');
    }

    return redirect()->route('inbox.index', ['conversation_id' => $conversation->id])
        ->with('success', 'WhatsApp Flow sent successfully.');
}
}
