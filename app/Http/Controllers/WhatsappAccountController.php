<?php

namespace App\Http\Controllers;

use App\Models\WhatsappAccount;
use App\Jobs\SyncTemplates;
use App\Services\WhatsappApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappAccountController extends Controller
{
    public function __construct(
        protected WhatsappApiService $whatsappApi
    ) {}

    public function index()
    {
        $user = auth()->user();
        $owner = $user->getBusinessOwner() ?? $user;

        $accounts = WhatsappAccount::where('user_id', $owner->id)
            ->with('business')
            ->withCount('conversations')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('whatsapp.accounts.index', compact('accounts'));
    }

    public function create()
    {
        // The guided Embedded Signup wizard is the default "connect a number"
        // experience — the manual credentials form (self::manual) is nearly
        // always missed when it's just a link buried inside this page, so it
        // now lives at its own route instead of being what "Connect Number"
        // takes people to.
        return redirect()->route('whatsapp.accounts.embeddedSignup');
    }

    public function manual()
    {
        $user = auth()->user();

        if (!$user->canUseFeature('whatsapp_numbers')) {
            return back()->with('error', 'WhatsApp number limit reached. Please upgrade your plan.');
        }

        return view('whatsapp.accounts.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'phone_number' => ['required', 'string', 'max:20'],
            'phone_number_id' => ['required', 'string', 'max:100'],
            'waba_id' => ['required', 'string', 'max:100'],
            'business_id_meta' => ['nullable', 'string', 'max:100'],
            'access_token' => ['required', 'string'],
            'display_name' => ['nullable', 'string', 'max:255'],
        ]);

        $user = auth()->user();

        if (!$user->canUseFeature('whatsapp_numbers')) {
            return back()->with('error', 'WhatsApp number limit reached.');
        }

        $business = $user->business;
        if (!$business) {
            return back()->with('error', 'Please create a business profile first.');
        }

        $account = WhatsappAccount::create([
            'user_id' => $user->id,
            'business_id' => $business->id,
            'phone_number' => $validated['phone_number'],
            'phone_number_id' => $validated['phone_number_id'],
            'waba_id' => $validated['waba_id'],
            'business_id_meta' => $validated['business_id_meta'],
            'access_token' => $validated['access_token'],
            'display_name' => $validated['display_name'],
            'status' => 'pending',
            'webhook_secret' => Str::random(32),
        ]);

        $phoneInfo = $this->whatsappApi->getPhoneNumberInfo($account);

        if ($phoneInfo['success']) {
            $account->update([
                'status' => 'connected',
                'display_name' => $phoneInfo['data']['verified_name'] ?? $account->display_name,
                'quality_rating' => $phoneInfo['data']['quality_rating'] ?? 'UNKNOWN',
                'connected_at' => now(),
            ]);

            $this->whatsappApi->registerWebhook($account, url('/api/webhook/whatsapp'));
            SyncTemplates::dispatch($account)->onQueue('default');

            \App\Services\ActivityLogger::log('whatsapp_account_connected', 'WhatsappAccount', $account->id);

            return redirect()->route('whatsapp.accounts.index')
                ->with('success', 'WhatsApp account connected successfully!');
        }

        $account->update(['status' => 'disconnected']);

        return back()->with('error', 'Failed to verify WhatsApp account. Please check your credentials.')
            ->withInput();
    }

    public function show(WhatsappAccount $account)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($account->user_id !== $owner->id, 403, 'Unauthorized');

        $phoneInfo = [];
        $businessProfile = [];

        if ($account->isConnected()) {
            $phoneInfo = $this->whatsappApi->getPhoneNumberInfo($account);
            $businessProfile = $this->whatsappApi->getBusinessProfile($account);
        }

        $stats = [
            'total_messages' => $account->messages()->count(),
            'messages_today' => $account->messages()->whereDate('created_at', today())->count(),
            'conversations' => $account->conversations()->where('status', 'open')->count(),
            'templates' => $account->templates()->count(),
            'approved_templates' => $account->templates()->where('status', 'approved')->count(),
        ];

        return view('whatsapp.accounts.show', compact('account', 'phoneInfo', 'businessProfile', 'stats'));
    }

 public function syncTemplates(WhatsappAccount $account)
{
    $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
    abort_if($account->user_id !== $owner->id, 403);

    // Run synchronously instead of queue
    try {
        $job = new \App\Jobs\SyncTemplates($account);
        $job->handle(app(\App\Services\WhatsappApiService::class));

        $templateCount = $account->templates()->count();

        return back()->with('success', "Templates synced successfully! {$templateCount} templates found.");
    } catch (\Exception $e) {
        Log::error('Template sync failed', ['error' => $e->getMessage()]);
        return back()->with('error', 'Template sync failed: ' . $e->getMessage());
    }
}

public function resubscribe(WhatsappAccount $account)
{
    $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
    abort_if($account->user_id !== $owner->id, 403);

    $version = config('whatify.whatsapp.api_version', 'v18.0');

    // Sending requires the number to be registered for Cloud API (separate from
    // webhook subscription — Embedded Signup's OTP step does NOT do this).
    $pin = (string) random_int(100000, 999999);
    $registerResult = $this->registerPhoneNumber($account->access_token, $account->phone_number_id, $version, $pin);

    $subscribeResult = $this->subscribeWabaToApp($account->access_token, $account->waba_id, $version);

    if ($registerResult['success']) {
        $settings = $account->settings ?? [];
        $settings['two_step_pin'] = $pin;
        $account->update(['settings' => $settings]);
    }

    if (!$registerResult['success'] || !$subscribeResult['success']) {
        Log::warning('Manual WABA fix-connection failed', [
            'account_id' => $account->id,
            'register' => $registerResult,
            'subscribe' => $subscribeResult,
        ]);

        if (!$registerResult['success']) {
            $registerError = $registerResult['data']['error']['code'] ?? null;

            if ($registerError == 133009) {
                return back()->with('error', 'This number already has a two-step verification PIN set that we don\'t know. You\'ll need to find the existing PIN (set when the number was originally added to WhatsApp) and register it manually via the Meta API, or reset the PIN in Meta Business Suite → WhatsApp Manager, then try again.');
            }

            return back()->with('error', 'Could not register this number for sending messages: ' . ($registerResult['data']['error']['message'] ?? 'unknown error') . '. Meta may not have finished granting permission yet — wait a minute and try again.');
        }

        return back()->with('warning', 'Number registered for sending, but the webhook subscription still failed. Messages can now be sent, but incoming messages/status updates may not arrive yet — try this again in a minute.');
    }

    $account->update([
        'status' => 'connected',
        'connected_at' => $account->connected_at ?? now(),
    ]);

    return back()->with('success', 'Number registered and webhook subscription confirmed! This account is now fully connected for sending and receiving messages.');
}

public function testMessage(Request $request, WhatsappAccount $account)
{
    $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
    abort_if($account->user_id !== $owner->id, 403);

    $validated = $request->validate([
        'phone' => 'required|string|min:10',
        'message' => 'required|string|max:4096',
    ]);

    $phone = preg_replace('/[^0-9]/', '', $validated['phone']);

    // Ensure phone has country code
    if (strlen($phone) === 10) {
        $phone = '91' . $phone;
    }

    $result = app(\App\Services\WhatsappApiService::class)->sendTextMessage(
        $account,
        $phone,
        $validated['message']
    );

    if ($result['success']) {
        return back()->with('success', "Test message sent successfully! Message ID: {$result['wamid']}");
    }

    $errorMessage = $result['error_message'] ?? 'Unknown error';
    $errorCode = $result['error_code'] ?? '';

    // Provide helpful error messages
    $helpText = match(true) {
        str_contains($errorMessage, '133010') => "\n\nThis means the SENDING number ({$account->phone_number}) was never registered for Cloud API — Embedded Signup verifies the number but doesn't register it for sending. Go to this number's page and click \"Retry Registration & Subscription\".",
        str_contains($errorMessage, '131030') => "\n\nRecipient phone number is not on WhatsApp.",
        str_contains($errorMessage, '131047') => "\n\nYou've exceeded your messaging limit. Wait or upgrade your messaging tier.",
        str_contains($errorMessage, '132000') => "\n\nTemplate parameter count mismatch.",
        str_contains($errorMessage, '130429') => "\n\nRate limit hit. Wait a moment and try again.",
        default => '',
    };

    return back()->with('error', "Failed ({$errorCode}): {$errorMessage}{$helpText}");
}

    public function disconnect(WhatsappAccount $account)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($account->user_id !== $owner->id, 403, 'Unauthorized');

        $account->update([
            'status' => 'disconnected',
            'access_token' => null,
        ]);

        \App\Services\ActivityLogger::log('whatsapp_account_disconnected', 'WhatsappAccount', $account->id);

        return redirect()->route('whatsapp.accounts.index')
            ->with('success', 'WhatsApp account disconnected.');
    }

    public function destroy(WhatsappAccount $account)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($account->user_id !== $owner->id, 403, 'Unauthorized');

        DB::transaction(function () use ($account) {
            // Account is soft-deleted, so the DB's cascadeOnDelete FKs never fire.
            // Remove dependent inbox/template/flow data explicitly instead.
            $account->messages()->delete();
            $account->conversations()->delete();
            $account->templates()->forceDelete();
            $account->flows()->delete();
            $account->delete();
        });

        \App\Services\ActivityLogger::log('whatsapp_account_deleted', 'WhatsappAccount', $account->id);

        return redirect()->route('whatsapp.accounts.index')
            ->with('success', 'WhatsApp account and all associated messages, templates, and flows have been removed.');
    }

    public function updateInboundWebhook(Request $request, WhatsappAccount $account)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($account->user_id !== $owner->id, 403, 'Unauthorized');

        $validated = $request->validate([
            'webhook_url' => ['nullable', 'url', 'max:2048'],
            'webhook_enabled' => ['nullable', 'boolean'],
        ]);

        $enabled = (bool) ($validated['webhook_enabled'] ?? false);
        $webhookUrl = trim((string) ($validated['webhook_url'] ?? ''));

        if ($enabled && $webhookUrl === '') {
            return back()->with('error', 'Webhook URL is required when webhook is enabled.');
        }

        $settings = $account->settings ?? [];
        $settings['inbound_webhook_enabled'] = $enabled;

        $account->update([
            'webhook_url' => $webhookUrl !== '' ? $webhookUrl : null,
            'webhook_secret' => $account->webhook_secret ?: Str::random(32),
            'settings' => $settings,
        ]);

        return back()->with('success', $enabled
            ? 'Inbound webhook enabled. Incoming panel messages will now be delivered to your endpoint with a short delay.'
            : 'Inbound webhook saved but disabled. Enable it to start receiving messages.');
    }

    public function testInboundWebhook(Request $request, WhatsappAccount $account)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($account->user_id !== $owner->id, 403, 'Unauthorized');

        $validated = $request->validate([
            'webhook_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $webhookUrl = trim((string) ($validated['webhook_url'] ?? ''));
        if ($webhookUrl === '') {
            $webhookUrl = (string) ($account->webhook_url ?? '');
        }

        if ($webhookUrl === '') {
            return back()->with('error', 'Webhook URL is required for test delivery.');
        }

        $secret = $account->webhook_secret ?: Str::random(32);

        if (!$account->webhook_secret) {
            $account->update(['webhook_secret' => $secret]);
        }

        $payload = [
            'event' => 'webhook.test',
            'timestamp' => now()->toIso8601String(),
            'account' => [
                'id' => $account->id,
                'phone_number' => $account->phone_number,
                'display_name' => $account->display_name,
            ],
            'test_message' => 'This is a webhook connectivity test from Whatify.',
        ];

        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
        $signature = hash_hmac('sha256', $encoded, $secret);

        try {
            $response = Http::timeout(config('whatify.webhooks.timeout_seconds', 15))
                ->acceptJson()
                ->withHeaders([
                    'X-Whatify-Event' => 'webhook.test',
                    'X-Whatify-Account-Id' => (string) $account->id,
                    'X-Whatify-Signature' => $signature,
                ])
                ->post($webhookUrl, $payload);

            if ($response->successful()) {
                return back()->with('success', "Webhook test delivered successfully (HTTP {$response->status()}).");
            }

            return back()->with('error', "Webhook test failed with HTTP {$response->status()}. Response: " . str($response->body())->limit(300));
        } catch (\Throwable $e) {
            return back()->with('error', 'Webhook test failed: ' . $e->getMessage());
        }
    }

public function embeddedSignup()
{
    $user = auth()->user();

    if (!$user->canUseFeature('whatsapp_numbers')) {
        return back()->with('error', 'WhatsApp number limit reached. Please upgrade your plan.');
    }

    $appId = config('whatify.whatsapp.app_id');
    $configId = config('whatify.whatsapp.config_id');
    $sdkVersion = config('whatify.whatsapp.api_version', 'v18.0');
    $setupVideoUrl = config('whatify.whatsapp.setup_video_url');

    if (!$appId || !$configId) {
        return back()->with('error', 'WhatsApp Embedded Signup is not configured. Please contact admin.');
    }

    return view('whatsapp.accounts.embedded-signup', compact('appId', 'configId', 'sdkVersion', 'setupVideoUrl'));
}

public function embeddedSignupCallback(Request $request)
{
    $user = auth()->user();
    $version = config('whatify.whatsapp.api_version', 'v18.0');

    $code = $request->input('code');
    $wabaId = $request->input('waba_id');
    $phoneNumberId = $request->input('phone_number_id');

    \Log::info('Embedded signup callback', [
        'has_code' => !empty($code),
        'waba_id' => $wabaId,
        'phone_number_id' => $phoneNumberId,
        'code_length' => strlen($code ?? ''),
    ]);

    if (!$code) {
        return redirect()->route('whatsapp.accounts.embeddedSignup')
            ->with('error', 'Facebook login failed. No authorization code received.');
    }

    try {
        $accessToken = null;

        // Check if code is already an access token (starts with EAA)
        if (str_starts_with($code, 'EAA')) {
            $accessToken = $code;
            \Log::info('Code is already an access token');
        } else {
            // Exchange code for access token
            $tokenResponse = Http::get("https://graph.facebook.com/{$version}/oauth/access_token", [
                'client_id' => config('whatify.whatsapp.app_id'),
                'client_secret' => config('whatify.whatsapp.app_secret'),
                'code' => $code,
            ]);

            \Log::info('Token exchange response', ['status' => $tokenResponse->status(), 'body' => $tokenResponse->json()]);

            if ($tokenResponse->successful()) {
                $accessToken = $tokenResponse->json('access_token');
            }

            if (!$accessToken) {
                // Try as short-lived token exchange
                $tokenResponse2 = Http::get("https://graph.facebook.com/{$version}/oauth/access_token", [
                    'grant_type' => 'fb_exchange_token',
                    'client_id' => config('whatify.whatsapp.app_id'),
                    'client_secret' => config('whatify.whatsapp.app_secret'),
                    'fb_exchange_token' => $code,
                ]);

                if ($tokenResponse2->successful()) {
                    $accessToken = $tokenResponse2->json('access_token');
                }
            }
        }

        if (!$accessToken) {
            return redirect()->route('whatsapp.accounts.embeddedSignup')
                ->with('error', 'Failed to get access token from Facebook. Please try again.');
        }

        \Log::info('Got access token', ['token_prefix' => substr($accessToken, 0, 20)]);

        // If WABA ID was captured from frontend session info, use it directly
        if ($wabaId && $phoneNumberId) {
            \Log::info('Using session info from frontend', ['waba_id' => $wabaId, 'phone_number_id' => $phoneNumberId]);
            return $this->createAccountFromIds($user, $accessToken, $wabaId, $phoneNumberId);
        }

        // Otherwise try to find WABA ID from the token
        // Method 1: Debug token to find granted WABA
        $debugResponse = Http::withToken($accessToken)
            ->get("https://graph.facebook.com/{$version}/debug_token", [
                'input_token' => $accessToken,
            ]);

        \Log::info('Debug token response', ['body' => $debugResponse->json()]);

        if ($debugResponse->successful()) {
            $debugData = $debugResponse->json('data', []);
            $granularScopes = $debugData['granular_scopes'] ?? [];

            foreach ($granularScopes as $scope) {
                if (in_array($scope['permission'] ?? '', ['whatsapp_business_messaging', 'whatsapp_business_management'])) {
                    $targetIds = $scope['target_ids'] ?? [];
                    if (!empty($targetIds)) {
                        $wabaId = $targetIds[0];
                        \Log::info('Found WABA from debug token', ['waba_id' => $wabaId]);
                        break;
                    }
                }
            }
        }

        // Method 2: List businesses and find WABAs
        if (!$wabaId) {
            \Log::info('Trying to find WABA via businesses endpoint');

            $bizResponse = Http::withToken($accessToken)
                ->get("https://graph.facebook.com/{$version}/me/businesses", [
                    'fields' => 'id,name',
                ]);

            \Log::info('Businesses response', ['body' => $bizResponse->json()]);

            if ($bizResponse->successful()) {
                $businesses = $bizResponse->json('data', []);

                foreach ($businesses as $biz) {
                    // Try owned WABAs
                    $wabaResp = Http::withToken($accessToken)
                        ->get("https://graph.facebook.com/{$version}/{$biz['id']}/owned_whatsapp_business_accounts", [
                            'fields' => 'id,name,account_review_status',
                        ]);

                    \Log::info("WABAs for business {$biz['id']}", ['body' => $wabaResp->json()]);

                    if ($wabaResp->successful()) {
                        $wabas = $wabaResp->json('data', []);
                        if (!empty($wabas)) {
                            $wabaId = $wabas[0]['id'];
                            \Log::info('Found WABA from businesses', ['waba_id' => $wabaId]);
                            break;
                        }
                    }

                    // Try client WABAs
                    $clientWabaResp = Http::withToken($accessToken)
                        ->get("https://graph.facebook.com/{$version}/{$biz['id']}/client_whatsapp_business_accounts", [
                            'fields' => 'id,name',
                        ]);

                    if ($clientWabaResp->successful()) {
                        $clientWabas = $clientWabaResp->json('data', []);
                        if (!empty($clientWabas)) {
                            $wabaId = $clientWabas[0]['id'];
                            \Log::info('Found client WABA', ['waba_id' => $wabaId]);
                            break;
                        }
                    }
                }
            }
        }

        // Method 3: Try shared WABAs endpoint directly
        if (!$wabaId) {
            $sharedResponse = Http::withToken($accessToken)
                ->get("https://graph.facebook.com/{$version}/me/whatsapp_business_accounts", [
                    'fields' => 'id,name',
                ]);

            \Log::info('Shared WABAs response', ['body' => $sharedResponse->json()]);

            if ($sharedResponse->successful()) {
                $sharedWabas = $sharedResponse->json('data', []);
                if (!empty($sharedWabas)) {
                    $wabaId = $sharedWabas[0]['id'];
                }
            }
        }

        if (!$wabaId) {
            \Log::warning('Could not find WABA ID after all methods');

            // Last resort: redirect to manual setup with the access token pre-filled
            return redirect()->route('whatsapp.accounts.create')
                ->with('error', 'Could not auto-detect your WhatsApp Business Account. Please enter your Phone Number ID and WABA ID manually below.')
                ->with('access_token', $accessToken)
                ->with('info', 'Your access token has been pre-filled. Find your WABA ID and Phone Number ID in Meta Business Suite → WhatsApp Manager.');
        }

        // Get phone numbers
        if (!$phoneNumberId) {
            $phonesResponse = Http::withToken($accessToken)
                ->get("https://graph.facebook.com/{$version}/{$wabaId}/phone_numbers", [
                    'fields' => 'id,display_phone_number,verified_name,quality_rating,status',
                ]);

            \Log::info('Phone numbers response', ['body' => $phonesResponse->json()]);

            if ($phonesResponse->successful()) {
                $phones = $phonesResponse->json('data', []);
                if (!empty($phones)) {
                    $phoneNumberId = $phones[0]['id'];
                }
            }
        }

        if (!$phoneNumberId) {
            return redirect()->route('whatsapp.accounts.create')
                ->with('error', 'WhatsApp Business Account found but no phone number registered. Please add a phone number in Meta Business Suite first, then try again.')
                ->with('access_token', $accessToken);
        }

        return $this->createAccountFromIds($user, $accessToken, $wabaId, $phoneNumberId);

    } catch (\Exception $e) {
        \Log::error('Embedded signup failed', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);

        return redirect()->route('whatsapp.accounts.embeddedSignup')
            ->with('error', 'Setup failed: ' . $e->getMessage());
    }
}

protected function createAccountFromIds($user, string $accessToken, string $wabaId, string $phoneNumberId)
{
    $version = config('whatify.whatsapp.api_version', 'v18.0');

    // Get phone number details
    $phoneInfoResponse = Http::withToken($accessToken)
        ->get("https://graph.facebook.com/{$version}/{$phoneNumberId}", [
            'fields' => 'verified_name,display_phone_number,quality_rating,status,name_status',
        ]);

    $phoneInfo = $phoneInfoResponse->json();

    \Log::info('Phone info', ['body' => $phoneInfo]);

    $phoneNumber = $phoneInfo['display_phone_number'] ?? '';
    $displayName = $phoneInfo['verified_name'] ?? '';
    $qualityRating = $phoneInfo['quality_rating'] ?? 'UNKNOWN';

    $cleanPhone = preg_replace('/[^0-9]/', '', $phoneNumber);

    if (empty($cleanPhone)) {
        $cleanPhone = 'pending_' . $phoneNumberId;
    }

    // Check existing. Meta can issue a different phone_number_id for what is
    // still the same real-world number (re-registration, WABA migration, redoing
    // Embedded Signup after a full disconnect) — also match on the actual phone
    // number so those reconnects update the existing row (keeping its id) instead
    // of creating a duplicate account that orphans the number's contacts/history
    // from the Inbox.
    $existingAccount = WhatsappAccount::where('user_id', $user->id)
        ->where(function ($query) use ($phoneNumberId, $cleanPhone) {
            $query->where('phone_number_id', $phoneNumberId);

            if (!str_starts_with($cleanPhone, 'pending_')) {
                $query->orWhere('phone_number', $cleanPhone);
            }
        })
        ->first();

    // Two things Embedded Signup's popup does NOT do for you, both required for a
    // fully working number:
    //  1. Register the number for Cloud API sending (without this, every send
    //     fails with error 133010 "Account not registered").
    //  2. Subscribe the app to the WABA so Meta delivers message/status webhooks.
    // The OBO permission grant can lag a few seconds behind the callback firing,
    // so both retry before giving up — doing either unchecked (the old behavior)
    // is what leaves numbers "connected" in our DB but non-functional on Meta's side.
    $pin = (string) random_int(100000, 999999);
    $registerResult = $this->registerPhoneNumber($accessToken, $phoneNumberId, $version, $pin);
    $subscribeResult = $this->subscribeWabaToApp($accessToken, $wabaId, $version);
    $fullyConnected = $registerResult['success'] && $subscribeResult['success'];
    $connectionStatus = $fullyConnected ? 'connected' : 'pending';

    $settings = $registerResult['success'] ? ['two_step_pin' => $pin] : [];

    if ($existingAccount) {
        // Reconnecting a previously disconnected number brings it back into the
        // "connected" count — gate it the same as adding a brand new number.
        // An already-connected account refreshing its token isn't a new usage.
        if ($existingAccount->status !== 'connected' && $fullyConnected && !$user->canUseFeature('whatsapp_numbers')) {
            return redirect()->route('whatsapp.accounts.index')
                ->with('error', 'WhatsApp number limit reached. Please upgrade your plan to reconnect this number.');
        }

        $existingAccount->update([
            'access_token' => $accessToken,
            'waba_id' => $wabaId,
            'phone_number_id' => $phoneNumberId,
            'status' => $connectionStatus,
            'quality_rating' => $qualityRating,
            'display_name' => $displayName,
            'phone_number' => $cleanPhone !== ('pending_' . $phoneNumberId) ? $cleanPhone : $existingAccount->phone_number,
            'connected_at' => $fullyConnected ? now() : $existingAccount->connected_at,
            'settings' => $registerResult['success'] ? array_merge($existingAccount->settings ?? [], $settings) : $existingAccount->settings,
        ]);

        \App\Jobs\SyncTemplates::dispatch($existingAccount)->onQueue('default');

        if (!$fullyConnected) {
            \Log::warning('WABA reconnected but not fully functional', ['waba_id' => $wabaId, 'register' => $registerResult, 'subscribe' => $subscribeResult]);

            return redirect()->route('whatsapp.accounts.show', $existingAccount)
                ->with('warning', 'Account reconnected, but Meta has not yet confirmed ' . $this->describeMissingSteps($registerResult, $subscribeResult) . '. Use "Retry Webhook Subscription" on this page in a minute — this is usually a brief delay in Meta granting permission after Embedded Signup.');
        }

        return redirect()->route('whatsapp.accounts.show', $existingAccount)
            ->with('success', 'WhatsApp account reconnected successfully!');
    }

    // Create new
    if (!$user->canUseFeature('whatsapp_numbers')) {
        return redirect()->route('whatsapp.accounts.index')
            ->with('error', 'WhatsApp number limit reached. Please upgrade your plan.');
    }

    $business = $user->business;
    if (!$business) {
        return redirect()->route('whatsapp.accounts.index')
            ->with('error', 'Please create a business profile first.');
    }

    $account = WhatsappAccount::create([
        'user_id' => $user->id,
        'business_id' => $business->id,
        'phone_number' => $cleanPhone,
        'phone_number_id' => $phoneNumberId,
        'waba_id' => $wabaId,
        'access_token' => $accessToken,
        'display_name' => $displayName,
        'quality_rating' => $qualityRating,
        'status' => $connectionStatus,
        'webhook_secret' => \Illuminate\Support\Str::random(32),
        'settings' => $settings,
        'connected_at' => $fullyConnected ? now() : null,
    ]);

    // Sync templates
    \App\Jobs\SyncTemplates::dispatch($account)->onQueue('default');

    \App\Services\ActivityLogger::log('whatsapp_account_connected_embedded', 'WhatsappAccount', $account->id);

    if (!$fullyConnected) {
        \Log::warning('WABA created but not fully functional', ['waba_id' => $wabaId, 'register' => $registerResult, 'subscribe' => $subscribeResult]);

        return redirect()->route('whatsapp.accounts.show', $account)
            ->with('warning', "WhatsApp number +{$cleanPhone} was added, but Meta has not yet confirmed " . $this->describeMissingSteps($registerResult, $subscribeResult) . ' (this account will not work fully until it does). Use "Retry Webhook Subscription" on this page in a minute.');
    }

    return redirect()->route('whatsapp.accounts.show', $account)
        ->with('success', "WhatsApp number +{$cleanPhone} connected successfully! Templates are being synced.");
}

private function describeMissingSteps(array $registerResult, array $subscribeResult): string
{
    $missing = [];
    if (!$registerResult['success']) $missing[] = 'phone number registration (needed to send messages)';
    if (!$subscribeResult['success']) $missing[] = 'the webhook subscription (needed to receive messages)';

    return implode(' or ', $missing);
}

/**
 * Subscribe the app to a WABA's webhooks, retrying with a short backoff.
 * Meta's on-behalf-of permission grant from Embedded Signup can lag a few
 * seconds behind the callback firing, so a single unchecked attempt (the old
 * behavior) can fail silently and leave the number stuck without webhooks.
 */
private function subscribeWabaToApp(string $accessToken, string $wabaId, string $version, int $maxAttempts = 3): array
{
    $lastBody = null;

    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
        $response = Http::withToken($accessToken)
            ->post("https://graph.facebook.com/{$version}/{$wabaId}/subscribed_apps");

        $lastBody = $response->json();

        \Log::info('WABA subscribe attempt', [
            'waba_id' => $wabaId,
            'attempt' => $attempt,
            'status' => $response->status(),
            'body' => $lastBody,
        ]);

        if ($response->successful() && ($lastBody['success'] ?? false)) {
            return ['success' => true, 'data' => $lastBody];
        }

        if ($attempt < $maxAttempts) {
            sleep(2);
        }
    }

    return ['success' => false, 'data' => $lastBody];
}

/**
 * Register a phone number for Cloud API sending. This is a distinct step from
 * webhook subscription — Embedded Signup's OTP verification does NOT do this,
 * so a number can look "connected" and still fail every send with error 133010
 * ("Account not registered") until this endpoint has been called successfully.
 */
private function registerPhoneNumber(string $accessToken, string $phoneNumberId, string $version, string $pin): array
{
    $response = Http::withToken($accessToken)
        ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/register", [
            'messaging_product' => 'whatsapp',
            'pin' => $pin,
        ]);

    $body = $response->json();

    \Log::info('Phone number register attempt', [
        'phone_number_id' => $phoneNumberId,
        'status' => $response->status(),
        'body' => $body,
    ]);

    return ['success' => $response->successful() && ($body['success'] ?? false), 'data' => $body];
}
}