<?php

namespace App\Services;

use App\Models\IdentityProvider;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

/**
 * Resolves an external platform identity (Shopify shop, future WordPress
 * site, etc.) to a single Whatify User, creating the account on first
 * contact. Every identity provider funnels through here so the rest of the
 * app (dashboard, subscription, permissions) never needs to know how the
 * user authenticated. See shopify_app.md for the source architecture.
 */
class IdentityResolver
{
    public function __construct(
        protected WalletService $walletService,
        protected SubscriptionService $subscriptionService,
    ) {}

    /**
     * @param array{name?: string, email?: string, metadata?: array} $attributes
     */
    public function resolve(string $provider, string $providerDomain, array $attributes = []): User
    {
        $identity = IdentityProvider::where('provider', $provider)
            ->where('provider_domain', $providerDomain)
            ->first();

        if ($identity) {
            $identity->update([
                'access_token' => $attributes['access_token'] ?? $identity->access_token,
                'refresh_token' => $attributes['refresh_token'] ?? $identity->refresh_token,
                'metadata' => $attributes['metadata'] ?? $identity->metadata,
            ]);

            return $identity->user;
        }

        return DB::transaction(function () use ($provider, $providerDomain, $attributes) {
            // An existing Whatify account (e.g. direct signup) with a matching
            // email links the new identity instead of colliding on email uniqueness.
            $user = null;
            if (!empty($attributes['email'])) {
                $user = User::where('email', $attributes['email'])->first();
            }

            $isNewUser = !$user;

            if (!$user) {
                $user = User::create([
                    'name' => $attributes['name'] ?? $providerDomain,
                    'email' => $attributes['email'] ?? $this->placeholderEmail($provider, $providerDomain),
                    'password' => null,
                    'role' => 'business_owner',
                    'status' => 'active',
                    'login_type' => $provider,
                ]);
            }

            IdentityProvider::create([
                'user_id' => $user->id,
                'provider' => $provider,
                'provider_user_id' => $attributes['provider_user_id'] ?? $providerDomain,
                'provider_domain' => $providerDomain,
                'access_token' => $attributes['access_token'] ?? null,
                'refresh_token' => $attributes['refresh_token'] ?? null,
                'metadata' => $attributes['metadata'] ?? null,
            ]);

            if ($isNewUser) {
                $this->walletService->createWallet($user);

                $signupBonus = (float) config('whatify.wallet.signup_bonus', 0);
                if ($signupBonus > 0) {
                    $this->walletService->credit($user, $signupBonus, 'Signup bonus', 'bonus');
                }

                $this->subscriptionService->assignFreePlan($user);
            }

            return $user;
        });
    }

    protected function placeholderEmail(string $provider, string $providerDomain): string
    {
        return Str::slug($providerDomain) . '+' . $provider . '@identity.whatify.in';
    }
}
