<?php

use App\Http\Controllers\Api\ApiFormController;
use App\Http\Controllers\Api\ApiLeadController;
use App\Http\Controllers\Api\ApiOrganizationController;
use App\Http\Controllers\Api\ApiStageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Lead365 REST API v1
|--------------------------------------------------------------------------
| Authentication: Bearer token in Authorization header
| OR: ?api_token=your_token query parameter
|
| Base URL: /api/v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->middleware('api.token')->group(function () {

    // Organization
    Route::get('/organization', [ApiOrganizationController::class, 'show']);

    // Leads
    Route::apiResource('leads', ApiLeadController::class)->names('api.leads');

    // Stages (read-only)
    Route::get('/stages', [ApiStageController::class, 'index']);

    // Forms
    Route::get('/forms', [ApiFormController::class, 'index']);
    Route::post('/forms/{slug}/submit', [ApiFormController::class, 'submit']);

    // Ping
    Route::get('/ping', function () {
        return response()->json([
            'success' => true,
            'message' => 'Lead365 API is running',
            'version' => '1.0',
            'timestamp' => now()->toIso8601String(),
        ]);
    });
});

// Zapier-specific endpoints (same token auth)
Route::prefix('v1/zapier')->middleware('api.token')->group(function () {

    // Zapier authentication test
    Route::get('/auth/test', function () {
        $token = app('current_api_token');
        return response()->json([
            'success' => true,
            'organization' => $token->organization->name,
            'user' => $token->user->name,
        ]);
    });

    // Zapier triggers (polling)
    Route::get('/leads/new', function () {
        $token = app('current_api_token');
        $leads = \App\Models\Lead::where('organization_id', $token->organization_id)
            ->with(['stage', 'assignedUser'])
            ->latest()
            ->take(10)
            ->get();

        $service = app(\App\Services\WebhookService::class);
        return response()->json($leads->map(fn($l) => $service->buildLeadPayload($l)));
    });

    Route::get('/leads/won', function () {
        $token = app('current_api_token');
        $wonStages = \App\Models\PipelineStage::where('organization_id', $token->organization_id)
            ->where('is_won', true)->pluck('id');

        $leads = \App\Models\Lead::where('organization_id', $token->organization_id)
            ->whereIn('pipeline_stage_id', $wonStages)
            ->with(['stage', 'assignedUser'])
            ->latest()
            ->take(10)
            ->get();

        $service = app(\App\Services\WebhookService::class);
        return response()->json($leads->map(fn($l) => $service->buildLeadPayload($l)));
    });

    // Zapier actions
    Route::post('/leads/create', [ApiLeadController::class, 'store']);
});

// Pabbly-specific endpoints
Route::prefix('v1/pabbly')->middleware('api.token')->group(function () {

    // Pabbly subscription (they send data here)
    Route::post('/leads', [ApiLeadController::class, 'store']);

    // Pabbly webhook endpoint (they call this)
    Route::post('/webhook', function (\Illuminate\Http\Request $request) {
        $token = app('current_api_token');
        $data = $request->all();

        // Map Pabbly data to Lead365 format
        $leadData = [
            'name' => $data['name'] ?? $data['full_name'] ?? $data['contact_name'] ?? 'Pabbly Lead',
            'phone' => $data['phone'] ?? $data['mobile'] ?? $data['phone_number'] ?? null,
            'email' => $data['email'] ?? $data['email_address'] ?? null,
            'city' => $data['city'] ?? $data['location'] ?? null,
            'source' => 'api',
            'custom_fields' => array_diff_key($data, array_flip(['name', 'full_name', 'phone', 'mobile', 'email', 'city'])),
        ];

        $leadService = app(\App\Services\LeadService::class);
        $lead = $leadService->createLead($token->organization_id, $leadData, $token->user_id);

        return response()->json([
            'success' => true,
            'lead_id' => $lead->id,
            'message' => 'Lead created',
        ], 201);
    });
});

/*
|--------------------------------------------------------------------------
| Meta WhatsApp Business webhook (inbound messages + delivery statuses)
|--------------------------------------------------------------------------
| Callback URL to configure once on the Meta app (WhatsApp → Configuration):
|   {APP_URL}/api/webhook/whatsapp
| GET  = Meta's verification handshake (hub.mode / hub.verify_token / hub.challenge)
| POST = messages, statuses and template updates; the controller validates the
|        X-Hub-Signature-256 header against the app secret before processing.
| Each WABA is subscribed to this app automatically when a number is connected
| (Integrations → WhatsApp → Your number).
*/

Route::get('/webhook/whatsapp', [\App\Http\Controllers\Webhook\WhatsappWebhookController::class, 'verify']);
Route::post('/webhook/whatsapp', [\App\Http\Controllers\Webhook\WhatsappWebhookController::class, 'handle']);
