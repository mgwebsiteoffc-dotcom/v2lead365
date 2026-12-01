<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\SignupAutomation;
use App\Models\SignupAutomationLog;
use App\Models\SignupJourney;
use Illuminate\Support\Facades\Log;

/**
 * Platform-level onboarding drip. SuperAdmin defines rules (SignupAutomation)
 * bound to points in the trial signup journey; this service resolves the
 * template + params and sends via the platform Whatify account.
 *
 * Idempotency: one SignupAutomationLog row per (automation, journey|org) that
 * was actually sent/failed. The cron re-scans every ~10 min and skips anything
 * already logged.
 */
class SignupAutomationService
{
    public function __construct(protected WhatifyService $whatify) {}

    /**
     * Fast path for zero-delay rules, called synchronously from the trial flow.
     */
    public function fire(string $event, ?SignupJourney $journey = null, ?Organization $org = null): void
    {
        $automations = SignupAutomation::where('is_active', true)
            ->where('trigger_event', $event)
            ->where('delay_minutes', 0)
            ->get();

        foreach ($automations as $auto) {
            try {
                if ($journey && $this->alreadyLogged($auto, journeyId: $journey->id)) {
                    continue;
                }
                if ($org && !$journey && $this->alreadyLogged($auto, orgId: $org->id)) {
                    continue;
                }

                if ($journey) {
                    $this->sendForJourney($auto, $journey);
                } elseif ($org) {
                    $this->sendForOrg($auto, $org);
                }
            } catch (\Throwable $e) {
                Log::error('SignupAutomation fire failed', [
                    'event' => $event,
                    'automation_id' => $auto->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Cron entry point — scans for everything that is now due.
     */
    public function processDue(): void
    {
        foreach (SignupAutomation::where('is_active', true)->get() as $auto) {
            try {
                match ($auto->trigger_event) {
                    'signup_completed' => $this->processCompleted($auto),
                    'signup_abandoned' => $this->processAbandoned($auto),
                    'trial_ending' => $this->processTrialEnding($auto),
                    'trial_expired' => $this->processTrialExpired($auto),
                    default => null,
                };
            } catch (\Throwable $e) {
                Log::error('SignupAutomation processDue failed', [
                    'automation_id' => $auto->id,
                    'event' => $auto->trigger_event,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    protected function processCompleted(SignupAutomation $auto): void
    {
        $cutoff = now()->subMinutes($auto->delay_minutes);

        $journeys = SignupJourney::where('status', 'completed')
            ->whereNotNull('completed_at')
            ->where('completed_at', '<=', $cutoff)
            ->where('completed_at', '>=', now()->subDays(7))
            ->whereDoesntHave('automationLogs', fn ($q) => $q->where('signup_automation_id', $auto->id))
            ->get();

        foreach ($journeys as $journey) {
            $this->sendForJourney($auto, $journey);
        }
    }

    protected function processAbandoned(SignupAutomation $auto): void
    {
        $wait = $auto->abandon_after_hours ?: 5;
        $cutoff = now()->subHours($wait);

        $journeys = SignupJourney::whereIn('status', ['started', 'payment_pending', 'abandoned'])
            ->where('started_at', '>=', now()->subDays(7))
            ->where(function ($q) use ($cutoff) {
                $q->where('payment_at', '<=', $cutoff)
                    ->orWhere(function ($q2) use ($cutoff) {
                        $q2->whereNull('payment_at')->where('started_at', '<=', $cutoff);
                    });
            })
            ->whereDoesntHave('automationLogs', fn ($q) => $q->where('signup_automation_id', $auto->id))
            ->get();

        foreach ($journeys as $journey) {
            if (in_array($journey->status, ['started', 'payment_pending'], true)) {
                $journey->update(['status' => 'abandoned', 'abandoned_at' => now()]);
            }
            $this->sendForJourney($auto, $journey);
        }
    }

    protected function processTrialEnding(SignupAutomation $auto): void
    {
        $days = $auto->trial_days_before ?: 3;

        $orgs = Organization::whereNotNull('plan_expires_at')
            ->whereBetween('plan_expires_at', [now(), now()->addDays($days)])
            ->get();

        foreach ($orgs as $org) {
            if ($this->alreadyLogged($auto, orgId: $org->id)) {
                continue;
            }
            $this->sendForOrg($auto, $org);
        }
    }

    protected function processTrialExpired(SignupAutomation $auto): void
    {
        $orgs = Organization::whereNotNull('plan_expires_at')
            ->whereBetween('plan_expires_at', [now()->subDays(3), now()])
            ->get();

        foreach ($orgs as $org) {
            if ($this->alreadyLogged($auto, orgId: $org->id)) {
                continue;
            }
            $this->sendForOrg($auto, $org);
        }
    }

    protected function sendForJourney(SignupAutomation $auto, SignupJourney $journey): void
    {
        $this->dispatchSend($auto, [
            'name' => $journey->name,
            'phone' => $journey->phone,
            'business_name' => $journey->business_name,
            'industry' => $journey->industry,
            'plan' => 'trial',
            'trial_ends_at' => $journey->trial_ends_at,
        ], journey: $journey, org: $journey->organization);
    }

    protected function sendForOrg(SignupAutomation $auto, Organization $org): void
    {
        $admin = $org->users()->where('role', 'admin')->orderBy('id')->first();

        $this->dispatchSend($auto, [
            'name' => $admin?->name ?? $org->name,
            'phone' => $admin?->phone ?? $org->phone,
            'business_name' => $org->name,
            'industry' => $org->industry ?? null,
            'plan' => $org->plan,
            'trial_ends_at' => $org->plan_expires_at,
        ], journey: null, org: $org);
    }

    protected function dispatchSend(SignupAutomation $auto, array $subject, ?SignupJourney $journey, ?Organization $org): void
    {
        $phone = $this->normalizePhone((string) ($subject['phone'] ?? ''));
        if (!$phone) {
            return;
        }

        if (!$this->conditionsPass($auto, $subject)) {
            return; // cheaply re-evaluated on the next run
        }

        $apiKey = config('leadflow.whatsapp.whatify_api_key');
        if (!$apiKey) {
            Log::warning('SignupAutomation: platform Whatify API key not configured.');
            return;
        }

        $params = array_values(array_map(
            fn ($param) => $this->resolvePlaceholders((string) $param, $subject),
            $auto->body_params ?? []
        ));

        $result = $this->whatify->sendTemplate($apiKey, $phone, $auto->template_name, $params);

        SignupAutomationLog::create([
            'signup_automation_id' => $auto->id,
            'signup_journey_id' => $journey?->id,
            'organization_id' => $org?->id,
            'phone' => $phone,
            'template_name' => $auto->template_name,
            'status' => $result['success'] ? 'sent' : 'failed',
            'response' => $result['success'] ? ($result['data'] ?? null) : ['message' => $result['message']],
            'created_at' => now(),
        ]);

        if ($result['success']) {
            $auto->update([
                'send_count' => $auto->send_count + 1,
                'last_sent_at' => now(),
            ]);
        }
    }

    protected function alreadyLogged(SignupAutomation $auto, ?int $journeyId = null, ?int $orgId = null): bool
    {
        $query = SignupAutomationLog::where('signup_automation_id', $auto->id);

        if ($journeyId) {
            $query->where('signup_journey_id', $journeyId);
        }
        if ($orgId) {
            $query->where('organization_id', $orgId);
        }

        return $query->exists();
    }

    protected function conditionsPass(SignupAutomation $auto, array $subject): bool
    {
        foreach ($auto->conditions ?? [] as $condition) {
            $field = $condition['field'] ?? null;
            $operator = $condition['operator'] ?? 'equals';
            $value = $condition['value'] ?? '';
            $actual = $field ? ($subject[$field] ?? null) : null;

            $pass = match ($operator) {
                'equals' => (string) $actual === (string) $value,
                'not_equals' => (string) $actual !== (string) $value,
                'contains' => $value !== '' && str_contains((string) $actual, (string) $value),
                default => true,
            };

            if (!$pass) {
                return false;
            }
        }

        return true;
    }

    protected function resolvePlaceholders(string $text, array $subject): string
    {
        $name = trim((string) ($subject['name'] ?? ''));
        $firstName = $name !== '' ? explode(' ', $name)[0] : '';

        $trialEndsAt = $subject['trial_ends_at'] ?? null;
        $trialDays = $trialEndsAt ? max(0, (int) round(now()->diffInDays($trialEndsAt, false))) : '';

        $industryKey = $subject['industry'] ?? '';
        $industryLabel = config('leadflow.industries')[$industryKey] ?? $industryKey ?? '';

        return strtr($text, [
            '{{name}}' => $name,
            '{{first_name}}' => $firstName,
            '{{business_name}}' => (string) ($subject['business_name'] ?? ''),
            '{{industry}}' => (string) $industryLabel,
            '{{plan}}' => (string) ($subject['plan'] ?? ''),
            '{{trial_days}}' => (string) $trialDays,
            '{{trial_price}}' => (string) (($tp = \App\Models\SubscriptionPlan::trialPlan()) ? rtrim(rtrim(number_format((float) $tp->trial_price, 2, '.', ''), '0'), '.') : config('leadflow.signup_automation.trial_price', 99)),
            '{{signup_link}}' => route('website.trial'),
            '{{login_link}}' => url('/login'),
            '{{company}}' => (string) config('leadflow.signup_automation.from_name', 'Lead365'),
        ]);
    }

    protected function normalizePhone(string $phone): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);

        if (strlen($digits) < 10) {
            return null;
        }
        if (strlen($digits) === 10) {
            return '91' . $digits;
        }

        return $digits;
    }
}
