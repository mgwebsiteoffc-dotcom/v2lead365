<?php

namespace App\Services;

use App\Models\Call;
use App\Models\User;

class CallBillingService
{
    public function __construct(protected WalletService $walletService) {}

    public function estimateCost(int $durationSeconds): float
    {
        $minutes = ceil($durationSeconds / 60);
        $raw = $minutes * config('whatify.calling.cost_per_minute', 0);

        return $this->applyMarkup($raw);
    }

    public function hasBalance(User $user, float $cost): bool
    {
        return $cost <= 0 || ($user->wallet?->hasBalance($cost) ?? false);
    }

    public function chargeForCall(User $user, Call $call): ?float
    {
        $cost = $this->estimateCost($call->duration_seconds);

        if ($cost <= 0) {
            return 0.0;
        }

        $markup = (float) config('whatify.calling.markup_percentage', 50);
        $minutes = ceil($call->duration_seconds / 60);

        $transaction = $this->walletService->debit(
            $user,
            $cost,
            "WhatsApp call — {$minutes} min, incl. {$markup}% platform markup",
            'call',
            $call->id
        );

        return $transaction ? $cost : null;
    }

    protected function applyMarkup(float $rawCost): float
    {
        if ($rawCost <= 0) {
            return 0.0;
        }

        $markup = (float) config('whatify.calling.markup_percentage', 50);

        return round($rawCost * (1 + $markup / 100), 4);
    }
}
