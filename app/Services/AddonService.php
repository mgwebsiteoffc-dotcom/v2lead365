<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Payment;
use App\Models\User;
use App\Support\AddonCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Marketplace purchases: a customer buys an add-on on top of their plan.
 *
 * Flow (mirrors the AI-wallet top-up so there is one payment pattern in the app):
 *   createPurchaseOrder()  → Razorpay order + Payment(type = addon_purchase, status = created)
 *   confirmPurchase()      → browser returns from Checkout: verify signature, fetch payment, activate
 *   captureFromWebhook()   → payment.captured webhook: authoritative if the browser never came back
 *   markFailed()           → checkout dismissed / payment.failed
 *
 * Activating writes organizations.settings.addons[key] with an expiry one period
 * from now (renewal extends from the current expiry if it is still in the future).
 */
class AddonService
{
    public const PAYMENT_TYPE = 'addon_purchase';

    public function __construct(protected RazorpayService $razorpayService) {}

    public function createPurchaseOrder(Organization $organization, User $user, array $addon): array
    {
        $amount = (float) ($addon['price'] ?? 0);

        if ($amount <= 0) {
            throw new \RuntimeException('This add-on has no price set.');
        }

        $order = $this->razorpayService->createOrder((int) round($amount * 100), $addon['currency'] ?? 'INR', [
            'organization_id' => $organization->id,
            'type' => self::PAYMENT_TYPE,
            'addon' => $addon['key'],
        ]);

        $payment = Payment::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'razorpay_order_id' => $order['id'],
            'amount' => $amount,
            'currency' => $addon['currency'] ?? 'INR',
            'status' => 'created',
            'type' => self::PAYMENT_TYPE,
            'description' => 'Add-on: ' . ($addon['label'] ?? $addon['key']) . ' (' . ($addon['period'] ?? 'month') . ')',
            'razorpay_data' => $order + ['addon_key' => $addon['key']],
        ]);

        return ['order' => $order, 'payment' => $payment];
    }

    public function confirmPurchase(Payment $payment, string $razorpayPaymentId, string $razorpaySignature): Payment
    {
        if ($payment->status === 'captured') {
            return $payment;
        }

        if (empty($payment->razorpay_order_id) || ! $this->razorpayService->verifyPaymentSignature($payment->razorpay_order_id, $razorpayPaymentId, $razorpaySignature)) {
            $this->markFailed($payment, 'Signature verification failed');
            throw new \RuntimeException('Payment verification failed.');
        }

        $rzpPayment = $this->razorpayService->fetchPayment($razorpayPaymentId);

        return $this->capture($payment, $razorpayPaymentId, $rzpPayment);
    }

    /** Webhook (payment.captured / order.paid). Idempotent; ignores other payment types. */
    public function captureFromWebhook(array $entity): void
    {
        $payment = $this->findByOrderId($entity['order_id'] ?? null);

        if (! $payment || $payment->status === 'captured') {
            return;
        }

        $this->capture($payment, $entity['id'] ?? ($entity['razorpay_payment_id'] ?? null), $entity);
    }

    public function markFailed(Payment $payment, string $reason, array $data = []): Payment
    {
        if ($payment->status === 'captured') {
            return $payment;
        }

        $payment->update([
            'status' => 'failed',
            'description' => trim(($payment->description ?: 'Add-on purchase') . ' — ' . $reason),
            'razorpay_data' => $data ?: $payment->razorpay_data,
        ]);

        return $payment;
    }

    /** Switch an add-on on for one period (used after payment and by renewals). */
    public function activate(Organization $organization, string $key, ?float $price = null, ?int $paymentId = null): \Illuminate\Support\Carbon
    {
        $addon = AddonCatalog::get($key);
        $period = $addon['period'] ?? 'month';
        $price ??= (float) ($addon['price'] ?? 0);

        // Renewal: extend from the current expiry while it is still in the future,
        // otherwise start a fresh period now — never lose paid days.
        $current = $organization->addonExpiresAt($key);
        $base = $current && $current->isFuture() ? $current->copy() : now();

        $expiresAt = match ($period) {
            'year' => $base->copy()->addYear(),
            'one_time' => $base->copy()->addYears(100),
            default => $base->copy()->addMonthNoOverflow(),
        };

        // Always pass a real expiry: a null would keep an older (possibly past) expiry on the row.
        $organization->setAddon($key, true, $price, $expiresAt);

        // Remember which payment bought it (shown on the billing page) and clear any
        // pending "please enable" request. setAddon() already refreshed $organization->settings.
        $settings = is_array($organization->settings) ? $organization->settings : [];
        $addons = is_array($settings['addons'] ?? null) ? $settings['addons'] : [];
        if ($paymentId) {
            $addons[$key]['payment_id'] = $paymentId;
        }
        $settings['addons'] = $addons;

        if (! empty($settings['addon_requests'][$key])) {
            unset($settings['addon_requests'][$key]);
        }

        $organization->forceFill(['settings' => $settings])->save();

        Log::info('Add-on activated', ['organization_id' => $organization->id, 'addon' => $key, 'expires_at' => $expiresAt->toIso8601String(), 'payment_id' => $paymentId]);

        return $expiresAt;
    }

    protected function findByOrderId(?string $orderId): ?Payment
    {
        if (empty($orderId)) {
            return null;
        }

        return Payment::where('razorpay_order_id', $orderId)->where('type', self::PAYMENT_TYPE)->first();
    }

    protected function capture(Payment $payment, ?string $razorpayPaymentId, array $rzpPaymentData): Payment
    {
        return DB::transaction(function () use ($payment, $razorpayPaymentId, $rzpPaymentData) {
            $payment = Payment::lockForUpdate()->find($payment->id);

            if ($payment->status === 'captured') {
                return $payment;
            }

            $organization = $payment->organization;
            $key = (string) (($payment->razorpay_data['addon_key'] ?? null) ?: ($rzpPaymentData['notes']['addon'] ?? ''));

            if ($organization && $key !== '' && AddonCatalog::get($key)) {
                $this->activate($organization, $key, (float) $payment->amount, $payment->id);
            }

            $payment->update([
                'status' => 'captured',
                'razorpay_payment_id' => $razorpayPaymentId ?: $payment->razorpay_payment_id,
                'paid_at' => now(),
                'razorpay_data' => $rzpPaymentData + (array) ($payment->razorpay_data ?? []),
            ]);

            return $payment;
        });
    }
}
