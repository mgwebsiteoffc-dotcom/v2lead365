<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthApiController extends Controller
{
    public function __construct(
        protected WalletService $walletService,
        protected SubscriptionService $subscriptionService,
    ) {}

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'required|string|max:255',
            'device_token' => 'nullable|string',
            'platform' => 'nullable|in:ios,android,web',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        if ($user->status === 'suspended') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is suspended.',
            ], 403);
        }

        $token = $user->createToken($validated['device_name'])->plainTextToken;

        if (!empty($validated['device_token'])) {
            $user->deviceTokens()->updateOrCreate(
                ['token' => $validated['device_token']],
                [
                    'platform' => $validated['platform'] ?? 'android',
                    'is_active' => true,
                ]
            );
        }

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:15',
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'device_name' => 'required|string|max:255',
            'device_token' => 'nullable|string',
            'platform' => 'nullable|in:ios,android,web',
            'referral_code' => 'nullable|string|max:32',
        ]);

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
            'role' => 'business_owner',
            'status' => 'active',
            'partner_id' => $partnerId,
            'is_onboarded' => false,
            'onboarding_step' => 0,
        ]);

        $this->walletService->createWallet($user);

        $starterPlan = SubscriptionPlan::where('slug', 'starter')->where('is_active', true)->first();
        if ($starterPlan) {
            $this->subscriptionService->createTrial($user, $starterPlan);
        }

        if ($partnerId && isset($partner)) {
            $partner->increment('total_referrals');
        }

        $token = $user->createToken($validated['device_name'])->plainTextToken;

        if (!empty($validated['device_token'])) {
            $user->deviceTokens()->updateOrCreate(
                ['token' => $validated['device_token']],
                [
                    'platform' => $validated['platform'] ?? 'android',
                    'is_active' => true,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Registration successful',
            'token' => $token,
            'user' => $this->formatUser($user),
        ], 201);
    }

    public function logout(Request $request)
    {
        if ($request->filled('device_token')) {
            $request->user()->deviceTokens()
                ->where('token', $request->device_token)
                ->update(['is_active' => false]);
        }

        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);
    }

    public function profile(Request $request)
    {
        return response()->json([
            'success' => true,
            'user' => $this->formatUser($request->user()),
        ]);
    }

    protected function formatUser(User $user): array
    {
        $user->load(['business', 'wallet']);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'status' => $user->status,
            'avatar' => $user->avatar ? asset('storage/' . $user->avatar) : null,
            'business' => $user->business ? [
                'company_name' => $user->business->company_name,
                'industry' => $user->business->industry,
                'logo' => $user->business->logo ? asset('storage/' . $user->business->logo) : null,
            ] : null,
            'wallet_balance' => $user->wallet?->balance ?? 0,
            'is_onboarded' => $user->is_onboarded,
            'onboarding_step' => $user->onboarding_step,
            'unread_notifications' => $user->notifications()->whereNull('read_at')->count(),
        ];
    }
}