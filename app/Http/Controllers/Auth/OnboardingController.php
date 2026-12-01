<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\OnboardingRequest;
use App\Services\OrganizationSetupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function __construct(
        protected OrganizationSetupService $setupService
    ) {}

    /**
     * Show onboarding step 1 - Business Profile
     */
    public function index(): View|RedirectResponse
    {
        $user = auth()->user();

        // If already onboarded, redirect to dashboard
        if ($user->organization_id) {
            return redirect()->route('dashboard');
        }

        $industries = config('leadflow.industries');

        return view('auth.onboarding', compact('industries', 'user'));
    }

    /**
     * Process onboarding
     */
    public function store(OnboardingRequest $request): RedirectResponse
    {
        $user = auth()->user();

        // Update user name if provided
        if ($request->name && $user->name === 'User') {
            $user->update([
                'name' => $request->name,
                'email' => $request->email,
            ]);
        }

        // Create organization with pipeline
        $organization = $this->setupService->create(
            $request->validated(),
            $user
        );

        return redirect()->route('onboarding.complete')
            ->with('success', 'Business profile created!');
    }

    /**
     * Show completion step
     */
    public function complete(): View
    {
        $user = auth()->user();
        $organization = $user->organization;

        return view('auth.onboarding-complete', compact('organization'));
    }

    /**
     * Finish onboarding and go to dashboard
     */
    public function finish(): RedirectResponse
    {
        return redirect()->route('dashboard')
            ->with('success', '🎉 Welcome to Lead365! Your CRM is ready.');
    }
}