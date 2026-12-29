<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Payment;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

/**
 * Per-organization wallet used to bill the "Send WhatsApp" automation action.
 *
 * Message billing is immediate and never pending: once Whatify's API accepts
 * a message, charge() deducts the wallet and posts a completed debit. If the
 * API call fails, recordFailedCharge() posts a failed debit for visibility in
 * the transaction history and the balance is left untouched.
 *
 * (Debits created as pending holds by the earlier hold/settle flow can still
 * exist; settleDelivered()/settleFailed() remain only to resolve those.)
 *
 * Recharges (topping the wallet up via Razorpay) are a separate lifecycle,
 * tracked as `payments` rows (type=wallet_recharge) so every attempt — not
 * just successful ones — has a permanent record: created captured/failed.
 * A successful capture is also posted to the wallet ledger as a completed
 * credit WalletTransaction.
 */
class WalletService
{
    public function __construct(protected RazorpayService $razorpayService) {}

    public function walletFor(Organization $organization): Wallet
    {
        return Wallet::firstOrCreate(['organization_id' => $organization->id]);
    }

    public function availableBalance(Organization $organization): float
    {
        return $this->walletFor($organization)->available_balance;
    }

    public function hasSufficientBalance(Organization $organization, float $amount): bool
    {
        return $this->availableBalance($organization) >= $amount;
    }

    /** Make sure the organization behind a user has a wallet row (signup, first login). */
    public function createWallet(User $user): Wallet
    {
        return $this->walletFor($user->organization ?? abort(422, 'User has no organization.'));
    }

    /**
     * Credit (or refund) a user's organization wallet. Extra arguments some
     * callers pass (gateway, payment id, metadata) are kept on the transaction
     * description so nothing is silently dropped.
     *
     * @param  mixed  ...$meta
     */
    public function credit(User $user, float $amount, string $description, string ...$meta): WalletTransaction
    {
        $organization = $user->organization ?? abort(422, 'User has no organization.');

        $notes = array_filter($meta, fn ($value) => is_scalar($value) && $value !== '' && $value !== null);
        $fullDescription = $notes ? $description . ' (' . implode(', ', array_map('strval', $notes)) . ')' : $description;

        return $this->adjust($organization, 'credit', $amount, $fullDescription, $user->id);
    }

    /**
     * Price of one message for a user's organization. The plan's own rate wins
     * over the platform default (whatify.message_cost.{category}); 0 means the
     * plan includes messages.
     */
    public function getMessageCost(string $category, User $user): float
    {
        $plan = $user->organization?->planModel();

        $planCost = $plan ? match ($category) {
            'marketing' => $plan->cost_marketing,
            'utility' => $plan->cost_utility,
            'authentication' => $plan->cost_authentication,
            'service' => $plan->cost_service,
            default => null,
        } : null;

        $cost = $planCost ?? config("whatify.message_cost.{$category}", 0);

        return round((float) $cost, 4);
    }

    /**
     * Debit the organization wallet behind a user (the per-user entry point the
     * messaging code uses). Returns null when the balance is too low.
     */
    public function debit(User $user, float $amount, string $description, string $referenceType, ?int $referenceId = null): ?WalletTransaction
    {
        $organization = $user->organization;

        if (! $organization || $amount <= 0) {
            return null;
        }

        if (! $this->hasSufficientBalance($organization, $amount)) {
            return null;
        }

        return $this->charge($organization, $amount, $referenceType, $referenceId, $description);
    }

    /**
     * Deduct the wallet for a message Whatify has accepted, recorded as a
     * completed debit. Called only after the API reports success, so it always
     * deducts; callers gate on hasSufficientBalance() before sending.
     */
    public function charge(Organization $organization, float $amount, string $referenceType, ?int $referenceId, string $description): WalletTransaction
    {
        return DB::transaction(function () use ($organization, $amount, $referenceType, $referenceId, $description) {
            $wallet = Wallet::lockForUpdate()->findOrFail($this->walletFor($organization)->id);
            $balanceAfter = (float) $wallet->balance - $amount;

            $wallet->update(['balance' => $balanceAfter]);

            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'organization_id' => $organization->id,
                'type' => 'debit',
                'status' => 'completed',
                'amount' => $amount,
                'balance_after' => $balanceAfter,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
            ]);
        });
    }

    /**
     * Record a send that failed at the API, so it shows as Failed in the
     * transaction history. The wallet balance is not changed.
     */
    public function recordFailedCharge(Organization $organization, float $amount, string $referenceType, ?int $referenceId, string $description, ?string $reason = null): WalletTransaction
    {
        $wallet = $this->walletFor($organization);

        return WalletTransaction::create([
            'wallet_id' => $wallet->id,
            'organization_id' => $organization->id,
            'type' => 'debit',
            'status' => 'failed',
            'amount' => $amount,
            'balance_after' => $wallet->balance,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => trim($description . ' — not charged: ' . ($reason ?: 'send failed')),
        ]);
    }

    /**
     * Legacy: finalize a pending hold created before immediate billing.
     */
    public function settleDelivered(WalletTransaction $transaction): WalletTransaction
    {
        if ($transaction->status !== 'pending') {
            return $transaction;
        }

        return DB::transaction(function () use ($transaction) {
            $wallet = Wallet::lockForUpdate()->findOrFail($transaction->wallet_id);
            $balanceAfter = (float) $wallet->balance - (float) $transaction->amount;

            $wallet->update(['balance' => $balanceAfter]);
            $transaction->update([
                'status' => 'completed',
                'balance_after' => $balanceAfter,
            ]);

            return $transaction;
        });
    }

    /**
     * Legacy: release a pending hold created before immediate billing (no
     * money ever actually left the wallet).
     */
    public function settleFailed(WalletTransaction $transaction, ?string $reason = null): WalletTransaction
    {
        if ($transaction->status !== 'pending') {
            return $transaction;
        }

        $transaction->update([
            'status' => 'failed',
            'balance_after' => $transaction->wallet->balance,
            'description' => trim(($transaction->description ?? '') . ' — released: ' . ($reason ?? 'delivery failed')),
        ]);

        return $transaction;
    }

    /**
     * Manual credit/debit by super admin (top-ups, corrections, etc.).
     */
    public function adjust(Organization $organization, string $type, float $amount, string $description, ?int $createdBy = null): WalletTransaction
    {
        return DB::transaction(function () use ($organization, $type, $amount, $description, $createdBy) {
            $wallet = $this->walletFor($organization);
            $wallet = Wallet::lockForUpdate()->findOrFail($wallet->id);

            $balanceAfter = $type === 'credit'
                ? (float) $wallet->balance + $amount
                : (float) $wallet->balance - $amount;

            $wallet->update(['balance' => $balanceAfter]);

            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'organization_id' => $organization->id,
                'type' => $type,
                'status' => 'completed',
                'amount' => $amount,
                'balance_after' => $balanceAfter,
                'reference_type' => 'manual_adjustment',
                'description' => $description,
                'created_by' => $createdBy,
            ]);
        });
    }

    /**
     * Start a wallet recharge — creates the Razorpay order and a 'created'
     * payment record. Nothing is credited yet; that only happens once
     * Razorpay confirms the money actually arrived.
     */
    public function createRechargeOrder(Organization $organization, User $user, float $amount): array
    {
        $order = $this->razorpayService->createOrder((int) round($amount * 100), 'INR', [
            'organization_id' => $organization->id,
            'type' => 'wallet_recharge',
        ]);

        $payment = Payment::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'razorpay_order_id' => $order['id'],
            'amount' => $amount,
            'currency' => 'INR',
            'status' => 'created',
            'type' => 'wallet_recharge',
            'description' => 'Wallet recharge',
            'razorpay_data' => $order,
        ]);

        return ['order' => $order, 'payment' => $payment];
    }

    /**
     * Confirm a recharge from the checkout redirect (razorpay_payment_id +
     * signature supplied by Razorpay's client-side handler). Throws if the
     * signature doesn't check out — the caller should show an error and
     * leave reconciliation to the webhook.
     */
    public function confirmRecharge(Payment $payment, string $razorpayPaymentId, string $razorpaySignature): Payment
    {
        if ($payment->status === 'captured') {
            return $payment;
        }

        if (empty($payment->razorpay_order_id) || !$this->razorpayService->verifyPaymentSignature($payment->razorpay_order_id, $razorpayPaymentId, $razorpaySignature)) {
            $this->markRechargeFailed($payment, 'Signature verification failed');
            throw new \RuntimeException('Payment verification failed.');
        }

        $rzpPayment = $this->razorpayService->fetchPayment($razorpayPaymentId);

        return $this->captureRecharge($payment, $razorpayPaymentId, $razorpaySignature, $rzpPayment);
    }

    /**
     * Settle a recharge from the Razorpay webhook (payment.captured). This is
     * the source of truth if the browser never makes it back to us after
     * paying — idempotent against confirmRecharge() having already run.
     */
    public function captureRechargeFromWebhook(array $rzpPaymentEntity): void
    {
        $payment = $this->findRechargeByOrderId($rzpPaymentEntity['order_id'] ?? null);
        if (!$payment || $payment->status === 'captured') {
            return;
        }

        $this->captureRecharge($payment, $rzpPaymentEntity['id'], null, $rzpPaymentEntity);
    }

    /**
     * Settle a recharge from the Razorpay webhook (payment.failed).
     */
    public function failRechargeFromWebhook(array $rzpPaymentEntity): void
    {
        $payment = $this->findRechargeByOrderId($rzpPaymentEntity['order_id'] ?? null);
        if (!$payment || $payment->status === 'captured') {
            return;
        }

        $this->markRechargeFailed(
            $payment,
            $rzpPaymentEntity['error_description'] ?? 'Payment failed',
            $rzpPaymentEntity
        );
    }

    /**
     * Best-effort record when the checkout modal itself reports failure/
     * cancellation client-side. The webhook remains authoritative, but this
     * means a declined card shows up immediately rather than only after the
     * webhook round-trip.
     */
    public function markRechargeFailed(Payment $payment, string $reason, array $data = []): Payment
    {
        if ($payment->status === 'captured') {
            return $payment;
        }

        $payment->update([
            'status' => 'failed',
            'description' => trim(($payment->description ?: 'Wallet recharge') . ' — ' . $reason),
            'razorpay_data' => $data ?: $payment->razorpay_data,
        ]);

        return $payment;
    }

    protected function findRechargeByOrderId(?string $orderId): ?Payment
    {
        if (empty($orderId)) {
            return null;
        }

        return Payment::where('razorpay_order_id', $orderId)
            ->where('type', 'wallet_recharge')
            ->first();
    }

    protected function captureRecharge(Payment $payment, string $razorpayPaymentId, ?string $signature, array $rzpPaymentData): Payment
    {
        return DB::transaction(function () use ($payment, $razorpayPaymentId, $signature, $rzpPaymentData) {
            $payment = Payment::lockForUpdate()->find($payment->id);

            if ($payment->status === 'captured') {
                return $payment;
            }

            $wallet = $this->walletFor($payment->organization);
            $wallet = Wallet::lockForUpdate()->findOrFail($wallet->id);
            $balanceAfter = (float) $wallet->balance + (float) $payment->amount;
            $wallet->update(['balance' => $balanceAfter]);

            $transaction = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'organization_id' => $payment->organization_id,
                'type' => 'credit',
                'status' => 'completed',
                'amount' => $payment->amount,
                'balance_after' => $balanceAfter,
                'reference_type' => Payment::class,
                'reference_id' => $payment->id,
                'description' => 'Wallet recharge via Razorpay',
            ]);

            $payment->update([
                'razorpay_payment_id' => $razorpayPaymentId,
                'razorpay_signature' => $signature,
                'status' => 'captured',
                'razorpay_data' => $rzpPaymentData,
                'paid_at' => now(),
                'wallet_transaction_id' => $transaction->id,
            ]);

            return $payment;
        });
    }
}
