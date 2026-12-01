<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SuperAdminAuth
{
    public function handle(Request $request, Closure $next, string $role = 'viewer'): Response
    {
        // Check if super admin is logged in
        if (!Auth::guard('super_admin')->check()) {
            return redirect()->route('super.login');
        }

        $admin = Auth::guard('super_admin')->user();

        if (!$admin || !$admin->is_active) {
            Auth::guard('super_admin')->logout();
            return redirect()->route('super.login')
                ->withErrors(['email' => 'Your account has been deactivated.']);
        }

        // Role check
        $hasRole = match ($role) {
            'super_admin' => $admin->isSuperAdmin(),
            'support' => $admin->isSupport(),
            'viewer' => true,
            default => true,
        };

        if (!$hasRole) {
            abort(403, 'Insufficient permissions.');
        }

        // Share with views
        view()->share('superAdmin', $admin);

        return $next($request);
    }
}