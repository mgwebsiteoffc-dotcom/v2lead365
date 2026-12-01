<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\SystemLog;
use App\Services\SuperAdminService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected SuperAdminService $adminService
    ) {}

    public function index(): View
    {
        $stats = $this->adminService->getPlatformStats();
        $growth = $this->adminService->getGrowthData(30);
        $topOrgs = $this->adminService->getTopOrganizations(10);
        $recentActivities = $this->adminService->getRecentActivities(15);

        $openTickets = SupportTicket::where('status', 'open')->count();
        $recentLogs = SystemLog::with('admin')->latest()->take(10)->get();

        return view('super-admin.dashboard', compact(
            'stats', 'growth', 'topOrgs', 'recentActivities', 'openTickets', 'recentLogs'
        ));
    }
}