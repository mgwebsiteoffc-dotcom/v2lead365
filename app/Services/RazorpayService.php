<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RazorpayService
{
    protected string $keyId;
    protected string $keySecret;
    protected string $baseUrl = 'https://api.razorpay.com/v1';

    public function __construct()
    {
        $this->keyId = config('leadflow.razorpay.key', '');
        $this->keySecret = config('leadflow.razorpay.secret', '');
    }

    /**
     * Make authenticated request to Razorpay
     */
    protected function request(string $method, string $endpoint, array $data = []): array
    {
        $response = Http::withBasicAuth($this->keyId, $this->keySecret)
            ->timeout(30)
            ->{strtolower($method)}($this->baseUrl . $endpoint, $data);

        if (!$response->successful()) {
            Log::error('Razorpay API error', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            $error = $response->json('error.description', 'Razorpay request failed');
            throw new \Exception($error);
        }

        return $response->json();
    }

    /**
     * Create a Razorpay Order (for one-time payments)
     */
    public function createOrder(int $amountInPaise, string $currency = 'INR', array $notes = []): array
    {
        return $this->request('POST', '/orders', [
            'amount' => $amountInPaise,
            'currency' => $currency,
            'notes' => $notes,
            'receipt' => 'rcpt_' . Str::random(10),
            // Auto-capture: without this, payments stay "authorized" and have
            // to be captured by hand in the Razorpay dashboard.
            'payment_capture' => 1,
        ]);
    }

    /**
     * Start a plan purchase — creates the Razorpay order and a 'created'
     * payment record. The plan is only activated once Razorpay confirms
     * the money arrived (checkout redirect or webhook, whichever is first).
     */
    public function createPlanOrder(Organization $org, User $user, SubscriptionPlan $plan, string $cycle, float $price): array
    {
        $order = $this->createOrder((int) round($price * 100), 'INR', [
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'type' => 'plan_purchase',
            'plan' => $plan->slug,
            'cycle' => $cycle,
        ]);

        $payment = Payment::create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'razorpay_order_id' => $order['id'],
            'amount' => $price,
            'currency' => 'INR',
            'status' => 'created',
            'type' => 'subscription',
            'description' => 'Subscription payment for ' . $plan->name . ' (' . $cycle . ')',
            'razorpay_data' => $order,
        ]);

        return ['order' => $order, 'payment' => $payment];
    }

    /**
     * Confirm a plan purchase from the checkout handler.
     */
    public function confirmPlanPayment(Payment $payment, string $paymentId, string $signature): Payment
    {
        if ($payment->status === 'captured') {
            return $payment;
        }

        if (!$this->verifyPaymentSignature($payment->razorpay_order_id, $paymentId, $signature)) {
            throw new \RuntimeException('Payment verification failed.');
        }

        return $this->settlePlanPayment($payment, $this->fetchPayment($paymentId), $signature);
    }

    /**
     * Settle a plan purchase from a webhook payment entity (idempotent).
     */
    public function settlePlanPaymentFromWebhook(array $rzpPayment): void
    {
        $orderId = $rzpPayment['order_id'] ?? null;
        if (!$orderId) {
            return;
        }

        $payment = Payment::where('razorpay_order_id', $orderId)->where('type', 'subscription')->first();
        if (!$payment || $payment->status === 'captured') {
            return;
        }

        $this->settlePlanPayment($payment, $rzpPayment, null);
    }

    /**
     * Mark a plan purchase failed from a webhook payment entity.
     */
    public function failPlanPaymentFromWebhook(array $rzpPayment): void
    {
        $payment = Payment::where('razorpay_order_id', $rzpPayment['order_id'] ?? null)
            ->where('type', 'subscription')->first();

        if ($payment && $payment->status === 'created') {
            $payment->update(['status' => 'failed', 'razorpay_data' => $rzpPayment]);
        }
    }

    /**
     * Capture (if still only authorized), then activate the purchased plan
     * for its billing duration. Safe to call from both the browser redirect
     * and the webhook — the second caller finds the payment already captured.
     */
    protected function settlePlanPayment(Payment $payment, array $rzpPayment, ?string $signature): Payment
    {
        if (($rzpPayment['status'] ?? null) === 'authorized') {
            $rzpPayment = $this->capturePayment($rzpPayment['id'], (int) $rzpPayment['amount']);
        }

        if (($rzpPayment['status'] ?? null) !== 'captured') {
            throw new \RuntimeException('Payment not captured yet (status: ' . ($rzpPayment['status'] ?? 'unknown') . ').');
        }

        return DB::transaction(function () use ($payment, $rzpPayment, $signature) {
            $payment = Payment::lockForUpdate()->find($payment->id);

            if ($payment->status === 'captured') {
                return $payment;
            }

            $notes = $payment->razorpay_data['notes'] ?? [];
            $plan = SubscriptionPlan::where('slug', $notes['plan'] ?? null)->firstOrFail();
            $cycle = ($notes['cycle'] ?? 'monthly') === 'annual' ? 'annual' : 'monthly';
            $org = $payment->organization;

            // Early renewal of the same plan stacks on top of the remaining
            // time instead of discarding it.
            $current = Subscription::where('organization_id', $org->id)
                ->where('status', 'active')
                ->latest()
                ->first();

            $periodStart = now();
            if ($current
                && $current->subscription_plan_id === $plan->id
                && $current->current_period_end?->isFuture()) {
                $periodStart = $current->current_period_end;
            }

            Subscription::where('organization_id', $org->id)
                ->where('status', 'active')
                ->update(['status' => 'cancelled', 'cancelled_at' => now()]);

            $subscription = Subscription::create([
                'organization_id' => $org->id,
                'user_id' => $payment->user_id,
                'subscription_plan_id' => $plan->id,
                'billing_cycle' => $cycle,
                'status' => 'active',
                'current_period_start' => now(),
                'current_period_end' => $periodStart->copy()->addDays($cycle === 'annual' ? 365 : 30),
                'razorpay_data' => $rzpPayment,
            ]);

            $payment->update([
                'subscription_id' => $subscription->id,
                'razorpay_payment_id' => $rzpPayment['id'],
                'razorpay_signature' => $signature,
                'status' => 'captured',
                'razorpay_data' => array_merge($rzpPayment, ['notes' => $notes]),
                'paid_at' => now(),
            ]);

            $this->generateInvoice($payment, $subscription);

            $org->update([
                'plan' => $plan->plan_key,
                'plan_expires_at' => $subscription->current_period_end,
            ]);

            Log::info('Plan activated from payment', ['payment_id' => $payment->id, 'org_id' => $org->id, 'plan' => $plan->slug]);

            return $payment;
        });
    }

    /**
     * Create a Razorpay Subscription
     */
    public function createSubscription(
        string $planId,
        int $totalCount = 12,
        array $notes = [],
        ?string $customerId = null
    ): array {
        $data = [
            'plan_id' => $planId,
            'total_count' => $totalCount,
            'quantity' => 1,
            'notes' => $notes,
        ];

        if ($customerId) {
            $data['customer_id'] = $customerId;
        }

        return $this->request('POST', '/subscriptions', $data);
    }

    /**
     * Cancel a Razorpay Subscription
     */
    public function cancelSubscription(string $subscriptionId, bool $cancelAtEnd = true): array
    {
        return $this->request('POST', "/subscriptions/{$subscriptionId}/cancel", [
            'cancel_at_cycle_end' => $cancelAtEnd ? 1 : 0,
        ]);
    }

    /**
     * Get subscription details
     */
    public function getSubscription(string $subscriptionId): array
    {
        return $this->request('GET', "/subscriptions/{$subscriptionId}");
    }

    /**
     * Create or get customer
     */
    /**
     * Customer-facing payment link (booking token / fee) — Razorpay Payment Links.
     * https://razorpay.com/docs/api/payment-links/
     */
    public function createPaymentLink(array $data): array
    {
        $amount = (int) ($data['amount'] ?? 0);
        $amount = $amount >= 100 ? $amount : $amount * 100; // accept rupees or paise

        $callbackUrl = $data['callback_url'] ?? route('bookings.payment-thanks');
        $appName = (string) config('app.name', 'Lead365');

        return $this->request('POST', '/payment_links', [
            'amount' => $amount,
            'currency' => $data['currency'] ?? 'INR',
            'accept_partial' => false,
            'reference_id' => Str::substr((string) ($data['reference_id'] ?? 'link_' . Str::random(8)), 0, 40),
            'description' => Str::limit((string) ($data['description'] ?? 'Payment'), 240, ''),
            'customer' => array_filter([
                'name' => $data['customer']['name'] ?? null,
                'contact' => $data['customer']['contact'] ?? null,
                'email' => $data['customer']['email'] ?? null,
            ]),
            'notify' => ['sms' => true, 'email' => ! empty($data['customer']['email'] ?? null), 'whatsapp' => true],
            'reminder_enabled' => true,
            'notes' => array_map('strval', array_slice($data['notes'] ?? [], 0, 15)),
            'callback_url' => $callbackUrl,
            'callback_method' => 'get',
            'options' => [
                'checkout' => [
                    'name' => $appName,
                    'options' => ['color' => '#059669'],
                ],
            ],
        ]);
    }

    public function createCustomer(Organization $org): array
    {
        return $this->request('POST', '/customers', [
            'name' => $org->name,
            'email' => $org->email ?? '',
            'contact' => $org->phone ?? '',
            'notes' => [
                'organization_id' => $org->id,
                'gstin' => $org->gstin ?? '',
            ],
        ]);
    }

    /**
     * Verify payment signature
     */
    public function verifyPaymentSignature(
        string $orderId,
        string $paymentId,
        string $signature
    ): bool {
        $expectedSignature = hash_hmac(
            'sha256',
            $orderId . '|' . $paymentId,
            $this->keySecret
        );

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Verify subscription payment signature
     */
    public function verifySubscriptionSignature(
        string $subscriptionId,
        string $paymentId,
        string $signature
    ): bool {
        $expectedSignature = hash_hmac(
            'sha256',
            $paymentId . '|' . $subscriptionId,
            $this->keySecret
        );

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Verify webhook signature
     */
    public function verifyWebhookSignature(string $body, string $signature): bool
    {
        $webhookSecret = config('services.razorpay.webhook_secret', '');
        $expectedSignature = hash_hmac('sha256', $body, $webhookSecret);
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Fetch payment details
     */
    public function fetchPayment(string $paymentId): array
    {
        return $this->request('GET', "/payments/{$paymentId}");
    }

    /**
     * Capture payment
     */
    public function capturePayment(string $paymentId, int $amountInPaise): array
    {
        return $this->request('POST', "/payments/{$paymentId}/capture", [
            'amount' => $amountInPaise,
            'currency' => 'INR',
        ]);
    }

    /**
     * Initiate refund
     */
    public function refundPayment(string $paymentId, ?int $amountInPaise = null): array
    {
        $data = [];
        if ($amountInPaise) {
            $data['amount'] = $amountInPaise;
        }

        return $this->request('POST', "/payments/{$paymentId}/refund", $data);
    }

    /**
     * Process successful payment and update models
     */
    public function processSuccessfulPayment(
        Organization $org,
        Subscription $subscription,
        array $rzpPaymentData
    ): Payment {
        $amount = ($rzpPaymentData['amount'] ?? 0) / 100;

        // Create payment record
        $payment = Payment::create([
            'organization_id' => $org->id,
            'user_id' => $subscription->user_id,
            'subscription_id' => $subscription->id,
            'razorpay_payment_id' => $rzpPaymentData['id'] ?? null,
            'razorpay_subscription_id' => $subscription->razorpay_subscription_id,
            'amount' => $amount,
            'currency' => 'INR',
            'status' => 'captured',
            'type' => 'subscription',
            'description' => 'Subscription payment for ' . $subscription->plan->name,
            'razorpay_data' => $rzpPaymentData,
            'paid_at' => now(),
        ]);

        // Generate invoice
        $this->generateInvoice($payment, $subscription);

        // Update org plan
        $org->update([
            'plan' => $subscription->plan->plan_key,
            'plan_expires_at' => $subscription->current_period_end,
        ]);

        Log::info('Payment processed successfully', [
            'payment_id' => $payment->id,
            'org_id' => $org->id,
            'amount' => $amount,
        ]);

        return $payment;
    }

    /**
     * Generate invoice for a payment
     */
    public function generateInvoice(Payment $payment, Subscription $subscription): Invoice
    {
        $org = $payment->organization;
        $plan = $subscription->plan;
        $amount = $payment->amount;

        // Calculate tax (18% GST)
        $taxRate = 18;
        $subtotal = round($amount / (1 + $taxRate / 100), 2);
        $taxAmount = $amount - $subtotal;

        $attributes = [
            'organization_id' => $org->id,
            'payment_id' => $payment->id,
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total' => $amount,
            'tax_rate' => $taxRate,
            'gstin' => $org->gstin,
            'plan_name' => $plan->name,
            'billing_cycle' => $subscription->billing_cycle,
            'status' => 'paid',
            'issued_at' => now(),
            'paid_at' => now(),
            'line_items' => [
                [
                    'description' => $plan->name . ' Plan (' . ucfirst($subscription->billing_cycle) . ')',
                    'quantity' => 1,
                    'unit_price' => $subtotal,
                    'amount' => $subtotal,
                ],
            ],
            'billing_address' => [
                'name' => $org->name,
                'email' => $org->email,
                'phone' => $org->phone,
                'city' => $org->city,
                'state' => $org->state,
                'country' => 'India',
                'gstin' => $org->gstin,
            ],
        ];

        // Invoice numbers are unique across ALL organisations, so the sequence
        // is global. Retry if a concurrent payment grabs the same number.
        $prefix = 'INV-' . date('Y') . '-';

        for ($attempt = 1; ; $attempt++) {
            $last = Invoice::where('invoice_number', 'like', $prefix . '%')
                ->orderByDesc('invoice_number')
                ->value('invoice_number');
            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            try {
                return Invoice::create($attributes + [
                    'invoice_number' => $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT),
                ]);
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Get Razorpay key for frontend
     */
    public function getKeyId(): string
    {
        return $this->keyId;
    }
}