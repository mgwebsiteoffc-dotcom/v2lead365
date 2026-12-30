<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\SubscriptionPlan;
use App\Models\Team;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

/**
 * Post-signup wizard: 1 business profile → 2 industry → 3 plan → 4 WhatsApp (optional).
 * The workspace (Organisation) is created at registration; these steps fill it in.
 */
class OnboardingController extends Controller
{
    public function __construct(protected SubscriptionService $subscriptionService) {}

    public function index()
    {
        $user = auth()->user();

        if ($user->is_onboarded) {
            return redirect()->route('dashboard');
        }

        // A workspace is required for every step; create one if an older account has none.
        if (! $user->organization_id) {
            app(\App\Services\OrganizationSetupService::class)->create([
                'business_name' => trim($user->name) . "'s workspace",
                'industry' => 'other',
                'email' => $user->email,
                'phone' => $user->phone,
            ], $user);
            $this->subscriptionService->assignFreePlan($user->refresh());
        }

        return match ((int) $user->onboarding_step) {
            0 => $this->stepBusinessProfile(),
            1 => $this->stepIndustry(),
            2 => $this->stepPlan(),
            3 => $this->stepWhatsApp(),
            default => redirect()->route('dashboard'),
        };
    }

    // Step 1: Business Profile
    protected function stepBusinessProfile()
    {
        return view('onboarding.business-profile');
    }

    public function saveBusinessProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'display_name' => 'nullable|string|max:255',
            'website' => 'nullable|url',
            'business_size' => 'required|in:1-10,11-50,51-200,201-500,500+',
            'logo' => 'nullable|image|max:2048',
        ]);

        $user = auth()->user();

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('logos', 'public');
        }

        Business::updateOrCreate(
            ['user_id' => $user->id],
            array_merge($validated, ['industry' => 'other'])
        );

        Team::firstOrCreate(
            ['user_id' => $user->id],
            ['name' => $validated['company_name'] . ' Team']
        );

        // The organisation is what the rest of the app keys on — keep its name and logo in step.
        $settings = is_array($user->organization?->settings) ? $user->organization->settings : [];
        if (! empty($validated['logo'])) {
            $settings['logo'] = $validated['logo'];
        }
        $user->organization?->forceFill([
            'name' => $validated['display_name'] ?: $validated['company_name'],
            'website' => $validated['website'] ?? null,
            'settings' => $settings,
        ])->save();

        $user->update(['onboarding_step' => 1]);

        return redirect()->route('onboarding.index');
    }

    // Step 2: Industry Selection
    protected function stepIndustry()
    {
        $industries = (array) config('leadflow.industries', []);

        return view('onboarding.industry', [
            'industries' => $industries,
            'current' => auth()->user()->organization?->industry,
        ]);
    }

    public function saveIndustry(Request $request): RedirectResponse
    {
        $industries = (array) config('leadflow.industries', []);
        $validated = $request->validate([
            'industry' => ['required', 'string', 'in:' . implode(',', array_keys($industries))],
        ]);

        $user = auth()->user();

        $user->business?->update(['industry' => $validated['industry']]);

        if ($user->organization) {
            $user->organization->forceFill(['industry' => $validated['industry']])->save();
            // Industry pipeline template replaces the default stages while the workspace is still empty.
            \App\Models\PipelineStage::where('organization_id', $user->organization_id)->whereDoesntHave('leads')->delete();
            app(\App\Services\OrganizationSetupService::class)->createPipelineStages($user->organization, $validated['industry']);
        }

        $user->update(['onboarding_step' => 2]);

        return redirect()->route('onboarding.index');
    }

    // Step 3: Plan Selection
    protected function stepPlan()
    {
        $plans = SubscriptionPlan::where('is_active', true)->where('plan_key', '!=', 'free')->orderBy('sort_order')->get();
        $current = auth()->user()->organization?->planModel();

        return view('onboarding.plan', compact('plans', 'current'));
    }

    public function savePlan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
        ]);

        $user = auth()->user();
        $plan = SubscriptionPlan::findOrFail($validated['plan_id']);

        // Plans with a trial start as a trial now; others are selected now and paid for from Billing.
        $this->subscriptionService->createTrial($user, $plan, $plan->trial_enabled ? (int) $plan->trial_days : 0);

        $user->update(['onboarding_step' => 3]);

        return redirect()->route('onboarding.index');
    }

    /** Keep the free plan and move on (offered next to the paid plans). */
    public function skipPlan(): RedirectResponse
    {
        auth()->user()->update(['onboarding_step' => 3]);

        return redirect()->route('onboarding.index');
    }

    // Step 4: WhatsApp Connection (optional, can skip)
    protected function stepWhatsApp()
    {
        return view('onboarding.whatsapp');
    }

    public function skipWhatsApp(): RedirectResponse
    {
        return $this->finish();
    }

    public function completeOnboarding(): RedirectResponse
    {
        return $this->finish();
    }

    /** "finish" and the legacy "store" endpoints simply complete the wizard. */
    public function finish(): RedirectResponse
    {
        auth()->user()->update([
            'is_onboarded' => true,
            'onboarding_step' => 4,
            'status' => 'active',
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Your workspace is ready. Start by adding your first lead.');
    }
}
