<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\AiWalletService;
use App\Services\RazorpayService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(
        protected RazorpayService $razorpayService,
        protected WalletService $walletService,
        protected AiWalletService $aiWalletService,
        protected \App\Services\AddonService $addonService
    ) {}

    /** Where an active add-on opens from the billing page (null = no dedicated page yet). */
    protected function addonLaunchUrl(string $key): ?string
    {
        $routes = [
            'whatsapp_ads' => 'whatsapp-ads.index',
            'whatsapp_flows' => 'whatsapp-flows.index',
            'ai_chat' => 'chat.index',
            'ai_qualification' => 'ai-qualification.index',
            'call_intelligence' => 'calls.index',
            'speed_to_lead' => 'speed-to-lead.index',
        ];
        $route = $routes[$key] ?? null;

        return $route && \Illuminate\Support\Facades\Route::has($route) ? route($route) : null;
    }

    /**
     * Billing & Plans page
     */
    public function index(): View
    {
        $org = $this->organization();

        $plans = SubscriptionPlan::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $currentSubscription = Subscription::where('organization_id', $org->id)
            ->where('status', 'active')
            ->with('plan')
            ->latest()
            ->first();

        $payments = Payment::where('organization_id', $org->id)
            ->with('subscription.plan')
            ->latest()
            ->take(10)
            ->get();

        $invoices = Invoice::where('organization_id', $org->id)
            ->latest('issued_at')
            ->take(10)
            ->get();

        $addonLaunchUrls = [];
        foreach (array_keys(\App\Support\AddonCatalog::all()) as $key) {
            $addonLaunchUrls[$key] = $this->addonLaunchUrl($key);
        }

        return view('billing.index', compact(
            'org', 'plans', 'currentSubscription', 'payments', 'invoices', 'addonLaunchUrls'
        ));
    }

    /**
     * Show checkout page for a plan
     */
    public function checkout(Request $request, string $slug): View
    {
        $plan = SubscriptionPlan::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $cycle = $request->get('cycle', 'monthly');
        $org = $this->organization();

        $price = $cycle === 'annual' ? $plan->annual_price : $plan->monthly_price;
        $amountInPaise = (int) ($price * 100);

        // Always use an order-based payment: the plan is activated for its
        // duration once the order's payment is captured.
        $order = null;
        $razorpayPlanId = null;

        try {
            if ($amountInPaise > 0) {
                $order = $this->razorpayService
                    ->createPlanOrder($org, auth()->user(), $plan, $cycle, (float) $price)['order'];
            }
        } catch (\Exception $e) {
            Log::error('Razorpay order creation failed', ['error' => $e->getMessage()]);
        }

        return view('billing.checkout', compact(
            'plan', 'cycle', 'price', 'order', 'razorpayPlanId', 'org'
        ));
    }

    /**
     * Handle payment verification after checkout
     */
    public function verifyPayment(Request $request): RedirectResponse
    {
        $request->validate([
            'razorpay_payment_id' => 'required|string',
            'razorpay_order_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $org = $this->organization();

        $payment = Payment::where('razorpay_order_id', $request->razorpay_order_id)
            ->where('organization_id', $org->id)
            ->where('type', 'subscription')
            ->first();

        if (!$payment) {
            return redirect()->route('billing.index')
                ->withErrors(['error' => 'Payment record not found. If money was deducted, your plan will activate automatically shortly.']);
        }

        try {
            $payment = $this->razorpayService->confirmPlanPayment(
                $payment,
                $request->razorpay_payment_id,
                $request->razorpay_signature
            );

            $planName = $payment->subscription?->plan?->name ?? 'new';

            return redirect()->route('billing.index')
                ->with('success', ' Payment successful! You are now on the ' . $planName . ' plan.');
        } catch (\Exception $e) {
            Log::error('Payment verification failed', ['error' => $e->getMessage(), 'org_id' => $org->id]);

            return redirect()->route('billing.index')
                ->withErrors(['error' => 'We could not confirm your payment yet: ' . $e->getMessage() . ' If money was deducted, your plan will activate automatically.']);
        }
    }

    /**
     * Handle Razorpay Subscription activation (webhook alternative)
     */
    public function verifySubscription(Request $request): RedirectResponse
    {
        $request->validate([
            'razorpay_payment_id' => 'required|string',
            'razorpay_subscription_id' => 'required|string',
            'razorpay_signature' => 'required|string',
            'plan_slug' => 'required|string',
            'billing_cycle' => 'required|in:monthly,annual',
        ]);

        $isValid = $this->razorpayService->verifySubscriptionSignature(
            $request->razorpay_subscription_id,
            $request->razorpay_payment_id,
            $request->razorpay_signature
        );

        if (!$isValid) {
            return redirect()->route('billing.index')
                ->withErrors(['error' => 'Subscription verification failed.']);
        }

        $org = $this->organization();
        $plan = SubscriptionPlan::where('slug', $request->plan_slug)->firstOrFail();
        $cycle = $request->billing_cycle;
        $duration = $cycle === 'annual' ? 365 : 30;

        try {
            // Get subscription details from Razorpay
            $rzpSub = $this->razorpayService->getSubscription($request->razorpay_subscription_id);

            // Deactivate existing
            Subscription::where('organization_id', $org->id)
                ->where('status', 'active')
                ->update(['status' => 'cancelled', 'cancelled_at' => now()]);

            // Create subscription
            $subscription = Subscription::create([
                'organization_id' => $org->id,
                'user_id' => auth()->id(),
                'subscription_plan_id' => $plan->id,
                'razorpay_subscription_id' => $request->razorpay_subscription_id,
                'billing_cycle' => $cycle,
                'status' => 'active',
                'current_period_start' => now(),
                'current_period_end' => now()->addDays($duration),
                'razorpay_data' => $rzpSub,
            ]);

            // Process payment
            $rzpPayment = $this->razorpayService->fetchPayment($request->razorpay_payment_id);
            $this->razorpayService->processSuccessfulPayment($org, $subscription, $rzpPayment);

            return redirect()->route('billing.index')
                ->with('success', ' Subscription activated! Welcome to ' . $plan->name . '!');
        } catch (\Exception $e) {
            Log::error('Subscription verification failed', ['error' => $e->getMessage()]);
            return redirect()->route('billing.index')
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Cancel subscription
     */
    public function cancelSubscription(Request $request): RedirectResponse
    {
        $org = $this->organization();

        $subscription = Subscription::where('organization_id', $org->id)
            ->where('status', 'active')
            ->latest()
            ->first();

        if (!$subscription) {
            return back()->withErrors(['error' => 'No active subscription found.']);
        }

        $cancelAtEnd = $request->boolean('cancel_at_end', true);

        try {
            if ($subscription->razorpay_subscription_id) {
                $this->razorpayService->cancelSubscription(
                    $subscription->razorpay_subscription_id,
                    $cancelAtEnd
                );
            }

            $subscription->update([
                'status' => $cancelAtEnd ? 'active' : 'cancelled',
                'cancelled_at' => now(),
                'ends_at' => $cancelAtEnd ? $subscription->current_period_end : now(),
            ]);

            if (!$cancelAtEnd) {
                $org->update([
                    'plan' => 'free',
                    'plan_expires_at' => null,
                ]);
            }

            $message = $cancelAtEnd
                ? 'Subscription cancelled. You can continue using the plan until ' . $subscription->current_period_end?->format('d M Y') . '.'
                : 'Subscription cancelled immediately. You have been downgraded to the Free plan.';

            return back()->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Subscription cancellation failed', ['error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Cancellation failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Download Invoice as PDF
     */
    public function downloadInvoice(Invoice $invoice)
    {
        if ($invoice->organization_id !== $this->organizationId()) {
            abort(403);
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('billing.invoice-pdf', compact('invoice'));

        return $pdf->download('Invoice-' . $invoice->invoice_number . '.pdf');
    }

    /**
     * Show invoice online
     */
    public function showInvoice(Invoice $invoice): View
    {
        if ($invoice->organization_id !== $this->organizationId()) {
            abort(403);
        }

        $invoice->load(['organization', 'payment']);

        return view('billing.invoice', compact('invoice'));
    }

    /**
     * Razorpay Webhook Handler
     */
    public function webhook(Request $request): JsonResponse
    {
        $signature = $request->header('X-Razorpay-Signature', '');
        $body = $request->getContent();

        if (!$this->razorpayService->verifyWebhookSignature($body, $signature)) {
            Log::warning('Invalid Razorpay webhook signature');
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $event = $request->input('event');
        $payload = $request->input('payload', []);

        Log::info('Razorpay webhook', ['event' => $event]);

        match ($event) {
            'subscription.activated' => $this->handleSubscriptionActivated($payload),
            'subscription.charged' => $this->handleSubscriptionCharged($payload),
            'subscription.completed' => $this->handleSubscriptionCompleted($payload),
            'subscription.cancelled' => $this->handleSubscriptionCancelled($payload),
            'payment.captured', 'order.paid' => $this->handlePaymentCaptured($payload),
            'payment.failed' => $this->handlePaymentFailed($payload),
            'payment_link.paid', 'payment_link.failed', 'payment_link.cancelled', 'payment_link.expired'
                => app(\App\Services\BookingService::class)->handlePaymentWebhook($event, $payload),
            default => Log::info("Unhandled Razorpay event: {$event}"),
        };

        return response()->json(['status' => 'ok']);
    }

    protected function handleSubscriptionActivated(array $payload): void
    {
        $rzpSubId = $payload['subscription']['entity']['id'] ?? null;
        if (!$rzpSubId) return;

        $subscription = Subscription::where('razorpay_subscription_id', $rzpSubId)->first();
        if ($subscription) {
            $subscription->update([
                'status' => 'active',
                'razorpay_data' => $payload['subscription']['entity'],
            ]);

            $subscription->organization->update([
                'plan' => $subscription->plan->plan_key,
                'plan_expires_at' => $subscription->current_period_end,
            ]);
        }
    }

    protected function handleSubscriptionCharged(array $payload): void
    {
        $rzpSubId = $payload['subscription']['entity']['id'] ?? null;
        $rzpPaymentId = $payload['payment']['entity']['id'] ?? null;

        if (!$rzpSubId || !$rzpPaymentId) return;

        $subscription = Subscription::where('razorpay_subscription_id', $rzpSubId)
            ->with('plan', 'organization')
            ->first();

        if (!$subscription) return;

        // Check payment not already recorded
        if (Payment::where('razorpay_payment_id', $rzpPaymentId)->exists()) return;

        $rzpPayment = $payload['payment']['entity'];
        $cycle = $subscription->billing_cycle;
        $duration = $cycle === 'annual' ? 365 : 30;

        // Extend subscription
        $subscription->update([
            'current_period_start' => now(),
            'current_period_end' => now()->addDays($duration),
            'status' => 'active',
        ]);

        $this->razorpayService->processSuccessfulPayment(
            $subscription->organization,
            $subscription,
            $rzpPayment
        );
    }

    protected function handleSubscriptionCompleted(array $payload): void
    {
        $rzpSubId = $payload['subscription']['entity']['id'] ?? null;
        if (!$rzpSubId) return;

        Subscription::where('razorpay_subscription_id', $rzpSubId)
            ->update(['status' => 'completed']);
    }

    protected function handleSubscriptionCancelled(array $payload): void
    {
        $rzpSubId = $payload['subscription']['entity']['id'] ?? null;
        if (!$rzpSubId) return;

        $subscription = Subscription::where('razorpay_subscription_id', $rzpSubId)->first();
        if ($subscription) {
            $subscription->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            $subscription->organization->update(['plan' => 'free', 'plan_expires_at' => null]);
        }
    }

    protected function handlePaymentCaptured(array $payload): void
    {
        $entity = $payload['payment']['entity'] ?? [];
        Log::info('Payment captured webhook', ['payment_id' => $entity['id'] ?? null]);

        // Wallet recharges are matched by order_id, not by a subscription —
        // this is the authoritative settlement path if the browser never
        // makes it back to rechargeVerify() after paying.
        if (!empty($entity)) {
            $this->walletService->captureRechargeFromWebhook($entity);
            // AI credit top-ups use Payment type "ai_wallet_recharge"; a no-op for other payments.
            $this->aiWalletService->captureRechargeFromWebhook($entity);
            // Marketplace add-on purchases use Payment type "addon_purchase"; a no-op for other payments.
            $this->addonService->captureFromWebhook($entity);

            try {
                $this->razorpayService->settlePlanPaymentFromWebhook($entity);
            } catch (\Throwable $e) {
                Log::error('Plan activation from webhook failed', ['error' => $e->getMessage(), 'payment_id' => $entity['id'] ?? null]);
                throw $e; // non-2xx makes Razorpay retry
            }
        }
    }

    protected function handlePaymentFailed(array $payload): void
    {
        $entity = $payload['payment']['entity'] ?? [];
        Log::warning('Payment failed webhook', ['payment_id' => $entity['id'] ?? null]);

        if (!empty($entity)) {
            $this->walletService->failRechargeFromWebhook($entity);
            $this->aiWalletService->failRechargeFromWebhook($entity);
            $this->razorpayService->failPlanPaymentFromWebhook($entity);
        }
    }
}