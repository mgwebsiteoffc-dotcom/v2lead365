<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SuperAdmin;
use App\Models\SystemLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        // If already logged in as super admin, redirect to dashboard
        if (Auth::guard('super_admin')->check()) {
            return redirect()->route('super.dashboard');
        }

        return view('super-admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $throttleKey = 'super-admin-login:' . strtolower($request->email) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => 'Too many login attempts. Please try again in ' . ceil($seconds / 60) . ' minute(s).',
            ])->onlyInput('email');
        }

        $admin = SuperAdmin::where('email', $request->email)->first();

        if (!$admin || !Hash::check($request->password, $admin->password)) {
            RateLimiter::hit($throttleKey, 300);

            return back()->withErrors(['email' => 'Invalid credentials.'])->withInput();
        }

        RateLimiter::clear($throttleKey);

        if (!$admin->is_active) {
            return back()->withErrors(['email' => 'Account deactivated.'])->withInput();
        }

        // Login with super_admin guard
        Auth::guard('super_admin')->login($admin, $request->boolean('remember'));

        $admin->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        SystemLog::log('login', 'Super Admin logged in', $admin->id);

        return redirect()->route('super.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $adminId = Auth::guard('super_admin')->id();

        if ($adminId) {
            SystemLog::log('logout', 'Super Admin logged out', $adminId);
        }

        Auth::guard('super_admin')->logout();

        // Only invalidate super admin session data, not everything
        $request->session()->forget('super_admin');
        $request->session()->regenerateToken();

        return redirect()->route('super.login');
    }
}