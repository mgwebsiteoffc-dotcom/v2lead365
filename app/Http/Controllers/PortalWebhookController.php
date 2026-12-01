<?php

namespace App\Http\Controllers;

use App\Models\PortalIntegration;
use App\Notifications\NewLeadNotification;
use App\Services\LeadService;
use App\Services\JustDialLeadMapper;
use App\Services\MagicBricksLeadMapper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Receives lead pushes from portals (MagicBricks, JustDial, ...).
 *
 * The URL carries a per-organization token; the secret is sent by the portal as
 * `X-Webhook-Secret`, `Authorization: Bearer <secret>`, `?secret=` or a `secret` body field.
 * JustDial pushes via GET query params and expects a plain-text `RECEIVED` reply.
 */
class PortalWebhookController extends Controller
{
    public function handle(Request $request, string $portal, string $token, LeadService $leads, MagicBricksLeadMapper $magicBricks, JustDialLeadMapper $justDial): JsonResponse|Response
    {
        if (!isset(PortalIntegration::PORTALS[$portal])) {
            return response()->json(['status' => 'not found'], 404);
        }

        $integration = PortalIntegration::where('portal', $portal)->where('webhook_token', $token)->first();
        if (!$integration || !$integration->is_active) {
            return response()->json(['status' => 'not found'], 404);
        }

        if (!$integration->organization->hasIntegration($portal)) {
            return response()->json(['status' => 'integration not included in plan'], 403);
        }

        $payload = $request->json()->all() ?: $request->all();

        $received = (string) ($request->header('X-Webhook-Secret')
            ?: $request->bearerToken()
            ?: $request->query('secret')
            ?: ($payload['secret'] ?? ''));
        $expected = $integration->decryptedSecret();

        if (!$expected || !hash_equals($expected, $received)) {
            Log::warning('[Portal] Webhook secret mismatch', ['portal' => $portal, 'integration_id' => $integration->id]);
            return response()->json(['status' => 'invalid secret'], 401);
        }

        unset($payload['secret']);

        $data = match ($portal) {
            'magicbricks' => $magicBricks->map($payload),
            'justdial' => $justDial->map($payload),
        };

        if (empty($data['phone']) && empty($data['email'])) {
            if ($portal === 'justdial') {
                return response('mobile or email is required', 422)->header('Content-Type', 'text/plain');
            }
            return response()->json(['status' => 'rejected', 'message' => 'mobile or email is required'], 422);
        }

        try {
            $lead = $leads->createLead($integration->organization_id, $data);
        } catch (\Throwable $e) {
            Log::error('[Portal] Failed to create lead', ['portal' => $portal, 'integration_id' => $integration->id, 'error' => $e->getMessage()]);
            return $portal === 'justdial'
                ? response('ERROR', 500)->header('Content-Type', 'text/plain')
                : response()->json(['status' => 'error'], 500);
        }

        $integration->forceFill(['last_webhook_at' => now()])->save();

        if ($lead->wasRecentlyCreated) {
            $integration->increment('total_leads');

            try {
                $integration->organization->users()
                    ->whereIn('role', ['admin', 'manager'])
                    ->where('is_active', true)
                    ->get()
                    ->each(fn ($u) => $u->notify(new NewLeadNotification($lead)));
            } catch (\Throwable $e) {
                Log::error('[Portal] Failed to notify team', ['error' => $e->getMessage()]);
            }
        }

        // JustDial's Lead API treats only the literal text RECEIVED as success
        if ($portal === 'justdial') {
            return response('RECEIVED', 200)->header('Content-Type', 'text/plain');
        }

        return response()->json([
            'status' => 'ok',
            'lead_id' => $lead->id,
            'duplicate' => !$lead->wasRecentlyCreated,
        ], 200);
    }
}
