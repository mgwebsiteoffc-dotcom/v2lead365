<?php

namespace App\Http\Controllers;

use App\Models\FollowUp;
use App\Services\LeadService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected LeadService $leadService
    ) {}

    public function index(): View
    {
        $orgId = $this->organizationId();
        $userId = auth()->id();

        $stats = $this->leadService->getDashboardStats($orgId, auth()->user());

        // Today's follow-ups for current user
        $todayFollowUps = FollowUp::where('organization_id', $orgId)
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->whereDate('scheduled_at', today())
            ->with('lead')
            ->orderBy('scheduled_at')
            ->take(10)
            ->get();

        // Overdue follow-ups
        $overdueFollowUps = FollowUp::where('organization_id', $orgId)
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->where('scheduled_at', '<', now())
            ->with('lead')
            ->orderBy('scheduled_at')
            ->take(10)
            ->get();

        // Prompt admins/managers to connect Facebook Pages until at least one is connected
        $user = auth()->user();
        $showMetaConnect = $user->isManager()
            && $user->organization?->hasIntegration('meta')
            && !\App\Models\MetaIntegration::where('organization_id', $user->organization_id)
                ->where('is_active', true)
                ->exists();

        return view('dashboard', compact('stats', 'todayFollowUps', 'overdueFollowUps', 'showMetaConnect'));
    }
}