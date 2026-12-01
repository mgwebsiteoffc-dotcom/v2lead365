<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function __construct(protected WalletService $walletService) {}

    public function index(): View
    {
        $wallet = $this->walletService->walletFor($this->organization());

        $transactions = $wallet->transactions()->paginate(25, ['*'], 'transactions');

        $recharges = Payment::where('organization_id', $this->organizationId())
            ->where('type', 'wallet_recharge')
            ->latest()
            ->paginate(15, ['*'], 'recharges');

        return view('wallet.index', compact('wallet', 'transactions', 'recharges'));
    }

    /**
     * Create a Razorpay order for a wallet top-up (AJAX — the page then
     * opens Razorpay Checkout with the returned order).
     */
    public function rechargeOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:10|max:200000',
        ]);

        try {
            $result = $this->walletService->createRechargeOrder(
                $this->organization(),
                auth()->user(),
                (float) $validated['amount']
            );
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Could not start payment: ' . $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'key' => config('leadflow.razorpay.key'),
            'order_id' => $result['order']['id'],
            'amount' => $result['order']['amount'],
            'payment_id' => $result['payment']->id,
        ]);
    }

    /**
     * Verify + settle a recharge after the Razorpay checkout handler
     * redirects back (razorpay_payment_id / signature from Razorpay).
     */
    public function rechargeVerify(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'payment_id' => 'required|exists:payments,id',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $payment = Payment::where('id', $validated['payment_id'])
            ->where('organization_id', $this->organizationId())
            ->where('type', 'wallet_recharge')
            ->firstOrFail();

        try {
            $this->walletService->confirmRecharge($payment, $validated['razorpay_payment_id'], $validated['razorpay_signature']);
        } catch (\Throwable $e) {
            return redirect()->route('wallet.index')->withErrors(['error' => 'Payment verification failed. If money was deducted, it will be reconciled automatically — contact support if your balance is not updated shortly.']);
        }

        return redirect()->route('wallet.index')->with('success', '🎉 Wallet recharged with ₹' . number_format($payment->amount, 2) . '.');
    }

    /**
     * Best-effort client-side report that checkout failed/was dismissed, so
     * the attempt shows up as failed immediately instead of staying stuck
     * as "created" until the webhook (or never, if Razorpay didn't send one).
     */
    public function rechargeFailed(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payment_id' => 'required|exists:payments,id',
            'reason' => 'nullable|string|max:255',
        ]);

        $payment = Payment::where('id', $validated['payment_id'])
            ->where('organization_id', $this->organizationId())
            ->where('type', 'wallet_recharge')
            ->firstOrFail();

        $this->walletService->markRechargeFailed($payment, $validated['reason'] ?? 'Cancelled or declined at checkout');

        return response()->json(['success' => true]);
    }
}
