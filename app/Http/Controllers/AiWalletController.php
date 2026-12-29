<?php

namespace App\Http\Controllers;

use App\Models\AiWalletTransaction;
use App\Models\Payment;
use App\Services\AiWalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiWalletController extends Controller
{
    public function __construct(protected AiWalletService $aiWalletService) {}

    public function index(): View
    {
        $wallet = $this->aiWalletService->walletFor($this->organization());

        $transactions = AiWalletTransaction::where('organization_id', $this->organizationId())
            ->orderByDesc('id')
            ->paginate(25, ['*'], 'transactions');

        $recharges = Payment::where('organization_id', $this->organizationId())
            ->where('type', 'ai_wallet_recharge')
            ->latest()
            ->paginate(15, ['*'], 'recharges');

        $orgId = $this->organizationId();

        // Lifetime totals (independent of pagination).
        $totals = [
            'added' => (float) AiWalletTransaction::where('organization_id', $orgId)->whereIn('type', ['recharge', 'refund', 'bonus'])->where('status', 'completed')->sum('amount') + (float) AiWalletTransaction::where('organization_id', $orgId)->where('type', 'adjustment')->where('status', 'completed')->sum('amount'),
            'used' => (float) AiWalletTransaction::where('organization_id', $orgId)->where('type', 'debit')->where('status', 'completed')->sum('amount'),
            'failed' => (int) AiWalletTransaction::where('organization_id', $orgId)->where('type', 'debit')->where('status', 'failed')->count(),
            'prompts' => (int) AiWalletTransaction::where('organization_id', $orgId)->where('type', 'debit')->where('status', 'completed')->sum('prompt_tokens'),
            'completions' => (int) AiWalletTransaction::where('organization_id', $orgId)->where('type', 'debit')->where('status', 'completed')->sum('completion_tokens'),
        ];

        // Spend per feature (completed debits only) for the summary table.
        $usage = AiWalletTransaction::where('organization_id', $orgId)
            ->where('type', 'debit')
            ->where('status', 'completed')
            ->selectRaw('feature, SUM(amount) as total, COUNT(*) as agg_count, SUM(prompt_tokens) as prompts, SUM(completion_tokens) as completions')
            ->groupBy('feature')
            ->orderByDesc('total')
            ->get();

        return view('ai-wallet.index', compact('wallet', 'transactions', 'recharges', 'usage', 'totals'));
    }

    /**
     * Create a Razorpay order for an AI top-up (AJAX — the page then opens
     * Razorpay Checkout with the returned order).
     */
    public function rechargeOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:10|max:200000',
        ]);

        try {
            $result = $this->aiWalletService->createRechargeOrder(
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
     * Verify + settle a top-up after the Razorpay checkout handler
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
            ->where('type', 'ai_wallet_recharge')
            ->firstOrFail();

        try {
            $this->aiWalletService->confirmRecharge($payment, $validated['razorpay_payment_id'], $validated['razorpay_signature']);
        } catch (\Throwable $e) {
            return redirect()->route('ai-wallet.index')->withErrors(['error' => 'Payment verification failed. If money was deducted, it will be reconciled automatically — contact support if your balance is not updated shortly.']);
        }

        return redirect()->route('ai-wallet.index')->with('success', 'AI wallet recharged with ₹' . number_format($payment->amount, 2) . '.');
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
            ->where('type', 'ai_wallet_recharge')
            ->firstOrFail();

        $this->aiWalletService->markRechargeFailed($payment, $validated['reason'] ?? 'Cancelled or declined at checkout');

        return response()->json(['success' => true]);
    }
}
