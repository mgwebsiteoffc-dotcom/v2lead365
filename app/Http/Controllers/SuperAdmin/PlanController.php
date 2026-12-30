<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SystemLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        $plans = SubscriptionPlan::orderBy('sort_order')->orderBy('id')->get();

        $orgCounts = Organization::selectRaw('plan, count(*) as total')->groupBy('plan')->pluck('total', 'plan');

        return view('super-admin.plans.index', [
            'plans' => $plans,
            'orgCounts' => $orgCounts,
            'catalog' => config('leadflow.plan_integrations'),
            'addonCatalog' => \App\Support\AddonCatalog::all(false),
        ]);
    }

    public function create(): View
    {
        return view('super-admin.plans.create', [
            'plan' => null,
            'catalog' => config('leadflow.plan_integrations'),
            'addonCatalog' => \App\Support\AddonCatalog::all(false),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $plan = SubscriptionPlan::create($data);
        $this->enforceSingleTrial($plan);

        $this->log('plan_created', "Plan '{$plan->name}' created", $plan, null, $data);

        return redirect()->route('super.plans.index')->with('success', "Plan '{$plan->name}' created.");
    }

    public function edit(SubscriptionPlan $plan): View
    {
        return view('super-admin.plans.edit', [
            'plan' => $plan,
            'catalog' => config('leadflow.plan_integrations'),
            'orgCount' => Organization::where('plan', $plan->plan_key)->count(),
            'addonCatalog' => \App\Support\AddonCatalog::all(false),
        ]);
    }

    public function update(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $data = $this->validated($request, $plan);
        $old = $plan->only(array_keys($data));

        // Organizations store the plan_key, so renaming it would orphan them.
        if ($plan->plan_key !== $data['plan_key'] && Organization::where('plan', $plan->plan_key)->exists()) {
            return back()->withInput()->withErrors(['plan_key' => 'Plan key cannot be changed while organizations are on this plan.']);
        }

        $plan->update($data);
        $this->enforceSingleTrial($plan);

        $this->log('plan_updated', "Plan '{$plan->name}' updated", $plan, $old, $data);

        return redirect()->route('super.plans.index')->with('success', "Plan '{$plan->name}' updated.");
    }

    public function toggle(SubscriptionPlan $plan): RedirectResponse
    {
        $plan->update(['is_active' => !$plan->is_active]);

        $this->log('plan_toggled', "Plan '{$plan->name}' " . ($plan->is_active ? 'activated' : 'hidden'), $plan);

        return back()->with('success', "Plan '{$plan->name}' " . ($plan->is_active ? 'is now visible to customers.' : 'is hidden from customers.'));
    }

    public function destroy(SubscriptionPlan $plan): RedirectResponse
    {
        if (Organization::where('plan', $plan->plan_key)->exists() || Subscription::where('subscription_plan_id', $plan->id)->exists()) {
            return back()->with('error', 'This plan is in use by organizations or subscriptions. Hide it instead of deleting it.');
        }

        $name = $plan->name;
        $plan->delete();

        $this->log('plan_deleted', "Plan '{$name}' deleted", $plan);

        return redirect()->route('super.plans.index')->with('success', "Plan '{$name}' deleted.");
    }

    /**
     * Only one plan runs the website trial at a time: enabling it here turns it off elsewhere.
     */
    protected function enforceSingleTrial(SubscriptionPlan $plan): void
    {
        if ($plan->trial_enabled) {
            SubscriptionPlan::where('id', '!=', $plan->id)->where('trial_enabled', true)->update(['trial_enabled' => false]);
        }
    }

    public function toggleTrial(SubscriptionPlan $plan): RedirectResponse
    {
        if (!$plan->trial_enabled && (!$plan->trial_price || !$plan->trial_days)) {
            return back()->with('error', 'Set a trial price and trial days on this plan first (Edit).');
        }

        $plan->update(['trial_enabled' => !$plan->trial_enabled]);
        $this->enforceSingleTrial($plan);

        $this->log('plan_trial_toggled', "Trial for '{$plan->name}' " . ($plan->trial_enabled ? 'enabled' : 'disabled'), $plan);

        return back()->with('success', $plan->trial_enabled
            ? "Trial enabled on '{$plan->name}' ({$plan->trial_price_label} for {$plan->trial_days} days). Any other trial was turned off."
            : 'Trial offer turned off. The website will no longer offer a paid trial.');
    }

    protected function validated(Request $request, ?SubscriptionPlan $plan = null): array
    {
        $catalogKeys = array_keys(config('leadflow.plan_integrations', []));

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => ['required', 'alpha_dash', 'max:100', Rule::unique('subscription_plans', 'slug')->ignore($plan?->id)],
            'plan_key' => ['required', 'alpha_dash', 'max:50', Rule::unique('subscription_plans', 'plan_key')->ignore($plan?->id)],
            'description' => 'nullable|string|max:500',
            'monthly_price' => 'required|numeric|min:0',
            'annual_price' => 'required|numeric|min:0',
            'leads_limit' => 'required|integer|min:-1',
            'users_limit' => 'required|integer|min:-1',
            'forms_limit' => 'required|integer|min:-1',
            'widgets_limit' => 'required|integer|min:-1',
            'meta_pages_limit' => 'required|integer|min:-1',
            'integrations' => 'nullable|array',
            'integrations.*' => [Rule::in($catalogKeys)],
            'addons' => 'nullable|array',
            'addons.*' => ['string', Rule::in(array_keys(\App\Support\AddonCatalog::all(false)))],
            'razorpay_monthly_plan_id' => 'nullable|string|max:100',
            'razorpay_annual_plan_id' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
            'trial_enabled' => 'nullable|boolean',
            'trial_price' => 'nullable|required_if:trial_enabled,1|numeric|min:1',
            'trial_days' => 'nullable|required_if:trial_enabled,1|integer|min:1|max:365',
        ]);

        // An unticked list means "no integrations", not "unrestricted" (NULL).
        $validated['integrations'] = array_values($validated['integrations'] ?? []);
        $validated['addons'] = array_values(array_unique($validated['addons'] ?? []));
        $validated['is_active'] = $request->boolean('is_active');
        $validated['trial_enabled'] = $request->boolean('trial_enabled');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        return $validated;
    }

    protected function log(string $action, string $description, SubscriptionPlan $plan, ?array $old = null, ?array $new = null): void
    {
        SystemLog::log($action, $description, Auth::guard('super_admin')->id(), array_filter([
            'model_type' => 'SubscriptionPlan',
            'model_id' => $plan->id,
            'old_values' => $old,
            'new_values' => $new,
        ], fn ($v) => $v !== null));
    }
}
