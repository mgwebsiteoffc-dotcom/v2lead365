<?php

namespace App\Http\Controllers\Shopify;

use App\Http\Controllers\Controller;
use App\Services\IdentityResolver;
use App\Services\Integrations\ShopifyOAuthClient;
use App\Services\Integrations\ShopifySessionTokenVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Embedded-app entry point. Implements the "Shopify Authentication" flow
 * from shopify_app.md: App Bridge initializes first, a session token proves
 * identity, and only then is a Whatify session created — the app must never
 * redirect to /login before that handshake (Shopify App Review requirement).
 */
class ShopifyEmbeddedController extends Controller
{
    public function __construct(
        protected ShopifyOAuthClient $shopifyOAuth,
        protected ShopifySessionTokenVerifier $tokenVerifier,
        protected IdentityResolver $identityResolver,
    ) {}

    /**
     * application_url target. Always renders the App Bridge bootstrap page —
     * never a redirect to /login — regardless of whether a Laravel session
     * already exists for this browser.
     */
    public function bootstrap(Request $request)
    {
        $shop = $this->shopifyOAuth->cleanShopDomain((string) $request->query('shop', ''));

        if (!$shop) {
            abort(400, 'Missing or invalid shop parameter.');
        }

        return response()
            ->view('shopify.app-bootstrap', [
                'apiKey' => config('services.shopify.client_id'),
                'shop' => $shop,
                'host' => (string) $request->query('host', ''),
            ])
            ->header('Content-Security-Policy', "frame-ancestors https://{$shop} https://admin.shopify.com;");
    }

    /**
     * Verifies the App Bridge session token, exchanges it for an access
     * token, resolves the Whatify identity, and establishes the normal
     * Laravel `web` session — the same session type Direct Login produces.
     */
    public function exchangeSession(Request $request)
    {
        $validated = $request->validate(['token' => 'required|string']);

        $payload = $this->tokenVerifier->verify($validated['token']);
        if (!$payload) {
            return response()->json(['message' => 'Invalid Shopify session token.'], 401);
        }

        $shop = $this->tokenVerifier->shopDomainFromPayload($payload);
        if (!$shop) {
            return response()->json(['message' => 'Unable to resolve shop domain.'], 422);
        }

        $tokenExchange = $this->shopifyOAuth->exchangeSessionTokenForAccessToken($shop, $validated['token']);
        if (!$tokenExchange) {
            Log::error('Shopify token exchange failed', ['shop' => $shop]);
            return response()->json(['message' => 'Failed to authorize with Shopify.'], 502);
        }

        $shopData = $this->shopifyOAuth->fetchShopInfo($shop, $tokenExchange['access_token']);

        $user = $this->identityResolver->resolve('shopify', $shop, [
            'name' => $shopData['shop_owner'] ?? $shopData['name'] ?? $shop,
            'email' => $shopData['email'] ?? null,
            'provider_user_id' => $shop,
            'access_token' => $tokenExchange['access_token'],
            'metadata' => [
                'shop_name' => $shopData['name'] ?? $shop,
                'plan_name' => $shopData['plan_name'] ?? null,
                'currency' => $shopData['currency'] ?? null,
            ],
        ]);

        if ($user->status === 'suspended') {
            return response()->json(['message' => 'This account has been suspended.'], 403);
        }

        $owner = $user->getBusinessOwner() ?? $user;
        $this->shopifyOAuth->provisionIntegration($owner, $shop, $tokenExchange['access_token'], $tokenExchange['scope'], $shopData);

        Auth::login($user);
        $request->session()->regenerate();

        \App\Services\ActivityLogger::log('shopify_embedded_login');

        return response()->json([
            'redirect' => $user->is_onboarded ? route('dashboard') : route('onboarding.index'),
        ]);
    }
}
