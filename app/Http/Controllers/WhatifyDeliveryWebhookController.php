<?php

namespace App\Http\Controllers;

use App\Models\WhatsappAutomationMessage;
use App\Models\WhatsappPlatformSetting;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Receives WhatsApp delivery status callbacks from Whatify for messages sent
 * by the "Send WhatsApp" automation action and updates the message's delivery
 * status. Billing is not driven from here: the wallet is already deducted the
 * moment Whatify's API accepts the message. The settle calls below only act
 * on legacy pending holds (created before immediate billing) and are no-ops
 * for completed debits.
 *
 * Whatify's exact webhook payload isn't fixed here, so this accepts several
 * common field name variants. Configure this URL (with ?secret=...) in the
 * Whatify dashboard — the secret is generated in Super Admin ▸ WhatsApp
 * Automation and must match, or the payload is rejected.
 */
class WhatifyDeliveryWebhookController extends Controller
{
    public function __construct(protected WalletService $walletService) {}

    public function handle(Request $request): JsonResponse
    {
        $setting = WhatsappPlatformSetting::current();
        $secret = $request->query('secret') ?? $request->header('X-Webhook-Secret');

        if (empty($setting->webhook_secret) || $secret !== $setting->webhook_secret) {
            return response()->json(['success' => false, 'message' => 'Invalid webhook secret'], 401);
        }

        $payload = $request->all();
        Log::info('Whatify delivery webhook', $payload);

        $messageId = $payload['message_id'] ?? $payload['messageId'] ?? $payload['id'] ?? null;
        $status = strtolower((string) ($payload['status'] ?? $payload['event'] ?? $payload['type'] ?? ''));

        if (empty($messageId)) {
            return response()->json(['success' => false, 'message' => 'Missing message_id'], 422);
        }

        $message = WhatsappAutomationMessage::where('whatify_message_id', $messageId)->first();

        if (!$message) {
            return response()->json(['success' => false, 'message' => 'Unknown message_id'], 404);
        }

        if (in_array($message->status, ['delivered', 'failed'], true)) {
            return response()->json(['success' => true, 'message' => 'Already settled']);
        }

        $delivered = in_array($status, ['delivered', 'read'], true);
        $failed = in_array($status, ['failed', 'undelivered', 'error', 'expired', 'rejected'], true);

        if ($delivered) {
            if ($message->wallet_transaction_id) {
                $this->walletService->settleDelivered($message->walletTransaction);
            }
            $message->update(['status' => 'delivered', 'delivered_at' => now()]);
        } elseif ($failed) {
            if ($message->wallet_transaction_id) {
                $this->walletService->settleFailed($message->walletTransaction, $status ?: 'delivery failed');
            }
            $message->update(['status' => 'failed', 'error_message' => $status ?: 'Delivery failed', 'failed_at' => now()]);
        } else {
            // Unrecognized/intermediate status (e.g. "sent") — nothing to settle yet.
            return response()->json(['success' => true, 'message' => 'Status noted, awaiting final delivery state']);
        }

        return response()->json(['success' => true]);
    }
}
