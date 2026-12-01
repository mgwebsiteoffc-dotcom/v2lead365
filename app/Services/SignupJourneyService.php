<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\SignupJourney;
use Illuminate\Support\Facades\Log;

/**
 * Persists trial-funnel prospects (Step 1 submissions currently live only in the
 * session) so abandonment can be detected, and hands completed signups to the
 * SignupAutomationService.
 */
class SignupJourneyService
{
    public function __construct(protected SignupAutomationService $automations) {}

    /**
     * Trial Step 1 submitted. Keyed by phone so retries update the same row.
     */
    public function start(array $data): ?SignupJourney
    {
        if (empty($data['phone'])) {
            return null;
        }

        try {
            $existing = SignupJourney::where('phone', $data['phone'])->latest('id')->first();

            // A prospect who already finished keeps their completed journey.
            if ($existing && $existing->status === 'completed') {
                return $existing;
            }

            $attrs = [
                'name' => $data['name'] ?? null,
                'email' => $data['email'] ?? null,
                'business_name' => $data['business_name'] ?? null,
                'industry' => $data['industry'] ?? null,
                'status' => 'started',
                'started_at' => now(),
                'payment_at' => null,
                'completed_at' => null,
                'abandoned_at' => null,
                'organization_id' => null,
            ];

            if ($existing) {
                $existing->update($attrs);
                return $existing;
            }

            return SignupJourney::create(['phone' => $data['phone']] + $attrs);
        } catch (\Throwable $e) {
            Log::error('SignupJourney start failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Prospect reached the ₹99 payment page.
     */
    public function markPaymentPending(string $phone): void
    {
        try {
            $journey = SignupJourney::where('phone', $phone)->latest('id')->first();

            if ($journey && !in_array($journey->status, ['completed', 'payment_pending'], true)) {
                $journey->update(['status' => 'payment_pending', 'payment_at' => now()]);
            }
        } catch (\Throwable $e) {
            Log::error('SignupJourney markPaymentPending failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Payment verified, organization + admin created — fires the welcome rule(s).
     */
    public function markCompleted(string $phone, Organization $org, $trialEndsAt = null): void
    {
        try {
            $journey = SignupJourney::where('phone', $phone)->latest('id')->first();

            if (!$journey) {
                $journey = SignupJourney::create([
                    'phone' => $phone,
                    'name' => $org->name,
                    'business_name' => $org->name,
                    'status' => 'started',
                    'started_at' => now(),
                ]);
            }

            $journey->update([
                'status' => 'completed',
                'organization_id' => $org->id,
                'completed_at' => now(),
                'trial_ends_at' => $trialEndsAt,
            ]);

            $this->automations->fire('signup_completed', $journey);
        } catch (\Throwable $e) {
            Log::error('SignupJourney markCompleted failed', ['error' => $e->getMessage()]);
        }
    }
}
