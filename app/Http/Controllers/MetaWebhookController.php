<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessMetaWebhookLead;
use App\Services\MetaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class MetaWebhookController extends Controller
{
    public function __construct(
        protected MetaService $metaService
    ) {}

    /**
     * Handle Meta webhook (GET = verify, POST = events)
     */
    public function handle(Request $request): JsonResponse|Response
    {
        if ($request->isMethod('GET')) {
            return $this->verify($request);
        }

        if (!$this->hasValidSignature($request)) {
            Log::warning('Meta webhook signature verification failed');
            return response()->json(['status' => 'invalid signature'], 401);
        }

        return $this->processEvent($request);
    }

    /**
     * Verify the X-Hub-Signature-256 header Meta signs every POST with,
     * so this public endpoint can't be fed forged events.
     */
    protected function hasValidSignature(Request $request): bool
    {
        $secret = config('leadflow.meta.app_secret');

        if (!$secret) {
            Log::error('META_APP_SECRET not configured; rejecting webhook event.');
            return false;
        }

        $header = $request->header('X-Hub-Signature-256', '');

        if (!str_starts_with($header, 'sha256=')) {
            return false;
        }

        $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $header);
    }

    /**
     * Verify webhook subscription (GET)
     */
    protected function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        Log::info('Meta webhook verification attempt', [
            'mode' => $mode,
            'token' => $token,
        ]);

        $result = $this->metaService->verifyWebhook($mode, $token, $challenge);

        if ($result !== null) {
            Log::info('Meta webhook verified successfully');
            return response($result, 200);
        }

        Log::warning('Meta webhook verification failed');
        return response('Forbidden', 403);
    }

    /**
     * Process webhook event (POST)
     */
     protected function processEvent(Request $request): JsonResponse
    {
        $payload = $request->all();

        if (($payload['object'] ?? '') !== 'page') {
            return response()->json(['status' => 'ignored'], 200);
        }

        $entries = $payload['entry'] ?? [];

        foreach ($entries as $entry) {
            $pageId = $entry['id'] ?? null;
            $changes = $entry['changes'] ?? [];

            foreach ($changes as $change) {
                if (($change['field'] ?? '') !== 'leadgen') continue;

                $leadgenId = $change['value']['leadgen_id'] ?? null;
                $formId = $change['value']['form_id'] ?? null;

                if (!$pageId || !$leadgenId) continue;

                Log::info('Meta lead received via webhook', [
                    'page_id' => $pageId,
                    'leadgen_id' => $leadgenId,
                    'form_id' => $formId,
                ]);

                ProcessMetaWebhookLead::dispatch($pageId, $leadgenId, $formId);
            }
        }

        return response()->json(['status' => 'ok'], 200);
    }
}