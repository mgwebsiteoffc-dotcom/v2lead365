<?php

namespace App\Services;

use App\Models\AiWallet;
use App\Models\AiWalletTransaction;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * AI wallet: the business adds money (Razorpay or a manual top-up by Lead365)
 * and every AI feature deducts its cost from that balance. Each movement is
 * stored as an AiWalletTransaction, so the full usage history — feature,
 * provider, model, tokens, reference — is always available.
 */
class AiWalletService
{
    /** Reference types used by AiBillingService callers → wallet feature. */
    public const FEATURE_BY_REFERENCE = [
        'ai_draft' => 'hot_lead_draft',
        'ai_message' => 'ai_reply',
        'ai_qualification' => 'ai_qualification',
        'ai_test' => 'ai_test',
        'ai_call' => 'call_intelligence',
        'ai_indexing' => 'knowledge_indexing',
        'ai_creative' => 'ai_creative',
        'byok' => 'byok_fee',
    ];

    public function __construct(protected RazorpayService $razorpayService) {}

    public function walletFor(?Organization $organization): ?AiWallet
    {
        if (! $organization) {
            return null;
        }

        return AiWallet::firstOrCreate(['organization_id' => $organization->id], ['balance' => 0, 'currency' => 'INR']);
    }

    public function organizationOf(User|Organization|null $owner): ?Organization
    {
        if ($owner instanceof Organization) {
            return $owner;
        }

        return $owner?->organization;
    }

    public function balance(User|Organization|null $owner): float
    {
        return (float) ($this->walletFor($this->organizationOf($owner))?->balance ?? 0);
    }

    public function hasBalance(User|Organization|null $owner, float $cost): bool
    {
        if ($cost <= 0) {
            return true;
        }

        $organization = $this->organizationOf($owner);

        return $organization !== null && $this->balance($organization) >= $cost;
    }

    /**
     * Deduct the cost of one AI usage. Returns null (and records a failed
     * attempt) when the balance is too low — callers then treat it as "no AI".
     *
     * @param  array{provider?: string, model?: string, prompt_tokens?: int, completion_tokens?: int, lead_id?: int, agent_id?: int, byok?: bool}  $meta
     */
    public function debit(
        User|Organization|null $owner,
        float $cost,
        string $feature,
        string $description,
        array $meta = [],
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?User $byUser = null
    ): ?AiWalletTransaction {
        $organization = $this->organizationOf($owner);

        if (! $organization || $cost <= 0) {
            return null;
        }

        $cost = round($cost, 2);
        $user = $byUser ?? ($owner instanceof User ? $owner : null);

        $transaction = DB::transaction(function () use ($organization, $user, $cost, $feature, $description, $meta, $referenceType, $referenceId) {
            $wallet = AiWallet::lockForUpdate()->firstOrCreate(['organization_id' => $organization->id], ['balance' => 0, 'currency' => 'INR']);
            $balance = (float) $wallet->balance;

            if ($balance < $cost) {
                return AiWalletTransaction::create([
                    'organization_id' => $organization->id,
                    'user_id' => $user?->id,
                    'type' => 'debit',
                    'status' => 'failed',
                    'amount' => $cost,
                    'balance_after' => $balance,
                    'feature' => $feature,
                    'provider' => $meta['provider'] ?? null,
                    'model' => $meta['model'] ?? null,
                    'prompt_tokens' => (int) ($meta['prompt_tokens'] ?? 0),
                    'completion_tokens' => (int) ($meta['completion_tokens'] ?? 0),
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'description' => $description . ' — insufficient AI balance',
                    'meta' => $meta ?: null,
                ]);
            }

            $balanceAfter = round($balance - $cost, 2);
            $wallet->update(['balance' => $balanceAfter]);

            return AiWalletTransaction::create([
                'organization_id' => $organization->id,
                'user_id' => $user?->id,
                'type' => 'debit',
                'status' => 'completed',
                'amount' => $cost,
                'balance_after' => $balanceAfter,
                'feature' => $feature,
                'provider' => $meta['provider'] ?? null,
                'model' => $meta['model'] ?? null,
                'prompt_tokens' => (int) ($meta['prompt_tokens'] ?? 0),
                'completion_tokens' => (int) ($meta['completion_tokens'] ?? 0),
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
                'meta' => $meta ?: null,
            ]);
        });

        if ($transaction->status !== 'completed') {
            Log::channel('ai')->warning('AI usage not charged: AI wallet balance too low', [
                'organization_id' => $organization->id,
                'cost' => $cost,
                'feature' => $feature,
                'balance' => $transaction->balance_after,
            ]);

            return null;
        }

        return $transaction;
    }

    /**
     * Add money: Razorpay recharge, manual top-up by Lead365, refund or bonus.
     *
     * @param  array<string, mixed>  $meta
     */
    public function credit(
        Organization $organization,
        float $amount,
        string $type,
        string $description,
        ?User $byUser = null,
        array $meta = [],
        ?string $paymentId = null
    ): AiWalletTransaction {
        $amount = round(abs($amount), 2);

        return DB::transaction(function () use ($organization, $amount, $type, $description, $byUser, $meta, $paymentId) {
            $wallet = AiWallet::lockForUpdate()->firstOrCreate(['organization_id' => $organization->id], ['balance' => 0, 'currency' => 'INR']);
            $balanceAfter = round((float) $wallet->balance + $amount, 2);
            $wallet->update(['balance' => $balanceAfter]);

            return AiWalletTransaction::create([
                'organization_id' => $organization->id,
                'user_id' => $byUser?->id,
                'type' => in_array($type, ['recharge', 'refund', 'adjustment', 'bonus'], true) ? $type : 'recharge',
                'status' => 'completed',
                'amount' => $amount,
                'balance_after' => $balanceAfter,
                'feature' => $type === 'recharge' ? 'recharge' : ($type === 'adjustment' ? 'adjustment' : null),
                'payment_id' => $paymentId,
                'description' => $description,
                'meta' => $meta ?: null,
                'created_by' => $byUser?->id,
            ]);
        });
    }

    /** Super admin: add (positive) or remove (negative) funds. Always recorded with created_by. */
    public function adjust(Organization $organization, float $amount, string $description, ?int $byUserId = null): AiWalletTransaction
    {
        $delta = round($amount, 2);

        return DB::transaction(function () use ($organization, $delta, $description, $byUserId) {
            $wallet = AiWallet::lockForUpdate()->firstOrCreate(['organization_id' => $organization->id], ['balance' => 0, 'currency' => 'INR']);
            $balanceAfter = round(max(0, (float) $wallet->balance + $delta), 2);
            $wallet->update(['balance' => $balanceAfter]);

            return AiWalletTransaction::create([
                'organization_id' => $organization->id,
                'type' => 'adjustment',
                'status' => 'completed',
                'amount' => $delta,
                'balance_after' => $balanceAfter,
                'feature' => 'adjustment',
                'description' => $description,
                'meta' => ['by' => 'super_admin'],
                'created_by' => $byUserId,
            ]);
        });
    }

    /* ───────────────────────── Razorpay recharges ───────────────────────── */

    /** Start a top-up: Razorpay order + a 'created' payment row (type ai_wallet_recharge). */
    public function createRechargeOrder(Organization $organization, User $user, float $amount): array
    {
        $order = $this->razorpayService->createOrder((int) round($amount * 100), 'INR', [
            'organization_id' => $organization->id,
            'type' => 'ai_wallet_recharge',
        ]);

        $payment = Payment::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'razorpay_order_id' => $order['id'],
            'amount' => $amount,
            'currency' => 'INR',
            'status' => 'created',
            'type' => 'ai_wallet_recharge',
            'description' => 'AI wallet recharge',
            'razorpay_data' => $order,
        ]);

        return ['order' => $order, 'payment' => $payment];
    }

    public function confirmRecharge(Payment $payment, string $razorpayPaymentId, string $razorpaySignature): Payment
    {
        if ($payment->status === 'captured') {
            return $payment;
        }

        if (empty($payment->razorpay_order_id) || ! $this->razorpayService->verifyPaymentSignature($payment->razorpay_order_id, $razorpayPaymentId, $razorpaySignature)) {
            $this->markRechargeFailed($payment, 'Signature verification failed');

            throw new \RuntimeException('Payment verification failed.');
        }

        $rzpPayment = $this->razorpayService->fetchPayment($razorpayPaymentId);

        return $this->captureRecharge($payment, $razorpayPaymentId, $rzpPayment);
    }

    /** Webhook (payment.captured) — authoritative if the browser never returned. Idempotent. */
    public function captureRechargeFromWebhook(array $entity): void
    {
        $payment = $this->findRechargeByOrderId($entity['order_id'] ?? null);

        if (! $payment || $payment->status === 'captured') {
            return;
        }

        $this->captureRecharge($payment, (string) ($entity['id'] ?? ''), $entity);
    }

    public function failRechargeFromWebhook(array $entity): void
    {
        $payment = $this->findRechargeByOrderId($entity['order_id'] ?? null);

        if (! $payment || $payment->status === 'captured') {
            return;
        }

        $this->markRechargeFailed($payment, $entity['error_description'] ?? 'Payment failed', $entity);
    }

    public function markRechargeFailed(Payment $payment, string $reason, array $data = []): Payment
    {
        if ($payment->status === 'captured') {
            return $payment;
        }

        $payment->update([
            'status' => 'failed',
            'description' => trim(($payment->description ?: 'AI wallet recharge') . ' — ' . $reason),
            'razorpay_data' => $data ?: $payment->razorpay_data,
        ]);

        return $payment;
    }

    protected function findRechargeByOrderId(?string $orderId): ?Payment
    {
        if (empty($orderId)) {
            return null;
        }

        return Payment::where('razorpay_order_id', $orderId)->where('type', 'ai_wallet_recharge')->first();
    }

    protected function captureRecharge(Payment $payment, string $razorpayPaymentId, array $rzpPaymentData): Payment
    {
        return DB::transaction(function () use ($payment, $razorpayPaymentId, $rzpPaymentData) {
            $payment = Payment::lockForUpdate()->find($payment->id);

            if ($payment->status === 'captured') {
                return $payment;
            }

            $organization = $payment->organization;

            if ($organization) {
                $this->credit($organization, (float) $payment->amount, 'recharge', 'AI wallet recharge via Razorpay', $payment->user, [
                    'razorpay_order_id' => $payment->razorpay_order_id,
                    'razorpay_payment_id' => $razorpayPaymentId,
                ], $razorpayPaymentId ?: null);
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
