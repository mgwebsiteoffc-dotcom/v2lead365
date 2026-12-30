<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function __construct(
        protected WalletService $walletService,
        protected SubscriptionService $subscriptionService,
        protected \App\Services\OrganizationSetupService $setupService,
    ) {}

    public function showForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', 'string', 'max:15'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            // No "exists:partners" rule: the partners table is not part of this app's schema,
            // so an unknown code is simply ignored instead of crashing the signup.
            'referral_code' => ['nullable', 'string', 'max:32'],
        ]);

        // Find partner if referral code provided (only when the legacy partners table exists)
        $partnerId = null;
        if (!empty($validated['referral_code']) && \Illuminate\Support\Facades\Schema::hasTable('partners')) {
            $partner = \App\Models\Partner::where('referral_code', $validated['referral_code'])
                ->where('status', 'approved')
                ->first();
            $partnerId = $partner?->user_id;
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            // Every self-serve signup becomes the admin of its own workspace. The
            // users.role column has no "business_owner" value (see migration 000002).
            'role' => 'admin',
            'status' => 'active',
            'partner_id' => $partnerId,
        ]);

        // Provision the workspace straight away so organisation-scoped pages work
        // even if the owner never finishes onboarding. The business-profile step
        // renames it later.
        $this->setupService->create([
            'business_name' => trim($validated['name']) . "'s workspace",
            'industry' => 'other',
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ], $user);

        // Create wallet and credit the signup bonus (admin-configurable, 0 = disabled)
        $this->walletService->createWallet($user);

        $signupBonus = (float) config('whatify.wallet.signup_bonus', 0);
        if ($signupBonus > 0) {
            $this->walletService->credit($user, $signupBonus, 'Signup bonus', 'bonus');
        }

        // Every new workspace starts on the free plan; they can upgrade from onboarding/billing
        // or buy single add-ons from the marketplace.
        $this->subscriptionService->assignFreePlan($user);

        // Track partner referral
        if ($partnerId && isset($partner)) {
            $partner->increment('total_referrals');
        }

        Auth::login($user);

        \App\Services\ActivityLogger::log('user_registered');

        return redirect()->route('onboarding.index');
    }
}