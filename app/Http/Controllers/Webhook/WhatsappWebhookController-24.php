<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\WhatsappAccount;
use App\Services\MessageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsappWebhookController extends Controller
{
    public function verify(Request $request)
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        Log::channel('whatsapp')->info('Webhook verification', [
            'mode' => $mode,
            'token_match' => $token === config('whatify.whatsapp.verify_token'),
        ]);

        if ($mode === 'subscribe' && $token === config('whatify.whatsapp.verify_token')) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    public function handle(Request $request)
    {
        // Get raw JSON to avoid Laravel's deep nesting normalization
        $rawPayload = $request->getContent();
        $payload = json_decode($rawPayload, true, 512, JSON_THROW_ON_ERROR);

        Log::channel('whatsapp')->debug('Webhook received', [
            'object' => $payload['object'] ?? 'unknown',
            'entries' => count($payload['entry'] ?? []),
        ]);

        if (!isset($payload['entry'])) {
            return response()->json(['status' => 'ok']);
        }

        try {
            foreach ($payload['entry'] as $entry) {
                $changes = $entry['changes'] ?? [];

                foreach ($changes as $change) {
                    $field = $change['field'] ?? '';
                    $value = $change['value'] ?? [];

                    if ($field === 'messages') {
                        $this->processMessagesValue($value);
                    } elseif ($field === 'account_update') {
                        Log::channel('whatsapp')->info('Account update webhook', ['value' => $value]);
                    } elseif ($field === 'phone_number_name_update') {
                        Log::channel('whatsapp')->info('Phone name update', ['value' => $value]);
                    } elseif ($field === 'message_template_status_update') {
                        $this->processTemplateStatusUpdate($value);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Webhook processing error', [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
            ]);
        }

        return response()->json(['status' => 'ok']);
    }

    protected function processMessagesValue(array $value): void
    {
        $metadata = $value['metadata'] ?? [];
        $phoneNumberId = $metadata['phone_number_id'] ?? null;
        $displayPhoneNumber = $metadata['display_phone_number'] ?? null;

        if (!$phoneNumberId) {
            Log::channel('whatsapp')->warning('No phone_number_id in webhook');
            return;
        }

        $account = WhatsappAccount::where('phone_number_id', $phoneNumberId)
            ->where('status', 'connected')
            ->first();

        if (!$account) {
            Log::channel('whatsapp')->warning('Account not found for phone_number_id', [
                'phone_number_id' => $phoneNumberId,
                'display_phone' => $displayPhoneNumber,
            ]);
            return;
        }

        // Process incoming messages
        $messages = $value['messages'] ?? [];
        foreach ($messages as $messageData) {
            $this->processIncomingMessage($account, $messageData);
        }

        // Process status updates
        $statuses = $value['statuses'] ?? [];
        foreach ($statuses as $statusData) {
            $this->processStatusUpdate($statusData);
        }
    }

    protected function processIncomingMessage(WhatsappAccount $account, array $messageData): void
    {
        $from = $messageData['from'] ?? null;
        $wamid = $messageData['id'] ?? null;
        $type = $messageData['type'] ?? 'text';
        $timestamp = (int) ($messageData['timestamp'] ?? time());

        if (!$from || !$wamid) return;

        // Check duplicate
        if (Message::where('wamid', $wamid)->exists()) {
            Log::channel('whatsapp')->debug('Duplicate message ignored', ['wamid' => $wamid]);
            return;
        }

        Log::channel('whatsapp')->info('Processing incoming message', [
            'from' => $from,
            'type' => $type,
            'wamid' => $wamid,
            'account_id' => $account->id,
        ]);

        // Process synchronously instead of queue (more reliable for now)
        try {
            $messageService = app(MessageService::class);
            $message = $messageService->processIncoming(
                $account,
                $from,
                $wamid,
                $type,
                $messageData,
                $timestamp
            );

            Log::channel('whatsapp')->info('Message saved', [
                'message_id' => $message->id,
                'contact_id' => $message->contact_id,
                'conversation_id' => $message->conversation_id,
            ]);

            // Trigger automation synchronously for now
            try {
                $engine = app(\App\Services\AutomationEngine::class);
                $automations = $engine->findMatchingAutomations(
                    $account->user_id,
                    'keyword',
                    ['content' => $message->content ?? '', 'contact_id' => $message->contact_id]
                );

                if ($automations->isEmpty()) {
                    $automations = $engine->findMatchingAutomations(
                        $account->user_id,
                        'incoming_message',
                        ['content' => $message->content ?? '', 'contact_id' => $message->contact_id]
                    );
                }

                foreach ($automations->take(1) as $automation) {
                    $conversation = $message->conversation;

                    if ($conversation && !$conversation->is_bot_active) {
                        if ($conversation->bot_paused_until && $conversation->bot_paused_until->isPast()) {
                            $conversation->update(['is_bot_active' => true, 'bot_paused_until' => null]);
                        } else {
                            continue;
                        }
                    }

                    // Check for paused automation waiting for response
                    $pausedLog = \App\Models\AutomationLog::where('contact_id', $message->contact_id)
                        ->where('status', 'paused')
                        ->latest()
                        ->first();

                    if ($pausedLog) {
                        $engine->handleResponse($pausedLog, $message->content ?? '');
                    } else {
                        $engine->executeAutomation(
                            $automation,
                            $message->contact,
                            $conversation,
                            ['trigger_message' => $message->content ?? '']
                        );
                    }
                }
            } catch (\Exception $e) {
                Log::channel('whatsapp')->error('Automation trigger failed', ['error' => $e->getMessage()]);
            }

        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Failed to process incoming message', [
                'error' => $e->getMessage(),
                'from' => $from,
                'wamid' => $wamid,
            ]);
        }
    }

    protected function processStatusUpdate(array $statusData): void
    {
        $wamid = $statusData['id'] ?? null;
        $status = $statusData['status'] ?? null;
        $timestamp = (int) ($statusData['timestamp'] ?? time());

        if (!$wamid || !$status) return;

        Log::channel('whatsapp')->debug('Status update', [
            'wamid' => $wamid,
            'status' => $status,
        ]);

        $message = Message::where('wamid', $wamid)->first();

        if (!$message) {
            Log::channel('whatsapp')->debug('Message not found for status update', ['wamid' => $wamid]);
            return;
        }

        // Handle failed status
        if ($status === 'failed') {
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

            // Refund wallet
            if ($message->cost > 0) {
                try {
                    app(\App\Services\WalletService::class)->credit(
                        $message->user,
                        $message->cost,
                        "Refund: Failed message to {$message->contact?->phone}",
                        'refund',
                        'message',
                        $message->id
                    );
                    $message->update(['cost' => 0]);
                } catch (\Exception $e) {
                    Log::channel('whatsapp')->error('Refund failed', ['error' => $e->getMessage()]);
                }
            }

            Log::channel('whatsapp')->warning('Message failed', [
                'message_id' => $message->id,
                'error_code' => $errorCode,
                'error' => $errorTitle,
            ]);

            return;
        }

        // Update status
        $statusMap = [
            'sent' => ['status' => 'sent', 'field' => 'sent_at'],
            'delivered' => ['status' => 'delivered', 'field' => 'delivered_at'],
            'read' => ['status' => 'read', 'field' => 'read_at'],
        ];

        if (isset($statusMap[$status])) {
            $updateData = ['status' => $statusMap[$status]['status']];
            $updateData[$statusMap[$status]['field']] = \Carbon\Carbon::createFromTimestamp($timestamp);
            $message->update($updateData);

            // Update campaign contact status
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
    }

    protected function processTemplateStatusUpdate(array $value): void
    {
        $templateName = $value['message_template_name'] ?? null;
        $templateId = $value['message_template_id'] ?? null;
        $event = $value['event'] ?? null;
        $reason = $value['reason'] ?? null;

        if (!$templateName || !$event) return;

        Log::channel('whatsapp')->info('Template status update', [
            'name' => $templateName,
            'event' => $event,
            'reason' => $reason,
        ]);

        $newStatus = match($event) {
            'APPROVED' => 'approved',
            'REJECTED' => 'rejected',
            'PENDING_DELETION' => 'disabled',
            'DISABLED' => 'disabled',
            'PAUSED' => 'paused',
            'IN_APPEAL' => 'pending',
            default => null,
        };

        if ($newStatus) {
            \App\Models\MessageTemplate::where('name', $templateName)
                ->orWhere('template_id_meta', $templateId)
                ->update([
                    'status' => $newStatus,
                    'rejection_reason' => $reason,
                ]);
        }
    }
}