<?php

namespace App\Services;

use App\Models\Lead;
use Illuminate\Support\Facades\Log;

/**
 * Keeps the budget and timeline a lead states in a WhatsApp chat on the lead.
 *
 * Rule-based on purpose: no extra AI call per reply. A budget needs an amount with a
 * currency mark (₹, Rs, INR) or a unit (lakh, crore, k); a timeline needs a time frame.
 * The first budget stated is kept (it adds the "budget stated" signal once); the latest
 * timeline replaces the previous one.
 */
class LeadFactCapture
{
    public function __construct(protected IntentSignalService $signals) {}

    public function capture(?int $organizationId, ?string $phone, string $text): void
    {
        if (! $organizationId || ! $phone || trim($text) === '') {
            return;
        }

        try {
            $localPhone = substr(preg_replace('/[^0-9]/', '', $phone), -10);
            $lead = Lead::where('organization_id', $organizationId)
                ->where('phone', 'like', '%' . $localPhone)
                ->orderByDesc('id')
                ->first();

            if (! $lead) {
                return;
            }

            $budget = self::budget($text);
            $timeline = self::timeline($text);
            $known = $lead->meta_data['qualification'] ?? [];
            $facts = $known;

            if ($budget && empty($known['budget'])) {
                $facts['budget'] = $budget['label'];
                $facts['budget_inr'] = $budget['inr'];
            }

            if ($timeline) {
                $facts['timeline'] = $timeline;
            }

            if ($facts === $known) {
                return;
            }

            $facts['captured_at'] = now()->toIso8601String();
            $lead->meta_data = array_merge($lead->meta_data ?? [], ['qualification' => $facts]);
            $lead->save();

            if ($budget && empty($known['budget'])) {
                $this->signals->record($lead, 'budget_stated', 'Budget mentioned in WhatsApp chat: ' . $budget['label']);
            }
        } catch (\Throwable $e) {
            Log::channel('ai')->warning('Lead fact capture failed', ['error' => $e->getMessage()]);
        }
    }

    /** @return array{label: string, inr: float}|null */
    public static function budget(string $text): ?array
    {
        // "₹50 lakh", "rs 75k", "1.2 cr", "80 lakhs" and the button labels "50L", "Under 50L", "1.2 Cr+".
        $pattern = '/(?:₹|\brs\.?\s*|\binr\s*)(\d[\d,]*(?:\.\d+)?)\s*(lakhs?|lacs?|crores?|cr|l|k|thousand)?(?![\p{L}\p{N}])'
            . '|(?<![\p{L}\p{N}])(\d+(?:\.\d+)?)(?:\s*(lakhs?|lacs?|crores?|cr)|(l))(?![\p{L}\p{N}])/iu';

        if (! preg_match($pattern, $text, $m)) {
            return null;
        }

        // Unmatched trailing groups are missing from $m, so read them with ?? to avoid undefined-key warnings.
        $amount = (float) str_replace(',', '', ($m[1] ?? '') !== '' ? $m[1] : ($m[3] ?? ''));
        $unit = mb_strtolower(
            ($m[2] ?? '') !== '' ? $m[2] : (($m[4] ?? '') !== '' ? $m[4] : ($m[5] ?? ''))
        );

        $multiplier = match (true) {
            str_starts_with($unit, 'cr') => 10000000,
            in_array($unit, ['l', 'lakh', 'lakhs', 'lac', 'lacs'], true) => 100000,
            in_array($unit, ['k', 'thousand'], true) => 1000,
            default => 1,
        };

        return ['label' => trim($m[0]), 'inr' => $amount * $multiplier];
    }

    public static function timeline(string $text): ?string
    {
        $pattern = '/(?<![\p{L}\p{N}])(asap|urgent(?:ly)?|immediately|right away|jaldi|aaj|kal|'
            . 'this (?:week|month|year)|next (?:week|month|year)|'
            . '(?:(?:within|in|by)\s+\d+|\d+\s*[–-]\s*\d+)\s+(?:days?|weeks?|months?))(?![\p{L}\p{N}])/iu';

        return preg_match($pattern, $text, $m) ? mb_strtolower(trim($m[1])) : null;
    }
}
