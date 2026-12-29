<?php

namespace App\Services;

use App\Events\ConversationMessageUpdated;
use App\Jobs\DeliverInboundMessageWebhook;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\User;
use App\Models\WhatsappAccount;
use App\Jobs\SendWhatsappMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MessageService
{
    public function __construct(
        protected WhatsappApiService $whatsappApi,
        protected WalletService $walletService,
        protected NotificationService $notificationService,
    ) {}

    public function sendMessage(
        User $user,
        WhatsappAccount $account,
        Contact $contact,
        string $type,
        array $content,
        ?int $campaignId = null,
        ?int $templateId = null,
        ?string $sentBy = null,
        bool $isBotResponse = false
    ): ?Message {
        $conversation = $this->getOrCreateConversation($user, $contact, $account);

        if (!$user->canUseFeature('messages_per_month')) {
            Log::channel('whatsapp')->warning('Monthly message limit reached', [
                'user_id' => $user->id,
            ]);
            return null;
        }

        $messageCategory = $this->determineMessageCategory($type, $templateId ? MessageTemplate::find($templateId) : null);
        $cost = $this->walletService->getMessageCost($messageCategory, $user);

        if ($cost > 0 && !$user->wallet?->hasBalance($cost)) {
            Log::channel('whatsapp')->warning('Insufficient wallet balance', [
                'user_id' => $user->id,
                'balance' => $user->wallet?->balance ?? 0,
                'cost' => $cost,
            ]);
            return null;
        }

        $message = Message::create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
            'contact_id' => $contact->id,
            'whatsapp_account_id' => $account->id,
            'campaign_id' => $campaignId,
            'template_id' => $templateId,
            'direction' => 'outbound',
            'type' => $type,
            'content' => $content['text'] ?? $content['caption'] ?? null,
            'media' => $content['media'] ?? null,
            'template_data' => $content['template_data'] ?? null,
            'interactive_data' => $content['interactive_data'] ?? null,
            'location_data' => $content['location_data'] ?? null,
            'status' => 'queued',
            'cost' => $cost,
            'message_category' => $messageCategory,
            'is_bot_response' => $isBotResponse,
            'sent_by' => $sentBy ?? auth()->user()?->name ?? 'system',
        ]);

        // Send immediately (no Redis dependency)
        try {
            $this->processOutgoingMessage($message);
        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Message send failed', [
                'message_id' => $message->id,
                'error' => $e->getMessage(),
            ]);
        }

        $message = $message->fresh();
        $this->broadcastConversationMessage($message);

        return $message;
    }

    public function processOutgoingMessage(Message $message): void
    {
        $account = $message->whatsappAccount;
        $contact = $message->contact;

        // A rep's reply stops any speed-to-lead escalation on the linked lead.
        if ($message->conversation_id && filled($message->sent_by) && strtolower((string) $message->sent_by) !== 'ai'
            && \Illuminate\Support\Facades\Schema::hasTable('escalation_events')) {
            app(SpeedToLeadService::class)->resolveByConversation((int) $message->conversation_id, (string) $message->sent_by);
        }

        if (!$account || !$account->isConnected()) {
            $this->failMessage($message, 'ACCOUNT_ERROR', 'WhatsApp account not connected');
            return;
        }

        $phone = $contact->country_code . $contact->phone;

        // Debit wallet
        if ($message->cost > 0) {
            $transaction = $this->walletService->debit(
                $message->user,
                $message->cost,
                "Message to {$contact->phone}",
                'message',
                $message->id
            );

            if (!$transaction) {
                $this->failMessage($message, 'INSUFFICIENT_BALANCE', 'Wallet balance too low');
                return;
            }
        }

        $mediaId = $message->media['media_id'] ?? null;
        $result = match ($message->type) {
            'text' => $this->whatsappApi->sendTextMessage($account, $phone, $message->content),
            'template' => $this->sendTemplateViaApi($account, $phone, $message),
            'image' => $this->whatsappApi->sendImageMessage($account, $phone, $message->media['url'] ?? '', $message->content, $mediaId),
            'video' => $this->whatsappApi->sendVideoMessage($account, $phone, $message->media['url'] ?? '', $message->content, $mediaId),
            'document' => $this->whatsappApi->sendDocumentMessage($account, $phone, $message->media['url'] ?? '', $message->content, $message->media['filename'] ?? null, $mediaId),
            'audio' => $this->whatsappApi->sendAudioMessage($account, $phone, $message->media['url'] ?? '', $mediaId),
            'interactive' => $this->sendInteractiveViaApi($account, $phone, $message),
            default => ['success' => false, 'error_message' => "Unsupported type: {$message->type}"],
        };

        if ($result['success']) {
            $message->update([
                'wamid' => $result['wamid'] ?? null,
                'meta_resp' => $result,
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            $message->conversation?->update([
                'last_message' => substr($message->content ?? 'Media', 0, 255),
                'last_message_at' => now(),
            ]);
        } else {
            $this->failMessage($message, $result['error_code'] ?? 'SEND_FAILED', $result['error_message'] ?? 'Failed', $result);

            // Refund wallet
            if ($message->cost > 0) {
                $this->walletService->credit(
                    $message->user,
                    $message->cost,
                    "Refund: Failed message to {$contact->phone}",
                    'refund',
                    'message',
                    $message->id
                );
                $message->update(['cost' => 0]);
            }
        }
    }

    protected function sendTemplateViaApi($account, string $phone, Message $message): array
    {
        $data = $message->template_data ?? [];

        return $this->whatsappApi->sendTemplateMessage(
            $account,
            $phone,
            $data['name'] ?? '',
            $data['language'] ?? 'en',
            $data['header_params'] ?? [],
            $data['body_params'] ?? [],
            $data['button_params'] ?? [],
            $data['header_media'] ?? null,
            $data['cards'] ?? null
        );
    }

    protected function sendInteractiveViaApi($account, string $phone, Message $message): array
    {
        $data = $message->interactive_data ?? [];
        $type = $data['type'] ?? 'button';

        if ($type === 'button') {
            return $this->whatsappApi->sendButtonMessage(
                $account, $phone,
                $data['body'] ?? '',
                $data['buttons'] ?? [],
                $data['header'] ?? null,
                $data['footer'] ?? null
            );
        }

        if ($type === 'list') {
            return $this->whatsappApi->sendListMessage(
                $account, $phone,
                $data['body'] ?? '',
                $data['button_text'] ?? 'Menu',
                $data['sections'] ?? [],
                $data['header'] ?? null,
                $data['footer'] ?? null
            );
        }

        return ['success' => false, 'error_message' => 'Unknown interactive type'];
    }

    protected function failMessage(Message $message, string $code, string $error, ?array $metaResp = null): void
    {
        $message->update(array_filter([
            'status' => 'failed',
            'error_code' => $code,
            'error_message' => $error,
            'meta_resp' => $metaResp,
            'failed_at' => now(),
        ], fn ($value) => $value !== null));
    }

    // ---- Shorthand methods ----

    public function sendText(User $user, WhatsappAccount $account, Contact $contact, string $text, ?string $sentBy = null): ?Message
    {
        return $this->sendMessage($user, $account, $contact, 'text', ['text' => $text], sentBy: $sentBy);
    }

    public function sendTemplate(
        User $user, WhatsappAccount $account, Contact $contact, MessageTemplate $template,
        array $bodyParams = [], array $headerParams = [], array $buttonParams = [],
        ?array $headerMedia = null, ?int $campaignId = null, ?array $cards = null
    ): ?Message {
        $buttonParams = $this->resolveFlowButtonParams($template, $buttonParams);

        // Every send of a carousel template must include its CAROUSEL component,
        // or Meta rejects it (#132012, "format does not match the created
        // template") — derive it from the template here so callers (inbox,
        // quick-send, automations, campaigns...) don't each have to remember to.
        $cards = $cards ?? $this->resolveCarouselCards($template);

        return $this->sendMessage($user, $account, $contact, 'template', [
            'text' => $template->body,
            'template_data' => [
                'name' => $template->name,
                'language' => $template->language,
                'body_params' => $bodyParams,
                'header_params' => $headerParams,
                'button_params' => $buttonParams,
                'header_media' => $headerMedia,
                'cards' => $cards,
            ],
        ], campaignId: $campaignId, templateId: $template->id);
    }

    /**
     * v1: cards are sent exactly as approved (static media/body/buttons) — no
     * per-contact personalization inside a carousel card yet.
     */
    protected function resolveCarouselCards(MessageTemplate $template): ?array
    {
        if ($template->template_type !== 'carousel' || empty($template->cards)) {
            return null;
        }

        return collect($template->cards)->map(fn ($card) => [
            'header_media' => !empty($card['header']['media_url']) ? [
                'type' => strtolower($card['header']['format'] ?? 'image'),
                'url' => $card['header']['media_url'],
            ] : null,
            'body_params' => [],
            'button_params' => [],
        ])->toArray();
    }

    /**
     * A template's FLOW button needs a fresh flow_token component at send time
     * (not just at template-creation time), or Meta rejects the send with #131009.
     * Callers never supply this themselves, so fill it in automatically.
     */
    protected function resolveFlowButtonParams(MessageTemplate $template, array $buttonParams): array
    {
        foreach ($template->buttons ?? [] as $index => $btn) {
            if (($btn['type'] ?? '') === 'FLOW' && !isset($buttonParams[$index])) {
                $buttonParams[$index] = [
                    'sub_type' => 'flow',
                    'flow_token' => 'flow_' . Str::random(24),
                ];
            }
        }

        return $buttonParams;
    }

    public function sendMedia(
        User $user, WhatsappAccount $account, Contact $contact,
        string $mediaType, string $mediaUrl, ?string $caption = null, ?string $filename = null,
        ?string $mediaId = null
    ): ?Message {
        return $this->sendMessage($user, $account, $contact, $mediaType, [
            'caption' => $caption,
            'media' => ['type' => $mediaType, 'url' => $mediaUrl, 'filename' => $filename, 'media_id' => $mediaId],
        ]);
    }

    public function sendButtons(
        User $user, WhatsappAccount $account, Contact $contact,
        string $bodyText, array $buttons, ?string $headerText = null, ?string $footerText = null
    ): ?Message {
        return $this->sendMessage($user, $account, $contact, 'interactive', [
            'text' => $bodyText,
            'interactive_data' => [
                'type' => 'button',
                'header' => $headerText,
                'body' => $bodyText,
                'footer' => $footerText,
                'buttons' => $buttons,
            ],
        ]);
    }

    public function sendList(
        User $user, WhatsappAccount $account, Contact $contact,
        string $bodyText, string $buttonText, array $sections,
        ?string $headerText = null, ?string $footerText = null
    ): ?Message {
        return $this->sendMessage($user, $account, $contact, 'interactive', [
            'text' => $bodyText,
            'interactive_data' => [
                'type' => 'list',
                'header' => $headerText,
                'body' => $bodyText,
                'footer' => $footerText,
                'button_text' => $buttonText,
                'sections' => $sections,
            ],
        ]);
    }

    // ---- Incoming Message Processing ----

    public function processIncoming(
        WhatsappAccount $account, string $from, string $wamid,
        string $type, array $messageData, int $timestamp, ?string $profileName = null
    ): Message {
        $user = $account->user;
        $contact = $this->findOrCreateContact($user, $from, $profileName);
        $conversation = $this->getOrCreateConversation($user, $contact, $account);

        $content = $this->extractIncomingContent($type, $messageData);
        $clickCode = null;

        // The tracked-link redirect appends a short reference to the prefilled
        // message so the later webhook can re-attach that click's UTMs. Keep
        // the code out of the inbox message while retaining it for attribution.
        if ($type === 'text' && is_string($content)
            && preg_match('/\\bRef:\\s*L365-([A-Z0-9]{8})\\b/i', $content, $matches)) {
            $clickCode = strtoupper($matches[1]);
            $content = trim((string) preg_replace('/(?:\\r?\\n\\s*)?Ref:\\s*L365-[A-Z0-9]{8}/i', '', $content));

            if ($content === '') {
                $content = '[Click-to-WhatsApp enquiry]';
            }
        }

        $media = null;
        if (in_array($type, ['image', 'video', 'audio', 'document', 'sticker'])) {
            $mediaData = $messageData[$type] ?? [];
            $mediaId = $mediaData['id'] ?? null;
            if ($mediaId) {
                $mediaUrl = $this->whatsappApi->getMediaUrl($account, $mediaId);
                $localPath = $mediaUrl ? $this->whatsappApi->downloadMedia($account, $mediaUrl) : null;
                $media = [
                    'media_id' => $mediaId,
                    'mime_type' => $mediaData['mime_type'] ?? null,
                    'filename' => $mediaData['filename'] ?? null,
                    'local_path' => $localPath,
                    'url' => $localPath ? asset('storage/' . $localPath) : null,
                ];
            }
        }

        $message = Message::create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
            'contact_id' => $contact->id,
            'whatsapp_account_id' => $account->id,
            'direction' => 'inbound',
            'type' => $type,
            'content' => $content,
            'media' => $media,
            'interactive_data' => in_array($type, ['interactive', 'button']) ? $messageData : null,
            'location_data' => $type === 'location' ? ($messageData['location'] ?? null) : null,
            'wamid' => $wamid,
            'status' => 'received',
            'cost' => 0,
            'message_category' => 'service',
        ]);

        $conversation->update([
            'last_message' => substr($content ?? 'Media message', 0, 255),
            'last_message_at' => now(),
            'unread_count' => $conversation->unread_count + 1,
            'status' => 'open',
        ]);

        $contact->update(['last_message_at' => now()]);

        // Store inbound WhatsApp enquiries in the CRM pipeline (best-effort).
        app(\App\Services\WhatsappLeadCaptureService::class)
            ->capture($account, $contact, $message, $messageData, $clickCode);

        // Mark as read on WhatsApp
        try {
            $this->whatsappApi->markAsRead($account, $wamid);
        } catch (\Exception $e) {
            // ignore
        }

        // Notify agents
        $this->notifyAgents($user, $conversation, $contact, $content);
        $this->broadcastConversationMessage($message->fresh());

        DeliverInboundMessageWebhook::dispatch($message->id)
            ->delay(now()->addSeconds(config('whatify.webhooks.delivery_delay_seconds', 30)))
            ->onQueue('webhooks');

        return $message;
    }

    public function updateMessageStatus(string $wamid, string $status, ?int $timestamp = null): void
    {
        $message = Message::where('wamid', $wamid)->first();
        if (!$message) return;

        $statusMap = [
            'sent' => ['status' => 'sent', 'field' => 'sent_at'],
            'delivered' => ['status' => 'delivered', 'field' => 'delivered_at'],
            'read' => ['status' => 'read', 'field' => 'read_at'],
            'failed' => ['status' => 'failed', 'field' => 'failed_at'],
        ];

        if (!isset($statusMap[$status])) return;

        $updateData = ['status' => $statusMap[$status]['status']];
        $updateData[$statusMap[$status]['field']] = $timestamp
            ? \Carbon\Carbon::createFromTimestamp($timestamp)
            : now();

        $message->update($updateData);
        $this->broadcastConversationMessage($message->fresh());
    }

    public function handleMessageFailure(Message $message, string $errorCode, string $errorMessage): void
    {
        $message->update([
            'status' => 'failed',
            'error_code' => $errorCode,
            'error_message' => $errorMessage,
            'failed_at' => now(),
        ]);

        if ($message->cost > 0) {
            $this->walletService->credit(
                $message->user,
                $message->cost,
                "Refund for failed message to {$message->contact->phone}",
                'refund',
                'message',
                $message->id
            );
            $message->update(['cost' => 0]);
        }

        $this->broadcastConversationMessage($message->fresh());
    }

    // ---- Helpers ----

    protected function getOrCreateConversation(User $user, Contact $contact, WhatsappAccount $account): Conversation
    {
        return Conversation::firstOrCreate(
            ['user_id' => $user->id, 'contact_id' => $contact->id, 'whatsapp_account_id' => $account->id],
            ['status' => 'open', 'priority' => 'medium', 'is_bot_active' => true]
        );
    }

    protected function findOrCreateContact(User $user, string $phone, ?string $profileName = null): Contact
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        $countryCode = '91';
        $localPhone = $phone;

        if (strlen($phone) > 10) {
            $countryCode = substr($phone, 0, strlen($phone) - 10);
            $localPhone = substr($phone, -10);
        }

        $contact = Contact::firstOrCreate(
            ['user_id' => $user->id, 'phone' => $localPhone],
            ['country_code' => $countryCode, 'status' => 'active', 'source' => 'whatsapp', 'opted_in_at' => now()]
        );

        // Update contact name from WhatsApp profile name if not already set
        if ($profileName && empty($contact->name)) {
            $contact->update(['name' => $profileName]);
        }

        return $contact;
    }

    protected function extractIncomingContent(string $type, array $data): ?string
    {
        return match ($type) {
            'text' => $data['text']['body'] ?? null,
            'image' => $data['image']['caption'] ?? '[Image]',
            'video' => $data['video']['caption'] ?? '[Video]',
            'audio' => '[Audio]',
            'document' => $data['document']['filename'] ?? '[Document]',
            'sticker' => '[Sticker]',
            'location' => '[Location]',
            'contacts' => '[Contact]',
            'interactive' => $data['interactive']['button_reply']['title'] ?? $data['interactive']['list_reply']['title'] ?? '[Interactive]',
            'button' => $data['button']['text'] ?? '[Button]',
            'reaction' => $data['reaction']['emoji'] ?? '[Reaction]',
            default => null,
        };
    }

    protected function determineMessageCategory(string $type, ?MessageTemplate $template): string
    {
        if ($template) return $template->category;
        return 'service';
    }

    protected function notifyAgents(User $businessOwner, Conversation $conversation, Contact $contact, ?string $content): void
    {
        $contactName = $contact->name ?? $contact->phone;
        $preview = $content ? substr($content, 0, 100) : 'New message received';

        if ($conversation->assigned_agent_id) {
            $agent = User::find($conversation->assigned_agent_id);
            if ($agent) {
                $this->notificationService->send($agent, "Message from {$contactName}", $preview, 'message', null, [
                    'conversation_id' => $conversation->id,
                    'contact_id' => $contact->id,
                ]);
            }
        }

        $this->notificationService->send($businessOwner, "Message from {$contactName}", $preview, 'message', null, [
            'conversation_id' => $conversation->id,
            'contact_id' => $contact->id,
        ]);
    }

    public function markConversationAsRead(Conversation $conversation): void
    {
        if ($conversation->unread_count < 1) {
            return;
        }

        $conversation->update(['unread_count' => 0]);
        $latestMessage = $conversation->messages()->latest('id')->first();

        if ($latestMessage) {
            $this->broadcastConversationMessage($latestMessage->fresh(), $conversation->fresh(['contact:id,name,phone', 'assignedAgent:id,name']));
        }
    }

    protected function broadcastConversationMessage(Message $message, ?Conversation $conversation = null): void
    {
        $conversation = $conversation
            ? $conversation->fresh(['contact:id,name,phone', 'assignedAgent:id,name'])
            : $message->conversation()->with(['contact:id,name,phone', 'assignedAgent:id,name'])->first();

        if (!$conversation) {
            return;
        }

            try {
                event(new ConversationMessageUpdated(
                    $message->fresh(),
                    $conversation,
                    Conversation::where('user_id', $conversation->user_id)->sum('unread_count')
                ));
            } catch (\Exception $e) {
                Log::warning('Conversation broadcast failed: ' . $e->getMessage(), [
                    'conversation_id' => $conversation->id,
                    'message_id' => $message->id,
                ]);
            }
    }

    public function sendWhatsAppFlow(
        User $user,
        WhatsappAccount $account,
        Contact $contact,
        string $flowId,
        string $flowToken,
        string $flowCta = 'Open Form'
    ): ?Message {
        $conversation = $this->getOrCreateConversation($user, $contact, $account);

        $cost = $this->walletService->getMessageCost('service', $user);

        if ($cost > 0 && !$user->wallet?->hasBalance($cost)) {
            Log::channel('whatsapp')->warning('Insufficient wallet balance for flow send', [
                'user_id' => $user->id,
                'balance' => $user->wallet?->balance ?? 0,
                'cost' => $cost,
            ]);
            return null;
        }

        $message = Message::create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
            'contact_id' => $contact->id,
            'whatsapp_account_id' => $account->id,
            'direction' => 'outbound',
            'type' => 'interactive',
            'content' => "WhatsApp Flow: {$flowCta}",
            'interactive_data' => [
                'type' => 'flow',
                'flow_id' => $flowId,
                'flow_token' => $flowToken,
                'flow_cta' => $flowCta,
            ],
            'status' => 'queued',
            'cost' => $cost,
            'message_category' => 'service',
            'sent_by' => auth()->user()?->name ?? 'system',
        ]);

        if ($cost > 0) {
            $transaction = $this->walletService->debit(
                $user, $cost, "WhatsApp Flow to {$contact->phone}", 'message', $message->id
            );

            if (!$transaction) {
                $this->failMessage($message, 'INSUFFICIENT_BALANCE', 'Wallet balance too low');
                $message = $message->fresh();
                $this->broadcastConversationMessage($message);
                return $message;
            }
        }

        try {
            $result = app(\App\Services\WhatsappApiService::class)->sendFlowMessage(
                $account,
                $contact->country_code . $contact->phone,
                $flowId,
                $flowToken,
                $flowCta
            );

            if ($result['success']) {
                $message->update([
                    'wamid' => $result['wamid'] ?? null,
                    'meta_resp' => $result,
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);

                $conversation->update([
                    'last_message' => "WhatsApp Flow: {$flowCta}",
                    'last_message_at' => now(),
                ]);
            } else {
                $message->update([
                    'status' => 'failed',
                    'error_message' => $result['error_message'] ?? ($result['error'] ?? 'Flow send failed'),
                    'meta_resp' => $result,
                    'failed_at' => now(),
                ]);
                $this->refundFailedFlow($message, $contact);
            }
        } catch (\Exception $e) {
            $message->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'failed_at' => now(),
            ]);
            $this->refundFailedFlow($message, $contact);
        }

        $message = $message->fresh();
        $this->broadcastConversationMessage($message);

        return $message;
    }

    protected function refundFailedFlow(Message $message, Contact $contact): void
    {
        if ($message->cost > 0) {
            $this->walletService->credit(
                $message->user,
                $message->cost,
                "Refund: Failed WhatsApp Flow to {$contact->phone}",
                'refund',
                'message',
                $message->id
            );
            $message->update(['cost' => 0]);
        }
    }
}
