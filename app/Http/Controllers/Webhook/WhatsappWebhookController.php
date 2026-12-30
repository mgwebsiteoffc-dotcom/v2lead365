<?php

namespace App\Http\Controllers\Webhook;

use App\Events\CallSignalUpdated;
use App\Events\CallTimelineUpdated;
use App\Events\ConversationMessageUpdated;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateAiReplyJob;
use App\Models\AiAgent;
use App\Models\AutomationLog;
use App\Models\Call;
use App\Models\CallPermission;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\WhatsappAccount;
use App\Models\WhatsappFlow;
use App\Models\WhatsappFlowResponse;
use App\Services\BookingService;
use App\Services\IntentSignalService;
use App\Services\AutomationEngine;
use App\Services\CallBillingService;
use App\Services\MessageService;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WhatsappWebhookController extends Controller
{
    public function verify(Request $request)
    {
        // Meta uses dots in parameter names: hub.mode, hub.verify_token, hub.challenge
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        if ($mode === 'subscribe' && $token === config('whatify.whatsapp.verify_token')) {
            // Return the raw challenge as plain text
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    public function handle(Request $request)
    {
        $traceId = 'wa_' . Str::uuid()->toString();
        $startedAt = microtime(true);
        $rawPayload = $request->getContent();

        // Log every hit unconditionally, before any parsing/validation can throw,
        // so we can always see exactly what was sent and by whom.
        $this->logIncomingRequest($request, $rawPayload, $traceId);

        if (!$this->isFromMeta($request, $rawPayload, $traceId)) {
            return response()->json(['status' => 'invalid signature'], 403);
        }

        try {
            $payload = json_decode($rawPayload, true, 512, JSON_THROW_ON_ERROR);


            if (!isset($payload['entry'])) {
                return response()->json(['status' => 'ok']);
            }

            foreach ($payload['entry'] as $entry) {
                $changes = $entry['changes'] ?? [];

                foreach ($changes as $change) {
                    $field = $change['field'] ?? '';
                    $value = $change['value'] ?? [];

                    match ($field) {
                        'messages' => $this->processMessagesValue($value, $traceId),
                        'message_echoes' => $this->processMessageEchoes($value, $traceId),
                        'account_update' => $this->processAccountUpdate($value),
                        'phone_number_name_update' => $this->processPhoneNumberNameUpdate($value),
                        'message_template_status_update' => $this->processTemplateStatusUpdate($value),
                        'calls' => $this->processCallsValue($value, $traceId),
                        default => Log::channel('whatsapp')->info('Webhook received unhandled field', [
                            'trace_id' => $traceId,
                            'field' => $field,
                        ]),
                    };
                }
            }
        } catch (\JsonException $e) {
            Log::channel('whatsapp')->error('Webhook JSON parse error', [
                'trace_id' => $traceId,
                'error' => $e->getMessage(),
            ]);
        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Webhook processing error', [
                'trace_id' => $traceId,
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
            ]);
        }



        return response()->json(['status' => 'ok']);
    }

    /**
     * Log the raw inbound request so we can always see exactly what Meta (or
     * anyone else) sent, regardless of whether it parses or validates.
     */
    protected function logIncomingRequest(Request $request, string $rawPayload, string $traceId): void
    {
        Log::channel('whatsapp')->info('Webhook request received', [
            'trace_id' => $traceId,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'has_signature_header' => $request->hasHeader('X-Hub-Signature-256'),
            'content_type' => $request->header('Content-Type'),
            'content_length' => strlen($rawPayload),
            'body' => $rawPayload,
        ]);
    }

    /**
     * Verify the X-Hub-Signature-256 header Meta sends on every webhook call
     * (HMAC-SHA256 of the raw body, keyed with the app secret) so we only
     * trust payloads that actually came from Meta.
     */
    protected function isFromMeta(Request $request, string $rawPayload, string $traceId): bool
    {
        $secret = config('whatify.whatsapp.app_secret');

        if (!$secret) {
            Log::channel('whatsapp')->warning('Webhook signature verification skipped: WHATSAPP_APP_SECRET not configured', [
                'trace_id' => $traceId,
            ]);
            return true;
        }

        $signatureHeader = $request->header('X-Hub-Signature-256', '');

        if (!$signatureHeader || !str_starts_with($signatureHeader, 'sha256=')) {
            Log::channel('whatsapp')->warning('Webhook request rejected: missing/malformed X-Hub-Signature-256 header', [
                'trace_id' => $traceId,
                'ip' => $request->ip(),
            ]);
            return false;
        }

        $expected = 'sha256=' . hash_hmac('sha256', $rawPayload, $secret);

        if (!hash_equals($expected, $signatureHeader)) {
            Log::channel('whatsapp')->warning('Webhook request rejected: signature mismatch (not from Meta)', [
                'trace_id' => $traceId,
                'ip' => $request->ip(),
            ]);
            return false;
        }

        Log::channel('whatsapp')->info('Webhook signature verified: request confirmed from Meta', [
            'trace_id' => $traceId,
        ]);

        return true;
    }

    /**
     * message_echoes carries copies of messages sent from other devices
     * (is_echo: true). We don't currently need to store these, but we must
     * accept them gracefully and return 200 or Meta will fail the field
     * subscription's validation request.
     */
    protected function processMessageEchoes(array $value, string $traceId): void
    {
        $messages = $value['message_echoes'] ?? [];

        Log::channel('whatsapp')->info('Webhook message_echoes received', [
            'trace_id' => $traceId,
            'count' => count($messages),
        ]);
    }

    protected function processMessagesValue(array $value, string $traceId): void
    {
        $metadata = $value['metadata'] ?? [];
        $phoneNumberId = $metadata['phone_number_id'] ?? null;
        $displayPhoneNumber = $metadata['display_phone_number'] ?? null;

        if (!$phoneNumberId) {
            Log::channel('whatsapp')->warning('Webhook messages payload missing phone_number_id', [
                'trace_id' => $traceId,
            ]);
            return;
        }

        $account = WhatsappAccount::where('phone_number_id', $phoneNumberId)
            ->where('status', 'connected')
            ->first();

        if (!$account) {
            Log::channel('whatsapp')->warning('Connected WhatsApp account not found for webhook metadata', [
                'trace_id' => $traceId,
                'phone_number_id' => $phoneNumberId,
                'display_phone_number' => $displayPhoneNumber,
            ]);
            return;
        }

        // Build a map of wa_id => profile name from the contacts array WhatsApp sends alongside messages
        $contacts = $value['contacts'] ?? [];
        $profileNames = [];
        foreach ($contacts as $c) {
            $waId = $c['wa_id'] ?? null;
            $name = $c['profile']['name'] ?? null;
            if ($waId && $name) {
                $profileNames[$waId] = $name;
            }
        }

        $messages = $value['messages'] ?? [];
        foreach ($messages as $messageData) {
            $from = $messageData['from'] ?? null;
            $profileName = ($from && isset($profileNames[$from])) ? $profileNames[$from] : null;
            $this->processIncomingMessage($account, $messageData, $traceId, $profileName);
        }

        $statuses = $value['statuses'] ?? [];
        foreach ($statuses as $statusData) {
            $this->processStatusUpdate($statusData, $traceId);
        }
    }

    protected function processIncomingMessage(WhatsappAccount $account, array $messageData, string $traceId, ?string $profileName = null): void
    {
        $from = $messageData['from'] ?? null;
        $wamid = $messageData['id'] ?? null;
        $type = $messageData['type'] ?? 'text';
        $timestamp = (int)($messageData['timestamp'] ?? time());

        if (!$from || !$wamid) {
            Log::channel('whatsapp')->warning('Incoming message missing sender or wamid', [
                'trace_id' => $traceId,
                'from' => $from,
                'wamid' => $wamid,
            ]);
            return;
        }

        if (Message::where('wamid', $wamid)->exists()) {
            return;
        }

        $this->logIfCallPermissionResponse($account, $from, $messageData, $traceId);

        try {
            $this->captureFlowResponseIfPresent($account, $messageData, $traceId);

            $messageService = app(MessageService::class);
            $message = $messageService->processIncoming(
                $account,
                $from,
                $wamid,
                $type,
                $messageData,
                $timestamp,
                $profileName
            );

            

            $this->triggerAutomations($account, $message);

            // Smart Follow-ups: a reply (or opt-out) stops every running sequence for this lead.
            if (\Illuminate\Support\Schema::hasTable('followup_sequence_enrollments')) {
                app(\App\Services\FollowUpSequenceService::class)->stopOnReply($account->user_id, $from, (string) $message->content);
            }

        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Incoming message processing failed', [
                'trace_id' => $traceId,
                'error' => $e->getMessage(),
                'from' => $from,
                'wamid' => $wamid,
            ]);
        }
    }

    protected function captureFlowResponseIfPresent(WhatsappAccount $account, array $messageData, string $traceId): void
    {
        if (($messageData['type'] ?? '') !== 'interactive') {
            return;
        }

        $interactive = $messageData['interactive'] ?? [];

        if (!isset($interactive['nfm_reply'])) {
            return;
        }

        $nfmReply = $interactive['nfm_reply'];
        $rawResponseJson = $nfmReply['response_json'] ?? [];
        $responseJson = [];

        if (is_string($rawResponseJson)) {
            try {
                $decoded = json_decode($rawResponseJson, true, 512, JSON_THROW_ON_ERROR);
                $responseJson = is_array($decoded) ? $decoded : [];
            } catch (\JsonException $e) {
                Log::channel('whatsapp')->warning('Flow response_json decode failed', [
                    'trace_id' => $traceId,
                    'error' => $e->getMessage(),
                ]);
                $responseJson = [];
            }
        } elseif (is_array($rawResponseJson)) {
            $responseJson = $rawResponseJson;
        }

        $flowToken = $responseJson['flow_token'] ?? null;
        $responseKeys = array_keys($responseJson);

        

        if (count($responseKeys) === 1 && in_array('flow_token', $responseKeys, true)) {
            Log::channel('whatsapp')->warning('Flow submission contains only flow_token', [
                'trace_id' => $traceId,
                'flow_token' => $flowToken,
            ]);
        }

        $from = $messageData['from'] ?? null;
        if (!$from) {
            Log::channel('whatsapp')->warning('Flow submission missing sender', [
                'trace_id' => $traceId,
                'flow_token' => $flowToken,
            ]);
            return;
        }

        $contact = $this->findContactByIncomingPhone($account->user_id, $from);
        if (!$contact) {
            Log::channel('whatsapp')->warning('Flow submission contact not found', [
                'trace_id' => $traceId,
                'user_id' => $account->user_id,
                'from' => $from,
                'flow_token' => $flowToken,
            ]);
            return;
        }

        // Find flow by flow_token if available, otherwise fallback to latest flow
        $flow = null;
        
        if ($flowToken) {
            $flow = WhatsappFlow::where('user_id', $account->user_id)
                ->where('flow_token', $flowToken)
                ->first();
        }
        
        // Fallback: get latest flow for this user if token doesn't match
        if (!$flow) {
            $flow = WhatsappFlow::where('user_id', $account->user_id)
                ->latest()
                ->first();
        }

        if (!$flow) {
            Log::channel('whatsapp')->warning('Flow submission could not be mapped to flow', [
                'trace_id' => $traceId,
                'user_id' => $account->user_id,
                'flow_token' => $flowToken,
            ]);
            return;
        }

        WhatsappFlowResponse::create([
            'whatsapp_flow_id' => $flow->id,
            'contact_id' => $contact->id,
            'response_data' => $responseJson,
        ]);

        // Prototype V3: a completed flow is an intent signal (+15 "EMI / price flow
        // completed") on the matching lead, and the structured answers go into the
        // lead timeline so reps see what the customer chose without retyping.
        $this->handleFlowCompletion($account, $flow, $contact, $from, $responseJson);
    }

    protected function handleFlowCompletion(WhatsappAccount $account, WhatsappFlow $flow, Contact $contact, string $from, array $responseJson): void
    {
        try {
            $owner = $account->user_id ? \App\Models\User::find($account->user_id) : null;
            $organizationId = $owner?->organization_id;

            if (! $organizationId || ! \Illuminate\Support\Schema::hasTable('lead_signals')) {
                return;
            }

            $localPhone = substr(preg_replace('/[^0-9]/', '', $from), -10);
            $lead = \App\Models\Lead::where('organization_id', $organizationId)
                ->where('phone', 'like', '%' . $localPhone)
                ->orderByDesc('id')
                ->first();

            if (! $lead) {
                return;
            }

            // Visit / demo / trial flows create the booking straight away (reminders follow).
            if (\Illuminate\Support\Schema::hasTable('bookings') && isset($responseJson['visit_date'], $responseJson['visit_slot'])) {
                app(BookingService::class)->fromFlowResponse($flow, $responseJson, $contact, $lead, $account);
            }

            unset($responseJson['flow_token']);
            $answers = collect($responseJson)
                ->map(fn ($value, $key) => ucfirst(str_replace('_', ' ', (string) $key)) . ': ' . (is_array($value) ? implode(', ', $value) : (string) $value))
                ->implode(' · ');

            app(IntentSignalService::class)->record($lead, 'flow_completed', trim('Completed WhatsApp flow “' . $flow->name . '”' . ($answers !== '' ? ' — ' . $answers : '')), ['flow_id' => $flow->id]);
        } catch (\Throwable $e) {
            Log::channel('whatsapp')->warning('Flow completion signal failed', ['flow_id' => $flow->id, 'error' => $e->getMessage()]);
        }
    }

    protected function triggerAutomations(WhatsappAccount $account, Message $message): void
    {
        try {
            $engine = app(AutomationEngine::class);
            $conversation = $message->conversation;

            if ($conversation && !$conversation->is_bot_active) {
                if ($conversation->bot_paused_until && $conversation->bot_paused_until->isPast()) {
                    $conversation->update([
                        'is_bot_active' => true,
                        'bot_paused_until' => null,
                    ]);
                } else {
                    return;
                }
            }

            $pausedLog = AutomationLog::where('contact_id', $message->contact_id)
                ->where('status', 'paused')
                ->latest()
                ->first();

            if ($pausedLog) {
                $conversation?->update(['current_handler' => 'bot']);
                $engine->handleResponse($pausedLog, $message->content ?? '');
                return;
            }

            $payload = [
                'content' => $message->content ?? '',
                'contact_id' => $message->contact_id,
                'conversation_id' => $message->conversation_id,
                'message_id' => $message->id,
                'message_type' => $message->type,
            ];

            $keywordAutomations = $engine->findMatchingAutomations($account->user_id, 'keyword', $payload);

            if ($keywordAutomations->isNotEmpty()) {
                $conversation?->update(['current_handler' => 'bot']);
                foreach ($keywordAutomations->take(1) as $automation) {
                    $engine->executeAutomation(
                        $automation,
                        $message->contact,
                        $conversation,
                        ['trigger_message' => $message->content ?? '']
                    );
                }
                return;
            }

            $incomingAutomations = $engine->findMatchingAutomations($account->user_id, 'incoming_message', $payload);

            if ($incomingAutomations->isNotEmpty()) {
                $conversation?->update(['current_handler' => 'bot']);
                foreach ($incomingAutomations->take(1) as $automation) {
                    $engine->executeAutomation(
                        $automation,
                        $message->contact,
                        $conversation,
                        ['trigger_message' => $message->content ?? '']
                    );
                }
                return;
            }

            if (!$conversation || $conversation->ai_agent_enabled) {
                $agent = AiAgent::where('user_id', $account->user_id)
                    ->where('status', 'active')
                    ->where(function ($q) use ($account) {
                        $q->whereNull('whatsapp_account_id')->orWhere('whatsapp_account_id', $account->id);
                    })
                    // This number's own agent first, then the qualification agent, then the rest.
                    ->orderByRaw('whatsapp_account_id IS NULL')
                    ->orderByRaw('CASE WHEN name = ? THEN 0 ELSE 1 END', [\App\Services\QualificationAgentService::AGENT_NAME])
                    ->orderBy('id')
                    ->first();

                if ($agent) {
                    GenerateAiReplyJob::dispatch($agent, $message)->onQueue('ai');
                }
            }
        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Automation trigger failed', [
                'message_id' => $message->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function processStatusUpdate(array $statusData, ?string $traceId = null): void
    {
        $wamid = $statusData['id'] ?? null;
        $status = $statusData['status'] ?? null;
        $timestamp = (int)($statusData['timestamp'] ?? time());

        if (!$wamid || !$status) {
            return;
        }

        

        $message = Message::where('wamid', $wamid)->first();

        if (!$message) {
            return;
        }

        if ($status === 'failed') {
            $this->handleFailedStatus($message, $statusData, $timestamp);
            return;
        }

        $statusMap = [
            'sent' => ['status' => 'sent', 'field' => 'sent_at'],
            'delivered' => ['status' => 'delivered', 'field' => 'delivered_at'],
            'read' => ['status' => 'read', 'field' => 'read_at'],
        ];

        if (!isset($statusMap[$status])) return;

        $updateData = ['status' => $statusMap[$status]['status']];
        $updateData[$statusMap[$status]['field']] = \Carbon\Carbon::createFromTimestamp($timestamp);
        $message->update($updateData);
        $this->broadcastConversationState($message);

        if ($message->campaign_id) {
            \App\Models\CampaignContact::where('message_id', $message->id)
                ->update(['status' => $statusMap[$status]['status']]);

            $field = match($status) {
                'sent' => 'sent_count',
                'delivered' => 'delivered_count',
                'read' => 'read_count',
                default => null,
            };

            if ($field && $message->campaign) {
                $message->campaign->increment($field);
            }
        }
    }

    protected function handleFailedStatus(Message $message, array $statusData, int $timestamp): void
    {
        $errors = $statusData['errors'] ?? [];
        $errorCode = $errors[0]['code'] ?? 'UNKNOWN';
        $errorTitle = $errors[0]['title'] ?? 'Message failed';
        $errorMessage = $errors[0]['message'] ?? '';

        $message->update([
            'status' => 'failed',
            'error_code' => $errorCode,
            'error_message' => $errorTitle . ($errorMessage ? ": {$errorMessage}" : ''),
            'failed_at' => \Carbon\Carbon::createFromTimestamp($timestamp),
        ]);

        if ($message->cost > 0) {
            try {
                app(WalletService::class)->credit(
                    $message->user,
                    $message->cost,
                    "Refund: Failed message to {$message->contact?->phone}",
                    'refund',
                    'message',
                    $message->id
                );

                $message->update(['cost' => 0]);
            } catch (\Exception $e) {
                Log::channel('whatsapp')->error('Wallet refund failed for failed message', [
                    'message_id' => $message->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->broadcastConversationState($message);
    }

    protected function processTemplateStatusUpdate(array $value): void
    {
        $templateName = $value['message_template_name'] ?? null;
        $templateId = $value['message_template_id'] ?? null;
        $event = $value['event'] ?? null;
        $reason = $value['reason'] ?? null;

        if (!$templateName || !$event) {
            return;
        }

        

        $newStatus = match ($event) {
            'APPROVED' => 'approved',
            'REJECTED' => 'rejected',
            'PENDING_DELETION' => 'disabled',
            'DISABLED' => 'disabled',
            'PAUSED' => 'paused',
            'IN_APPEAL' => 'pending',
            default => null,
        };

        if (!$newStatus) return;

        MessageTemplate::where(function ($q) use ($templateName, $templateId) {
            $q->where('name', $templateName);
            if ($templateId) {
                $q->orWhere('template_id_meta', $templateId);
            }
        })->update([
            'status' => $newStatus,
            'rejection_reason' => $reason,
        ]);
    }

    protected function processAccountUpdate(array $value): void
    {
        // no-op: account updates are currently not used
    }

    protected function processPhoneNumberNameUpdate(array $value): void
    {
        $displayPhoneNumber = $value['display_phone_number'] ?? null;
        $decision = $value['decision'] ?? null;
        $requestedName = $value['requested_verified_name'] ?? null;
        $rejectionReason = $value['rejection_reason'] ?? null;

        if (!$displayPhoneNumber) return;

        $cleanPhone = preg_replace('/[^0-9]/', '', $displayPhoneNumber);

        $account = WhatsappAccount::where('phone_number', $cleanPhone)->first();
        if (!$account) return;

        if ($decision === 'APPROVED') {
            $account->update(['display_name' => $requestedName ?: $account->display_name]);
        }

        if ($decision === 'REJECTED') {
            Log::channel('whatsapp')->warning('Phone name rejected', [
                'account_id' => $account->id,
                'reason' => $rejectionReason,
            ]);
        }
    }

    protected function findContactByIncomingPhone(int $userId, string $from): ?Contact
    {
        $phone = preg_replace('/[^0-9]/', '', $from);
        $localPhone = substr($phone, -10);

        return Contact::where('user_id', $userId)
            ->where('phone', $localPhone)
            ->first();
    }

    protected function broadcastConversationState(Message $message): void
    {
        $conversation = $message->conversation()->with(['contact:id,name,phone', 'assignedAgent:id,name'])->first();

        if (!$conversation) {
            return;
        }

        event(new ConversationMessageUpdated(
            $message->fresh(),
            $conversation,
            Conversation::where('user_id', $conversation->user_id)->sum('unread_count')
        ));
    }

    /**
     * Handles Meta's WhatsApp Calling webhook field. The exact key names below
     * (event, session.sdp, etc.) follow Meta's documented Calling API shape but
     * this surface is newer than the rest of the Cloud API — the raw payload is
     * always logged so any mismatch is easy to spot and correct against a real call.
     */
    protected function processCallsValue(array $value, string $traceId): void
    {
        Log::channel('whatsapp')->info('Calls webhook value received', [
            'trace_id' => $traceId,
            'value' => $value,
        ]);

        $metadata = $value['metadata'] ?? [];
        $phoneNumberId = $metadata['phone_number_id'] ?? null;

        if (!$phoneNumberId) {
            return;
        }

        $account = WhatsappAccount::where('phone_number_id', $phoneNumberId)->first();

        if (!$account) {
            Log::channel('whatsapp')->warning('Calls webhook: no account found for phone_number_id', [
                'trace_id' => $traceId,
                'phone_number_id' => $phoneNumberId,
            ]);
            return;
        }

        foreach (($value['calls'] ?? []) as $callEvent) {
            $this->handleCallEvent($account, $callEvent, $traceId);
        }

        foreach (($value['statuses'] ?? []) as $statusEvent) {
            if (($statusEvent['type'] ?? null) === 'call') {
                $this->handleCallStatusUpdate($account, $statusEvent, $traceId);
            }
        }

        if (isset($value['call_permission'])) {
            $this->handleCallPermissionUpdate($account, $value['call_permission'], $traceId);
        }
    }

    /**
     * Meta reports the customer's phone actually ringing / being answered via the
     * `statuses` array (status: RINGING / ACCEPTED), separate from the `calls`
     * array's `connect` event — which only signals that SDP negotiation finished
     * and can arrive before the customer's phone has even rung. Only ACCEPTED
     * means the customer truly picked up; that's what should flip the UI to
     * "Connected" and start the call timer.
     */
    protected function handleCallStatusUpdate(WhatsappAccount $account, array $statusEvent, string $traceId): void
    {
        $metaCallId = $statusEvent['id'] ?? null;
        $status = strtoupper($statusEvent['status'] ?? '');

        if (!$metaCallId || !$status) {
            return;
        }

        $call = Call::where('meta_call_id', $metaCallId)
            ->where('whatsapp_account_id', $account->id)
            ->first();

        if (!$call) {
            return;
        }

        $recipientUserId = $call->initiated_by ?? $call->user_id;

        switch ($status) {
            case 'RINGING':
                event(new CallSignalUpdated($recipientUserId, $call, 'status', ['status' => 'ringing']));
                break;

            case 'ACCEPTED':
                if ($call->status !== 'connected') {
                    $call->update(['status' => 'connected', 'connected_at' => now()]);
                    event(new CallTimelineUpdated($call));
                }
                event(new CallSignalUpdated($recipientUserId, $call, 'status', ['status' => 'connected']));
                break;

            default:
                Log::channel('whatsapp')->info('Calls webhook: unhandled call status', [
                    'trace_id' => $traceId,
                    'status' => $status,
                    'raw' => $statusEvent,
                ]);
        }
    }

    protected function handleCallEvent(WhatsappAccount $account, array $callEvent, string $traceId): void
    {
        $metaCallId = $callEvent['id'] ?? $callEvent['call_id'] ?? null;
        $event = $callEvent['event'] ?? $callEvent['status'] ?? null;

        if (!$metaCallId || !$event) {
            return;
        }

        $call = Call::where('meta_call_id', $metaCallId)
            ->where('whatsapp_account_id', $account->id)
            ->first();

        if (!$call) {
            Log::channel('whatsapp')->warning('Calls webhook: no local Call record for meta_call_id', [
                'trace_id' => $traceId,
                'meta_call_id' => $metaCallId,
                'event' => $event,
            ]);
            return;
        }

        $recipientUserId = $call->initiated_by ?? $call->user_id;

        switch ($event) {
            case 'connect':
                // SDP negotiation finished — this can arrive before the customer's
                // phone has even rung. Relay the SDP so WebRTC can be made ready,
                // but do NOT mark the call "connected" yet; that happens once the
                // `statuses` webhook reports ACCEPTED (see handleCallStatusUpdate).
                $sdp = $callEvent['session']['sdp'] ?? null;
                if ($sdp) {
                    event(new CallSignalUpdated($recipientUserId, $call, 'answer', ['sdp' => $sdp]));
                }
                break;

            case 'accept':
            case 'accepted':
                if ($call->status !== 'connected') {
                    $call->update(['status' => 'connected', 'connected_at' => now()]);
                }
                event(new CallSignalUpdated($recipientUserId, $call, 'status', ['status' => 'connected']));
                break;

            case 'terminate':
            case 'terminated':
            case 'end':
            case 'ended':
                $this->endCall($call, $callEvent['status_reason'] ?? $callEvent['reason'] ?? 'terminated_by_customer');
                break;

            case 'reject':
            case 'rejected':
                $this->endCall($call, 'rejected');
                break;

            case 'ringing':
                event(new CallSignalUpdated($recipientUserId, $call, 'status', ['status' => 'ringing']));
                break;

            default:
                Log::channel('whatsapp')->info('Calls webhook: unhandled call event', [
                    'trace_id' => $traceId,
                    'event' => $event,
                    'raw' => $callEvent,
                ]);
        }
    }

    protected function endCall(Call $call, string $reason): void
    {
        if (!$call->isActive()) {
            return; // already ended — avoid double-billing on a duplicate webhook delivery
        }

        $endedAt = now();
        $durationSeconds = $call->connected_at ? (int) abs($endedAt->diffInSeconds($call->connected_at)) : 0;

        $call->update([
            'status' => $reason === 'rejected' ? 'rejected' : ($call->connected_at ? 'ended' : 'missed'),
            'ended_at' => $endedAt,
            'duration_seconds' => $durationSeconds,
            'end_reason' => $reason,
        ]);

        if ($durationSeconds > 0 && $call->user) {
            $cost = app(CallBillingService::class)->chargeForCall($call->user, $call);
            if ($cost !== null) {
                $call->update(['cost' => $cost]);
            }
        }

        event(new CallSignalUpdated($call->initiated_by ?? $call->user_id, $call, 'terminated', ['reason' => $reason]));
        event(new CallTimelineUpdated($call));
    }

    /**
     * Whenever a contact has an outstanding call-permission request, capture
     * the FULL raw payload of their very next inbound message immediately —
     * regardless of its type/shape — and resolve it if it's a call-permission
     * reply. Confirmed real shape (from a live test): the response arrives via
     * the `messages` webhook field (not `calls`) as an inbound message with
     * type "interactive", interactive.type "call_permission_reply", and
     * interactive.call_permission_reply.response of "accept" or "reject".
     */
    protected function logIfCallPermissionResponse(WhatsappAccount $account, string $from, array $messageData, string $traceId): void
    {
        $contact = $this->findContactByIncomingPhone($account->user_id, $from);

        if (!$contact) {
            return;
        }

        $permission = CallPermission::where('contact_id', $contact->id)
            ->where('whatsapp_account_id', $account->id)
            ->where('status', 'requested')
            ->latest('requested_at')
            ->first();

        if (!$permission) {
            return;
        }

        Log::channel('whatsapp')->info(' CALL PERMISSION RESPONSE — raw message captured', [
            'trace_id' => $traceId,
            'call_permission_id' => $permission->id,
            'contact_id' => $contact->id,
            'from' => $from,
            'message_type' => $messageData['type'] ?? null,
            'raw_message' => $messageData,
        ]);

        $decision = $this->detectCallPermissionDecision($messageData);

        if ($decision === null) {
            Log::channel('whatsapp')->warning('Could not auto-determine accept/deny from the message above — needs a code fix once the real shape is confirmed', [
                'trace_id' => $traceId,
                'call_permission_id' => $permission->id,
            ]);
            return;
        }

        $permission->update([
            'status' => $decision ? 'granted' : 'denied',
            'granted_at' => $decision ? now() : null,
            'expires_at' => $decision
                ? now()->addHours((int) config('whatify.calling.permission_validity_hours', 168))
                : null,
        ]);

        $this->notifyCallPermissionDecision($permission, $contact, $decision);

        Log::channel('whatsapp')->info('Call permission auto-resolved from inbound message', [
            'trace_id' => $traceId,
            'call_permission_id' => $permission->id,
            'granted' => $decision,
        ]);
    }

    protected function notifyCallPermissionDecision(CallPermission $permission, Contact $contact, bool $granted): void
    {
        if (!$permission->user) {
            return;
        }

        app(\App\Services\NotificationService::class)->send(
            $permission->user,
            $granted ? 'Call permission granted' : 'Call permission denied',
            $granted
                ? "{$contact->name} accepted your call request. You can call them now."
                : "{$contact->name} declined your call request.",
            'call',
        );
    }

    /**
     * Detects an accept/deny signal inside an inbound message that might be
     * the customer's reply to a call-permission request.
     *
     * Primary path (confirmed against a real webhook payload): a message of
     * type "interactive" with interactive.type == "call_permission_reply" and
     * interactive.call_permission_reply.response == "accept" | "reject".
     *
     * Falls back to a conservative keyword check over structured button
     * fields for any other reply shape Meta might send.
     *
     * Returns true (granted), false (denied), or null (couldn't tell).
     */
    protected function detectCallPermissionDecision(array $messageData): ?bool
    {
        if (($messageData['interactive']['type'] ?? null) === 'call_permission_reply') {
            $response = $messageData['interactive']['call_permission_reply']['response'] ?? null;

            return match ($response) {
                'accept' => true,
                'reject' => false,
                default => null,
            };
        }

        // Only trust short, structured fields that identify a button/option choice —
        // never a free-form JSON blob (e.g. nfm_reply.response_json), which could
        // contain "yes"/"no" as an incidental substring of something unrelated.
        $haystacks = [
            $messageData['interactive']['type'] ?? null,
            $messageData['interactive']['button_reply']['id'] ?? null,
            $messageData['interactive']['button_reply']['title'] ?? null,
            $messageData['button']['payload'] ?? null,
            $messageData['button']['text'] ?? null,
        ];

        $text = mb_strtolower(implode(' ', array_filter($haystacks, fn ($h) => is_string($h))));

        if ($text === '') {
            return null;
        }

        $acceptWords = ['always_allow', 'always allow', 'allow', 'accept', 'granted'];
        $denyWords = ['deny', 'decline', 'reject', 'not now'];

        foreach ($denyWords as $word) {
            if (str_contains($text, $word)) return false;
        }

        foreach ($acceptWords as $word) {
            if (str_contains($text, $word)) return true;
        }

        return null;
    }

    /**
     * Best-effort handler for the customer's response to a call-permission
     * request. Field names here are the least certain part of this integration —
     * confirm against a real accepted/denied permission webhook and adjust.
     */
    protected function handleCallPermissionUpdate(WhatsappAccount $account, array $permissionEvent, string $traceId): void
    {
        $from = $permissionEvent['from'] ?? null;
        $response = $permissionEvent['response'] ?? $permissionEvent['status'] ?? null;

        if (!$from || !$response) {
            Log::channel('whatsapp')->info('Calls webhook: unrecognized call_permission payload shape', [
                'trace_id' => $traceId,
                'raw' => $permissionEvent,
            ]);
            return;
        }

        $contact = $this->findContactByIncomingPhone($account->user_id, $from);

        if (!$contact) {
            return;
        }

        $permission = CallPermission::where('contact_id', $contact->id)
            ->where('whatsapp_account_id', $account->id)
            ->where('status', 'requested')
            ->latest('requested_at')
            ->first();

        if (!$permission) {
            return;
        }

        $granted = in_array($response, ['accept', 'accepted', 'granted'], true);

        $permission->update([
            'status' => $granted ? 'granted' : 'denied',
            'granted_at' => $granted ? now() : null,
            'expires_at' => $granted
                ? now()->addHours((int) config('whatify.calling.permission_validity_hours', 168))
                : null,
        ]);

        $this->notifyCallPermissionDecision($permission, $contact, $granted);
    }
}
