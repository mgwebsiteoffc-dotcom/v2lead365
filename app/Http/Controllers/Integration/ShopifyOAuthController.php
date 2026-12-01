<?php

namespace App\Http\Controllers\Integration;

use App\Http\Controllers\Controller;
use App\Services\Integrations\ShopifyOAuthClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ShopifyOAuthController extends Controller
{
    protected array $scopes = [
        'read_orders',
        'read_customers',
        'read_checkouts',
        'read_products',
    ];

    public function __construct(protected ShopifyOAuthClient $shopifyOAuth)
    {
    }

    public function redirect(Request $request)
    {
        $validated = $request->validate([
            'shop_domain' => 'required|string|max:255',
        ]);

        $shop = $this->shopifyOAuth->cleanShopDomain($validated['shop_domain']);

        if (!$shop) {
            return back()->with('error', 'Invalid Shopify store URL. Use format: your-store.myshopify.com');
        }

        if (!config('services.shopify.client_id')) {
            return back()->with('error', 'Shopify App is not configured. Please contact admin.');
        }

        // Generate state for CSRF protection
        $state = Str::random(40);
        session([
            'shopify_state' => $state,
            'shopify_shop' => $shop,
        ]);

        $authUrl = $this->shopifyOAuth->buildAuthorizeUrl(
            $shop,
            route('integrations.shopify.callback'),
            $this->scopes,
            $state
        );

        return redirect($authUrl);
    }

    public function callback(Request $request)
    {
        $shop = session('shopify_shop');
        $state = session('shopify_state');

        // Verify state
        if (!$state || $request->input('state') !== $state) {
            return redirect()->route('integrations.index')
                ->with('error', 'Invalid OAuth state. Please try again.');
        }

        $code = $request->input('code');

        if (!$code) {
            return redirect()->route('integrations.index')
                ->with('error', 'Shopify authorization was cancelled.');
        }

        // Verify HMAC
        if (!$this->shopifyOAuth->verifyHmac($request->all())) {
            Log::warning('Shopify HMAC verification failed');
        }

        try {
            // Exchange code for access token
            $token = $this->shopifyOAuth->exchangeCodeForToken($shop, $code);

            if (!$token) {
                Log::error('Shopify token exchange failed');
                return redirect()->route('integrations.index')
                    ->with('error', 'Failed to connect Shopify. Please try again.');
            }

            $accessToken = $token['access_token'];
            $grantedScopes = $token['scope'];

            // Get shop info
            $shopData = $this->shopifyOAuth->fetchShopInfo($shop, $accessToken);

            $user = auth()->user();
            $owner = $user->getBusinessOwner() ?? $user;

            $integration = $this->shopifyOAuth->provisionIntegration($owner, $shop, $accessToken, $grantedScopes, $shopData);

            // Clear session
            session()->forget(['shopify_state', 'shopify_shop']);

            \App\Services\ActivityLogger::log('shopify_connected', 'Integration', $integration->id);

            return redirect()->route('integrations.show', $integration)
                ->with('success', 'Shopify store "' . ($shopData['name'] ?? $shop) . '" connected successfully!');

        } catch (\Exception $e) {
            Log::error('Shopify OAuth callback failed', ['error' => $e->getMessage()]);

            return redirect()->route('integrations.index')
                ->with('error', 'Failed to connect Shopify: ' . $e->getMessage());
        }
    }
}