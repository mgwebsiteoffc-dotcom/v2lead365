<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SuperAdminService
{
    /**
     * Get platform-wide stats
     */
    public function getPlatformStats(): array
    {
        return [
            'organizations' => [
                'total' => Organization::count(),
                'active' => Organization::where('is_active', true)->count(),
                'today' => Organization::whereDate('created_at', today())->count(),
                'this_week' => Organization::where('created_at', '>=', now()->startOfWeek())->count(),
                'this_month' => Organization::where('created_at', '>=', now()->startOfMonth())->count(),
            ],
            'users' => [
                'total' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'today' => User::whereDate('created_at', today())->count(),
            ],
            'leads' => [
                'total' => Lead::count(),
                'today' => Lead::whereDate('created_at', today())->count(),
                'this_week' => Lead::where('created_at', '>=', now()->startOfWeek())->count(),
                'this_month' => Lead::where('created_at', '>=', now()->startOfMonth())->count(),
            ],
            'revenue' => [
                'total' => Payment::where('status', 'captured')->sum('amount'),
                'this_month' => Payment::where('status', 'captured')
                    ->where('created_at', '>=', now()->startOfMonth())->sum('amount'),
                'last_month' => Payment::where('status', 'captured')
                    ->whereBetween('created_at', [
                        now()->subMonth()->startOfMonth(),
                        now()->subMonth()->endOfMonth()
                    ])->sum('amount'),
                'mrr' => $this->calculateMRR(),
            ],
            'plans' => [
                'free' => Organization::where('plan', 'free')->count(),
                'starter' => Organization::where('plan', 'starter')->count(),
                'pro' => Organization::where('plan', 'pro')->count(),
                'business' => Organization::where('plan', 'business')->count(),
            ],
            'subscriptions' => [
                'active' => Subscription::where('status', 'active')->count(),
                'cancelled' => Subscription::where('status', 'cancelled')
                    ->where('cancelled_at', '>=', now()->startOfMonth())->count(),
                'churn_rate' => $this->calculateChurnRate(),
            ],
        ];
    }

    /**
     * Calculate MRR (Monthly Recurring Revenue)
     */
    protected function calculateMRR(): float
    {
        $monthlySubs = Subscription::where('status', 'active')
            ->where('billing_cycle', 'monthly')
            ->with('plan')
            ->get()
            ->sum(fn($s) => $s->plan?->monthly_price ?? 0);

        $annualSubs = Subscription::where('status', 'active')
            ->where('billing_cycle', 'annual')
            ->with('plan')
            ->get()
            ->sum(fn($s) => ($s->plan?->annual_price ?? 0) / 12);

        return round($monthlySubs + $annualSubs, 2);
    }

    /**
     * Calculate churn rate
     */
    protected function calculateChurnRate(): float
    {
        $startActive = Subscription::where('status', 'active')
            ->where('created_at', '<', now()->startOfMonth())
            ->count();

        $cancelled = Subscription::where('status', 'cancelled')
            ->where('cancelled_at', '>=', now()->startOfMonth())
            ->count();

        return $startActive > 0 ? round(($cancelled / $startActive) * 100, 2) : 0;
    }

    /**
     * Get growth chart data (last 30 days)
     */
    public function getGrowthData(int $days = 30): array
    {
        $orgGrowth = Organization::where('created_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();

        $leadGrowth = Lead::where('created_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();

        $revenueGrowth = Payment::where('status', 'captured')
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(created_at) as date, SUM(amount) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('total', 'date')
            ->toArray();

        return [
            'organizations' => $orgGrowth,
            'leads' => $leadGrowth,
            'revenue' => $revenueGrowth,
        ];
    }

    /**
     * Get top organizations by lead count
     */
    public function getTopOrganizations(int $limit = 10): \Illuminate\Database\Eloquent\Collection
    {
        return Organization::withCount(['leads', 'users'])
            ->orderByDesc('leads_count')
            ->take($limit)
            ->get();
    }

    /**
     * Get recent activities
     */
    public function getRecentActivities(int $limit = 20): array
    {
        $recentOrgs = Organization::latest()->take(5)->get()
            ->map(fn($o) => ['type' => 'org_created', 'data' => $o, 'time' => $o->created_at]);

        $recentPayments = Payment::where('status', 'captured')->latest()->take(5)
            ->with('organization')
            ->get()
            ->map(fn($p) => ['type' => 'payment', 'data' => $p, 'time' => $p->created_at]);

        $recentSubs = Subscription::latest()->take(5)
            ->with(['organization', 'plan'])
            ->get()
            ->map(fn($s) => ['type' => 'subscription', 'data' => $s, 'time' => $s->created_at]);

        return $recentOrgs->concat($recentPayments)->concat($recentSubs)
            ->sortByDesc('time')
            ->take($limit)
            ->values()
            ->toArray();
    }
}