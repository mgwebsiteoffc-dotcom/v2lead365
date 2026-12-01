<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\OtpService;
use App\Services\OrganizationSetupService;
use App\Services\RazorpayService;
use App\Services\SignupJourneyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class TrialController extends Controller
{
    public function __construct(
        protected RazorpayService $razorpayService,
        protected OrganizationSetupService $setupService,
        protected OtpService $otpService,
        protected SignupJourneyService $journeyService
    ) {}

    /**
     * Step 1: Show trial signup form
     */
    public function showForm(): View|RedirectResponse
    {
        $trialPlan = SubscriptionPlan::trialPlan();

        if (!$trialPlan) {
            return $this->trialUnavailable();
        }

        $industries = config('leadflow.industries');

        $fmt = fn (int $n, string $unit) => $n === -1 ? "Unlimited {$unit}" : number_format($n) . " {$unit}";

        $features = [
            $fmt($trialPlan->leads_limit, 'leads'),
            $fmt($trialPlan->users_limit, 'team members'),
            'Unlimited forms & popups',
            'Meta Lead Ads sync',
            'WhatsApp auto-reply',
            'Conversions API',
            'Pipeline view',
            'Reports & analytics',
            'Call tracking',
            'Automation workflows',
            'API & Zapier access',
        ];

        return view('website.trial.step1', compact('industries', 'trialPlan', 'features'));
    }

    /**
     * Process Step 1 — create user + redirect to payment
     */
    public function processStep1(Request $request): RedirectResponse
    {
        if (!SubscriptionPlan::trialPlan()) {
            return $this->trialUnavailable();
        }

        $request->merge([
            'phone' => preg_replace('/\D+/', '', (string) $request->phone),
        ]);

        $request->validate([
            'name' => 'required|string|max:255|min:2',
            'phone' => 'required|string|regex:/^[6-9]\d{9}$/',
            'email' => 'nullable|email|max:255',
            'business_name' => 'required|string|max:255|min:2',
            'industry' => 'required|string|in:' . implode(',', array_keys(config('leadflow.industries'))),
            'other_industry' => 'nullable|required_if:industry,other|string|max:80',
        ]);

        // Check existing user
        $phone = $this->otpService->formatPhone($request->phone);
        $existingUser = User::where('phone', $phone)->first();

        if ($existingUser && $existingUser->organization_id) {
            return back()
                ->withErrors(['phone' => 'Account exists with this number.'])
                ->withInput()
                ->with('existing_account_phone', $phone);
        }

        // Store in session for payment step
        session([
            'trial_data' => [
                'name' => $request->name,
                'phone' => $phone,
                'email' => $request->email,
                'business_name' => $request->business_name,
                'industry' => $request->industry,
            ],
        ]);

        // Persist the prospect so abandonment / welcome automations can run
        $this->journeyService->start(session('trial_data'));

        return redirect()->route('website.trial.payment');
    }

    /**
     * Step 2: Show payment page (₹99)
     */
    public function showPayment(): View|RedirectResponse
    {
        $trialData = session('trial_data');

        if (!$trialData) {
            return redirect()->route('website.trial');
        }

        $trialPlan = SubscriptionPlan::trialPlan();

        if (!$trialPlan) {
            return $this->trialUnavailable();
        }

        $this->journeyService->markPaymentPending($trialData['phone']);

        // Create Razorpay order
        $order = null;
        try {
            $order = $this->razorpayService->createOrder(
                (int) round($trialPlan->trial_price * 100),
                'INR',
                [
                    'type' => 'trial',
                    'name' => $trialData['name'],
                    'phone' => $trialData['phone'],
                    'business' => $trialData['business_name'],
                ]
            );
        } catch (\Exception $e) {
            Log::error('Trial order creation failed', ['error' => $e->getMessage()]);
        }

        return view('website.trial.payment', compact('trialData', 'order', 'trialPlan'));
    }

    /**
     * Step 3: Verify payment and create account
     */
    public function verifyPayment(Request $request): RedirectResponse
    {
        $request->validate([
            'razorpay_payment_id' => 'required|string',
            'razorpay_order_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $trialData = session('trial_data');

        if (!$trialData) {
            return redirect()->route('website.trial')
                ->withErrors(['error' => 'Session expired. Please try again.']);
        }

        // The payment was taken for the plan on offer; if the offer was switched off meanwhile,
        // the paid order still has to be honoured.
        $trialPlan = SubscriptionPlan::trialPlan();

        if (!$trialPlan) {
            Log::error('Trial payment received but no trial plan is enabled', ['phone' => $trialData['phone']]);

            return redirect()->route('website.pricing')
                ->withErrors(['error' => 'The trial offer just ended. If money was deducted, please contact support.']);
        }

        $trialPrice = (float) $trialPlan->trial_price;
        $trialDays = (int) $trialPlan->trial_days;

        // Verify signature
        $isValid = $this->razorpayService->verifyPaymentSignature(
            $request->razorpay_order_id,
            $request->razorpay_payment_id,
            $request->razorpay_signature
        );

        if (!$isValid) {
            return redirect()->route('website.trial')
                ->withErrors(['error' => 'Payment verification failed. If money was deducted, please contact support.']);
        }

        try {
            return DB::transaction(function () use ($trialData, $request, $trialPlan, $trialPrice, $trialDays) {
                // 1. Create user
                $user = User::firstOrCreate(
                    ['phone' => $trialData['phone']],
                    [
                        'name' => $trialData['name'],
                        'email' => $trialData['email'],
                        'phone_verified_at' => now(),
                        'role' => 'admin',
                    ]
                );

                if ($user->wasRecentlyCreated === false) {
                    $user->update([
                        'name' => $trialData['name'],
                        'email' => $trialData['email'] ?? $user->email,
                    ]);
                }

                // 2. Create organization
                $organization = $this->setupService->create([
                    'business_name' => $trialData['business_name'],
                    'industry' => $trialData['industry'],
                    'phone' => $trialData['phone'],
                    'email' => $trialData['email'],
                    'team_size' => 'solo',
                ], $user);

                // 3. Set trial plan
                $organization->update([
                    'plan' => $trialPlan->plan_key,
                    'plan_expires_at' => now()->addDays($trialDays),
                ]);

                // 4. Create subscription record
                $subscription = Subscription::create([
                    'organization_id' => $organization->id,
                    'user_id' => $user->id,
                    'subscription_plan_id' => $trialPlan->id,
                    'billing_cycle' => 'monthly',
                    'status' => 'active',
                    'current_period_start' => now(),
                    'current_period_end' => now()->addDays($trialDays),
                    'trial_ends_at' => now()->addDays($trialDays),
                    'razorpay_data' => ['trial' => true, 'trial_price' => $trialPrice],
                ]);

                // 5. Record payment
                $rzpPayment = $this->razorpayService->fetchPayment($request->razorpay_payment_id);

                Payment::create([
                    'organization_id' => $organization->id,
                    'user_id' => $user->id,
                    'subscription_id' => $subscription->id,
                    'razorpay_payment_id' => $request->razorpay_payment_id,
                    'razorpay_order_id' => $request->razorpay_order_id,
                    'razorpay_signature' => $request->razorpay_signature,
                    'amount' => $trialPrice,
                    'currency' => 'INR',
                    'status' => 'captured',
                    'type' => 'one_time',
                    'description' => "Trial: {$trialPlan->name} Plan (₹{$trialPrice} for {$trialDays} days)",
                    'razorpay_data' => $rzpPayment,
                    'paid_at' => now(),
                ]);

                // 6. Generate invoice
                $this->razorpayService->generateInvoice(
                    Payment::where('razorpay_payment_id', $request->razorpay_payment_id)->first(),
                    $subscription
                );

                // 6b. Mark the signup journey complete — fires welcome automations
                $this->journeyService->markCompleted(
                    $trialData['phone'],
                    $organization,
                    $subscription->trial_ends_at
                );

                // 7. Login user
                Auth::login($user, true);

                // 8. Clear session
                session()->forget('trial_data');

                // 9. Store success data for success page
                session(['trial_success' => [
                    'name' => $trialData['name'],
                    'business' => $trialData['business_name'],
                    'plan' => $trialPlan->name,
                    'days' => $trialDays,
                    'amount' => $trialPrice,
                ]]);

                return redirect()->route('website.trial.success');
            });
        } catch (\Exception $e) {
            Log::error('Trial account creation failed', [
                'error' => $e->getMessage(),
                'trial_data' => $trialData,
            ]);

            return redirect()->route('website.trial')
                ->withErrors(['error' => 'Account creation failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Success page
     */
    public function success(): View
    {
        $trialSuccess = session('trial_success');

        if (!$trialSuccess && auth()->check()) {
            $org = auth()->user()->organization;
            $plan = $org ? $org->planModel() : null;

            $trialSuccess = [
                'name' => auth()->user()->name,
                'business' => $org?->name,
                'plan' => $plan?->name ?? ucfirst((string) $org?->plan),
                'days' => $org?->plan_expires_at ? max(0, (int) ceil(now()->diffInDays($org->plan_expires_at, false))) : ($plan?->trial_days ?? 0),
                'amount' => $plan?->trial_price ?? 0,
            ];
        }

        return view('website.trial.success', compact('trialSuccess'));
    }

    protected function trialUnavailable(): RedirectResponse
    {
        return redirect()->route('website.pricing')
            ->with('error', 'The trial offer is not available right now. Please pick a plan below.');
    }
}
