<?php

namespace App\Http\Controllers;

use App\Services\CallTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class CallWebhookController extends Controller
{
    public function __construct(
        protected CallTrackingService $callService
    ) {}

    /**
     * Exotel webhook
     */
    public function exotel(Request $request): Response
    {
        $data = $request->all();
        Log::info('Exotel webhook', $data);

        $this->callService->handleExotelWebhook($data);

        return response('', 200);
    }

    /**
     * Knowlarity webhook
     */
    public function knowlarity(Request $request): JsonResponse
    {
        $data = $request->all();
        Log::info('Knowlarity webhook', $data);

        $this->callService->handleKnowlarityWebhook($data);

        return response()->json(['status' => 'ok']);
    }

    /**
     * Mcube webhook
     */
    public function mcube(Request $request): Response
    {
        $data = $request->all();
        Log::info('Mcube webhook', $data);

        $this->callService->handleMcubeWebhook($data);

        return response('', 200);
    }

    /**
     * Generic/universal call webhook
     * Accepts any format and attempts to parse
     */
    public function generic(Request $request): JsonResponse
    {
        $data = $request->all();
        Log::info('Generic call webhook', $data);

        // Try to determine provider
        if (isset($data['CallSid']) || isset($data['SID'])) {
            $this->callService->handleExotelWebhook($data);
        } elseif (isset($data['call_id']) && isset($data['call_status'])) {
            $this->callService->handleKnowlarityWebhook($data);
        } elseif (isset($data['callerNumber']) || isset($data['Call-Id'])) {
            $this->callService->handleMcubeWebhook($data);
        } else {
            // Generic fallback - log it
            Log::warning('Unknown call webhook format', $data);
        }

        return response()->json(['status' => 'ok']);
    }
}