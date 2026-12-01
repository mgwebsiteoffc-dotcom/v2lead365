<?php

namespace App\Services;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Log;

class AiBillingService
{
    public function __construct(protected WalletService $walletService) {}

    public function estimateGenerationCost(int $promptTokens, int $completionTokens): float
    {
        $raw = ($promptTokens / 1000) * config('whatify.gemini.cost_per_1k_input_tokens', 0)
            + ($completionTokens / 1000) * config('whatify.gemini.cost_per_1k_output_tokens', 0);

        return $this->applyMarkup($raw);
    }

    public function estimateEmbeddingCost(int $tokens): float
    {
        $raw = ($tokens / 1000) * config('whatify.gemini.cost_per_1k_embedding_tokens', 0);

        return $this->applyMarkup($raw);
    }

    public function hasBalance(User $user, float $cost): bool
    {
        return $cost <= 0 || ($user->wallet?->hasBalance($cost) ?? false);
    }

    public function charge(
        User $user,
        float $cost,
        string $description,
        string $referenceType,
        ?int $referenceId = null
    ): ?WalletTransaction {
        if ($cost <= 0) {
            return null;
        }

        $transaction = $this->walletService->debit($user, $cost, $description, $referenceType, $referenceId);

        if (!$transaction) {
            Log::channel('ai')->warning('AI usage charge failed: insufficient wallet balance', [
                'user_id' => $user->id,
                'cost' => $cost,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
            ]);
        }

        return $transaction;
    }

    protected function applyMarkup(float $rawCost): float
    {
        if ($rawCost <= 0) {
            return 0.0;
        }

        $markup = (float) config('whatify.gemini.markup_percentage', 50);

        return round($rawCost * (1 + $markup / 100), 4);
    }
}
