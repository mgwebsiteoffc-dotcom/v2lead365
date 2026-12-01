<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user && !$user->is_active) {
            Log::info('EnsureOrganizationActive: user deactivated, logging out user ' . $user->id);
            auth()->logout();

            return redirect()->route('login')
                ->withErrors(['organization' => 'This account has been deactivated. Please contact support.']);
        }

        if ($user && $user->organization) {
            Log::debug('EnsureOrganizationActive: checking organization for user ' . $user->id, [
                'org_id' => $user->organization->id,
                'plan' => $user->organization->plan,
                'plan_expires_at' => optional($user->organization->plan_expires_at)->toDateTimeString(),
                'is_active_flag' => $user->organization->is_active,
            ]);

            if (!$user->organization->is_active) {
                Log::info('EnsureOrganizationActive: organization deactivated, logging out user ' . $user->id);
                auth()->logout();

                return redirect()->route('login')
                    ->withErrors(['organization' => 'Your organization has been deactivated. Please contact support.']);
            }

            // Agents can't reach billing (admin-only), so they get a locked
            // "plan expired" page with just a logout button.
            if ($user->organization->isPlanActive() && $request->routeIs('plan.expired')) {
                return redirect()->route('dashboard');
            }

            if (!$user->organization->isPlanActive() && !$user->isAdmin()) {
                return $request->routeIs('plan.expired', 'logout')
                    ? $next($request)
                    : redirect()->route('plan.expired');
            }

            if (!$user->organization->isPlanActive() && !$this->isBillingRoute($request)) {
                Log::info('EnsureOrganizationActive: plan inactive for org ' . $user->organization->id . ', redirecting to billing.');

                return redirect()->route('billing.index')
                    ->with('warning', 'Your trial or subscription has ended. Please choose a plan to continue using Lead365.');
            }
        } else {
            Log::debug('EnsureOrganizationActive: no user or organization found on request', [
                'has_user' => (bool) $user,
                'has_org' => (bool) ($user?->organization ?? null),
                'route' => optional($request->route())->getName(),
            ]);
        }

        return $next($request);
    }

    protected function isBillingRoute(Request $request): bool
    {
        return $request->routeIs('billing.*') || $request->routeIs('settings.billing') || $request->routeIs('logout');
    }
}