<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessGoogleWebhookLead;
use App\Models\GoogleAdsIntegration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Receives Google Ads lead form submissions.
 *
 * Google POSTs JSON to the webhook URL configured on the lead form asset and
 * includes the shared "Key" as `google_key` in the body (there is no signature
 * header). The URL carries a per-organization token, and the key is verified
 * against the one stored for that integration.
 */
class GoogleAdsWebhookController extends Controller
{
    public function handle(Request $request, string $token): JsonResponse
    {
        $integration = GoogleAdsIntegration::where('webhook_token', $token)->first();

        if (!$integration || !$integration->is_active) {
            return response()->json(['status' => 'not found'], 404);
        }

        $payload = $request->json()->all() ?: $request->all();

        $expected = $integration->decryptedWebhookKey();
        $received = (string) ($payload['google_key'] ?? '');

        if (!$expected || !hash_equals($expected, $received)) {
            Log::channel('google_ads')->warning('[GoogleAds] Webhook key mismatch', ['integration_id' => $integration->id]);
            return response()->json(['status' => 'invalid key'], 401);
        }

        unset($payload['google_key']); // never persist/queue the secret

        $integration->forceFill(['last_webhook_at' => now()])->save();

        // "Send test data" button in Google Ads: acknowledge, don't create a CRM lead
        if (filter_var($payload['is_test'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $integration->forceFill(['webhook_verified_at' => now()])->save();
            Log::channel('google_ads')->info('[GoogleAds] Test webhook received', ['integration_id' => $integration->id]);
            return response()->json(['status' => 'test ok'], 200);
        }

        if (empty($payload['lead_id'])) {
            return response()->json(['status' => 'ignored'], 200);
        }

        Log::channel('google_ads')->info('[GoogleAds] Lead received via webhook', [
            'integration_id' => $integration->id,
            'lead_id' => $payload['lead_id'],
            'form_id' => $payload['form_id'] ?? null,
            'campaign_id' => $payload['campaign_id'] ?? null,
        ]);

        $integration->forceFill(['webhook_verified_at' => $integration->webhook_verified_at ?? now()])->save();

        ProcessGoogleWebhookLead::dispatch($integration->id, $payload);

        return response()->json(['status' => 'ok'], 200);
    }
}
