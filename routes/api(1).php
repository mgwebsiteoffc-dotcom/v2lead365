<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\ApiAuthController;

// WhatsApp Webhook (no auth, no CSRF)
Route::get('/webhook/whatsapp', [\App\Http\Controllers\Webhook\WhatsappWebhookController::class, 'verify']);
Route::post('/webhook/whatsapp', [\App\Http\Controllers\Webhook\WhatsappWebhookController::class, 'handle']);

// Payment Callbacks (no auth, no CSRF)
Route::post('/payment/razorpay/webhook', [\App\Http\Controllers\Payment\RazorpayController::class, 'webhook'])->name('payment.razorpay.webhook');

// Mobile App API
Route::prefix('v1')->group(function () {

    // Auth
    Route::post('/login', [ApiAuthController::class, 'login']);

    // Authenticated Mobile API Routes
    Route::middleware('auth:sanctum')->group(function () {

        // Profile
        Route::get('/profile', [ApiAuthController::class, 'profile']);
        Route::post('/logout', [ApiAuthController::class, 'logout']);

        // Device Token Registration (for push notifications)
        Route::post('/device-token', [\App\Http\Controllers\Api\DeviceTokenController::class, 'store']);
        Route::delete('/device-token', [\App\Http\Controllers\Api\DeviceTokenController::class, 'destroy']);

        // Notifications
        Route::get('/notifications', [\App\Http\Controllers\Api\NotificationApiController::class, 'index']);
        Route::post('/notifications/read-all', [\App\Http\Controllers\Api\NotificationApiController::class, 'markAllRead']);
        Route::get('/notifications/unread-count', [\App\Http\Controllers\Api\NotificationApiController::class, 'unreadCount']);
        
        // Inbox polling (session auth)
Route::middleware('web')->group(function () {
    Route::get('/v1/conversations/{conversation}/messages', function (Request $request, \App\Models\Conversation $conversation) {
        if (!auth()->check()) return response()->json(['messages' => []], 401);

        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        if ($conversation->user_id !== $owner->id) return response()->json(['messages' => []], 403);

        $afterId = $request->query('after_id', 0);

        $messages = \App\Models\Message::where('conversation_id', $conversation->id)
            ->where('id', '>', $afterId)
            ->orderBy('id', 'asc')
            ->limit(50)
            ->get();

        return response()->json(['messages' => $messages]);
    });

    Route::get('/v1/inbox/updates', function (Request $request) {
        if (!auth()->check()) return response()->json([]);

        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();

        $openCount = \App\Models\Conversation::where('user_id', $owner->id)
            ->where('status', 'open')
            ->count();

        $recentUpdated = \App\Models\Conversation::where('user_id', $owner->id)
            ->where('last_message_at', '>=', now()->subSeconds(5))
            ->select('id', 'last_message', 'last_message_at')
            ->get()
            ->map(function ($conv) {
                return [
                    'id' => $conv->id,
                    'last_message' => $conv->last_message,
                    'has_new' => true,
                ];
            });

        return response()->json([
            'unread_count' => $openCount,
            'updated_conversations' => $recentUpdated,
        ]);
    });
});

        // Dashboard
        Route::get('/dashboard/stats', [\App\Http\Controllers\Api\DashboardApiController::class, 'stats']);

        // Conversations (for inbox)
        Route::get('/conversations', [\App\Http\Controllers\Api\ConversationApiController::class, 'index']);
        Route::get('/conversations/{conversation}', [\App\Http\Controllers\Api\ConversationApiController::class, 'show']);
        Route::get('/conversations/{conversation}/messages', [\App\Http\Controllers\Api\ConversationApiController::class, 'messages']);
        Route::post('/conversations/{conversation}/reply', [\App\Http\Controllers\Api\ConversationApiController::class, 'reply']);
        Route::post('/conversations/{conversation}/assign', [\App\Http\Controllers\Api\ConversationApiController::class, 'assign']);
        Route::post('/conversations/{conversation}/status', [\App\Http\Controllers\Api\ConversationApiController::class, 'updateStatus']);

        // Contacts
        Route::get('/contacts', [\App\Http\Controllers\Api\ContactApiController::class, 'index']);
        Route::get('/contacts/{contact}', [\App\Http\Controllers\Api\ContactApiController::class, 'show']);

        // Campaigns
        Route::get('/campaigns', [\App\Http\Controllers\Api\CampaignApiController::class, 'index']);
        Route::get('/campaigns/{campaign}', [\App\Http\Controllers\Api\CampaignApiController::class, 'show']);

        // Wallet
        Route::get('/wallet', [\App\Http\Controllers\Api\WalletApiController::class, 'index']);

        // Conversations - additional endpoints
Route::post('/conversations/{conversation}/send-template', [\App\Http\Controllers\Api\ConversationApiController::class, 'sendTemplate']);
Route::post('/conversations/{conversation}/toggle-bot', [\App\Http\Controllers\Api\ConversationApiController::class, 'toggleBot']);
Route::post('/conversations/{conversation}/note', [\App\Http\Controllers\Api\ConversationApiController::class, 'addNote']);

// Automations
Route::get('/automations', function (Request $request) {
    $owner = $request->user()->getBusinessOwner() ?? $request->user();
    return response()->json(
        \App\Models\Automation::where('user_id', $owner->id)
            ->select('id', 'name', 'trigger_type', 'status', 'execution_count', 'created_at')
            ->orderBy('created_at', 'desc')
            ->paginate(20)
    );
});

Route::post('/automations/{automation}/toggle', function (Request $request, \App\Models\Automation $automation) {
    $owner = $request->user()->getBusinessOwner() ?? $request->user();
    if ($automation->user_id !== $owner->id) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }
    $automation->update([
        'status' => $automation->status === 'active' ? 'inactive' : 'active',
    ]);
    return response()->json(['success' => true, 'status' => $automation->fresh()->status]);
});
    });

    // External API (API Key auth)
    Route::middleware('auth:sanctum')->prefix('external')->group(function () {
        Route::post('/send-message', [\App\Http\Controllers\Api\ExternalApiController::class, 'sendMessage']);
        Route::post('/send-template', [\App\Http\Controllers\Api\ExternalApiController::class, 'sendTemplate']);
        Route::get('/contacts', [\App\Http\Controllers\Api\ExternalApiController::class, 'contacts']);
        Route::post('/contacts', [\App\Http\Controllers\Api\ExternalApiController::class, 'createContact']);
    });
});

Route::prefix('integrations')->group(function () {
    Route::post('/shopify/webhook/{integrationId}', [\App\Http\Controllers\Webhook\IntegrationWebhookController::class, 'shopify']);
    Route::post('/woocommerce/webhook/{integrationId}', [\App\Http\Controllers\Webhook\IntegrationWebhookController::class, 'woocommerce']);
});

// =============================================
// EXTERNAL API (API Key Authentication)
// =============================================
Route::middleware('api.key')->prefix('v1/external')->group(function () {

    // Messages
    Route::post('/send-message', [\App\Http\Controllers\Api\ExternalApiController::class, 'sendMessage']);
    Route::post('/send-template', [\App\Http\Controllers\Api\ExternalApiController::class, 'sendTemplate']);

    // Contacts
    Route::get('/contacts', [\App\Http\Controllers\Api\ExternalApiController::class, 'contacts']);
    Route::post('/contacts', [\App\Http\Controllers\Api\ExternalApiController::class, 'createContact']);
    Route::get('/contacts/{contact}', [\App\Http\Controllers\Api\ExternalApiController::class, 'showContact']);
    Route::put('/contacts/{contact}', [\App\Http\Controllers\Api\ExternalApiController::class, 'updateContact']);

    // Conversations
    Route::get('/conversations', [\App\Http\Controllers\Api\ExternalApiController::class, 'conversations']);
    Route::get('/conversations/{conversation}/messages', [\App\Http\Controllers\Api\ExternalApiController::class, 'conversationMessages']);

    // Campaigns
    Route::get('/campaigns', [\App\Http\Controllers\Api\ExternalApiController::class, 'campaigns']);
    Route::get('/campaigns/{campaign}', [\App\Http\Controllers\Api\ExternalApiController::class, 'campaignShow']);

    // Templates
    Route::get('/templates', [\App\Http\Controllers\Api\ExternalApiController::class, 'templates']);

    // Wallet
    Route::get('/wallet/balance', [\App\Http\Controllers\Api\ExternalApiController::class, 'walletBalance']);

    // Webhook test
    Route::get('/ping', function () {
        return response()->json(['status' => 'ok', 'timestamp' => now()->toIso8601String()]);
    });
});