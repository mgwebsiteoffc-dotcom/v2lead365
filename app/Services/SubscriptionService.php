<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Writes rows in `subscriptions` for the plans in `subscription_plans`
 * (Super Admin → Plans). The table has no plan_id / amount_paid /
 * payment_reference columns — those belonged to the removed legacy `Plan`
 * model — so the paid amount and reference live in `razorpay_data`.
 */
class SubscriptionService
{
    /**
     * Start a plan (optionally as a trial) for the user's organisation.
     * Previous active/trialling rows are closed so only one is current.
     */
    public function createTrial(User $user, SubscriptionPlan $plan, int $trialDays = 14): ?Subscription
    {
        $organization = $user->organization ?? Organization::find($user->organization_id);
        if (! $organization) {
            return null;
        }

        $this->cancelExisting($user);

        $startsAt = Carbon::now();
        $endsAt = $trialDays > 0 ? $startsAt->copy()->addDays($trialDays) : $startsAt->copy()->addMonth();

        $subscription = Subscription::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'current_period_start' => $startsAt,
            'current_period_end' => $endsAt,
            'trial_ends_at' => $trialDays > 0 ? $endsAt : null,
            'ends_at' => $endsAt,
            'razorpay_data' => ['source' => 'trial', 'trial_days' => $trialDays],
        ]);

        $organization->forceFill([
            'plan' => $plan->plan_key,
            'plan_expires_at' => $plan->plan_key === 'free' ? null : $endsAt,
        ])->save();

        return $subscription;
    }

    /**
     * Put an organisation on the permanent "free" plan (e.g. right after
     * registration). Not a billing cycle — a long expiry so the workspace is
     * recognised as active indefinitely.
     */
    public function assignFreePlan(User $user): ?Subscription
    {
        $freePlan = SubscriptionPlan::where('plan_key', 'free')->first();

        if (! $freePlan) {
            return null;
        }

        $organization = $user->organization;

        if (! $organization) {
            return null;
        }

        // Already on a paid or trial plan → leave it alone.
        if ($organization->plan && $organization->plan !== 'free' && ($organization->plan_expires_at === null || $organization->plan_expires_at->isFuture())) {
            return $user->getActiveSubscription();
        }

        $this->cancelExisting($user);

        $subscription = Subscription::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'subscription_plan_id' => $freePlan->id,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'current_period_start' => Carbon::now(),
            'current_period_end' => Carbon::now()->addYears(100),
            'ends_at' => Carbon::now()->addYears(100),
            'razorpay_data' => ['source' => 'free_plan'],
        ]);

        $organization->forceFill(['plan' => 'free', 'plan_expires_at' => null])->save();

        return $subscription;
    }

    /** Activate a paid plan after a successful Razorpay payment. */
    public function subscribe(User $user, SubscriptionPlan $plan, string $billingCycle = 'monthly', ?string $paymentReference = null, ?float $amountPaid = null): ?Subscription
    {
        $organization = $user->organization;

        if (! $organization) {
            return null;
        }

        $this->cancelExisting($user);

        $cycle = $billingCycle === 'annual' ? 'addYear()' : 'addMonthNoOverflow()';
        $startsAt = Carbon::now();
        $endsAt = $startsAt->copy()->{$cycle}();

        $subscription = Subscription::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'billing_cycle' => $billingCycle === 'annual' ? 'annual' : 'monthly',
            'status' => 'active',
            'current_period_start' => $startsAt,
            'current_period_end' => $endsAt,
            'ends_at' => $endsAt,
            'razorpay_data' => array_filter([
                'source' => 'razorpay',
                'payment_reference' => $paymentReference,
                'amount_paid' => $amountPaid,
            ], fn ($v) => $v !== null),
        ]);

        $organization->forceFill([
            'plan' => $plan->plan_key,
            'plan_expires_at' => $endsAt,
        ])->save();

        return $subscription;
    }

    public function cancelExisting(User $user): void
    {
        Subscription::where('organization_id', $user->organization_id)
            ->whereIn('status', ['active', 'created', 'pending', 'authenticated'])
            ->update([
                'status' => 'cancelled',
                'cancelled_at' => Carbon::now(),
            ]);
    }

    public function isActive(User $user): bool
    {
        return (bool) $user->getActiveSubscription();
    }

    public function getCurrentPlan(User $user): ?SubscriptionPlan
    {
        return $user->getActiveSubscription()?->plan;
    }
}
