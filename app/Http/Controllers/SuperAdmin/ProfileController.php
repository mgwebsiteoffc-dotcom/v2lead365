<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SystemLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('super-admin.profile.edit', ['admin' => Auth::guard('super_admin')->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $admin = Auth::guard('super_admin')->user();

        $data = $request->validate([
            'name' => 'required|string|min:2|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('super_admins', 'email')->ignore($admin->id)],
            'current_password' => 'required|string',
        ]);

        if (!Hash::check($data['current_password'], $admin->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $emailChanged = strtolower($data['email']) !== strtolower($admin->email);

        $admin->update(['name' => $data['name'], 'email' => $data['email']]);

        SystemLog::log('profile_update', $emailChanged ? 'Super Admin updated profile and email' : 'Super Admin updated profile', $admin->id);

        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $admin = Auth::guard('super_admin')->user();

        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($request->current_password, $admin->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        // 'hashed' cast on the model hashes this.
        $admin->update(['password' => $request->password]);

        SystemLog::log('password_change', 'Super Admin changed password', $admin->id);

        return back()->with('success', 'Password updated.');
    }
}
