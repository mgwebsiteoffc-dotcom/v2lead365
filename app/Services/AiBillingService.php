<?php

namespace App\Services;

use App\Models\AiWalletTransaction;
use App\Models\User;

/**
 * Prices AI usage and charges it to the organisation's AI wallet (see
 * AiWalletService). Every charge is stored as an AiWalletTransaction with the
 * feature, provider, model and token counts.
 */
class AiBillingService
{
    public function __construct(protected AiWalletService $aiWallet) {}

    public function estimateGenerationCost(int $promptTokens, int $completionTokens): float
    {
        $raw = ($promptTokens / 1000) * (float) config('whatify.gemini.cost_per_1k_input_tokens', 0)
            + ($completionTokens / 1000) * (float) config('whatify.gemini.cost_per_1k_output_tokens', 0);

        return $this->applyMarkup($raw);
    }

    public function estimateEmbeddingCost(int $tokens): float
    {
        $raw = ($tokens / 1000) * (float) config('whatify.gemini.cost_per_1k_embedding_tokens', 0);

        return $this->applyMarkup($raw);
    }

    public function hasBalance(User $user, float $cost): bool
    {
        return $this->aiWallet->hasBalance($user, $cost);
    }

    /** Current AI balance of the user's organisation. */
    public function balance(User $user): float
    {
        return $this->aiWallet->balance($user);
    }

    /**
     * Charge one AI usage to the AI wallet. $referenceType is the historical
     * code used by callers (ai_draft, ai_message, ai_call …); it is mapped to
     * the wallet feature and kept on the transaction.
     *
     * @param  array{provider?: string, model?: string, prompt_tokens?: int, completion_tokens?: int, byok?: bool}  $meta
     */
    public function charge(
        User $user,
        float $cost,
        string $description,
        string $referenceType,
        ?int $referenceId = null,
        array $meta = []
    ): ?AiWalletTransaction {
        if ($cost <= 0) {
            return null;
        }

        // Feature = what the business used (the ledger groups by it); whether the
        // customer's own key paid the provider is kept in meta['byok'].
        $feature = AiWalletService::FEATURE_BY_REFERENCE[$referenceType] ?? $referenceType;

        return $this->aiWallet->debit($user, $cost, $feature, $description, $meta, $referenceType, $referenceId, $user);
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
