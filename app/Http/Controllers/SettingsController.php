<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\PipelineStage;
use App\Models\User;
use App\Services\IndustryService;
use App\Services\OrganizationSetupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Settings overview/business profile
     */
    public function index(): View
    {
        $organization = $this->organization();
        $user = auth()->user();
        $industries = config('leadflow.industries');
        $plans = config('leadflow.plans');
        $currentPlan = $plans[$organization->plan] ?? $plans['free'];

        return view('settings.index', compact('organization', 'user', 'industries', 'plans', 'currentPlan'));
    }

    /**
     * Update business profile
     */
    public function updateBusiness(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|min:2',
            'industry' => 'required|string|in:' . implode(',', array_keys(config('leadflow.industries'))),
            'phone' => 'nullable|string|max:15',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'gstin' => 'nullable|string|max:20',
        ]);

        $this->organization()->update($request->only([
            'name', 'industry', 'phone', 'email', 'website', 'city', 'state', 'gstin'
        ]));

        return back()->with('success', 'Business profile updated.');
    }

    /**
     * Update personal profile
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $request->validate([
            'name' => 'required|string|max:255|min:2',
            'email' => 'nullable|email|max:255|unique:users,email,' . $user->id,
            'avatar' => 'nullable|image|max:2048',
        ]);

        $data = $request->only(['name', 'email']);

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $data['avatar'] = $path;
        }

        $user->update($data);

        return back()->with('success', 'Profile updated.');
    }

    /**
     * Update password
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $request->validate([
            'current_password' => $user->password ? 'required' : 'sometimes',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($user->password && !Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Password updated.');
    }

    /**
     * Update notification preferences
     */
    public function updateNotifications(Request $request): RedirectResponse
    {
        $request->validate([
            'notify_new_lead' => 'boolean',
            'notify_follow_up' => 'boolean',
            'notify_lead_assigned' => 'boolean',
            'notify_email' => 'boolean',
        ]);

        auth()->user()->update([
            'notification_preferences' => [
                'new_lead' => $request->boolean('notify_new_lead'),
                'follow_up' => $request->boolean('notify_follow_up'),
                'lead_assigned' => $request->boolean('notify_lead_assigned'),
                'email_notifications' => $request->boolean('notify_email'),
            ],
        ]);

        return back()->with('success', 'Notification preferences updated.');
    }

    /**
     * Module access per team member (Settings → Team access).
     */
    public function access(): View
    {
        $organization = $this->organization();
        $members = User::where('organization_id', $organization->id)
            ->orderByRaw("FIELD(role, 'admin', 'manager', 'agent')")
            ->get();
        // Grouped exactly like the sidebar (config('leadflow.menu_groups')) so the matrix reads the same way.
        $modules = [];
        foreach ((array) config('leadflow.menu_groups', []) as $group) {
            foreach ($group['modules'] ?? [] as $key) {
                $module = config("leadflow.modules.{$key}");
                if (is_array($module) && ($module['status'] ?? 'live') === 'live' && \App\Support\PlatformModules::isEnabled((string) $key)) {
                    $modules[$group['label']][$key] = $module;
                }
            }
        }

        return view('settings.access', compact('organization', 'members', 'modules'));
    }

    public function updateAccess(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'access' => ['nullable', 'array'],
            'access.*' => ['nullable', 'array'],
            'access.*.*' => ['nullable', 'string'],
        ]);

        $allowed = array_keys(array_filter((array) config('leadflow.modules', []), fn ($module) => is_array($module) && ($module['status'] ?? 'live') === 'live'));
        $organizationId = $this->organization()->id;

        // The matrix is the source of truth: what is ticked for a member is exactly what they get
        // (a member with nothing ticked gets an empty list, not their previous access).
        $posted = (array) ($data['access'] ?? []);

        $members = User::where('organization_id', $organizationId)->where('role', '!=', 'admin')->get();

        foreach ($members as $member) {
            $selected = array_keys((array) ($posted[$member->id] ?? []));
            $member->update(['module_access' => array_values(array_intersect($allowed, $selected))]);
        }

        return back()->with('success', 'Team access saved. Each member now sees only the modules you selected.');
    }

    /** Business fields: the lead fields this organisation fills in (industry preset + own fields) and its wording. */
    public function fields(): View
    {
        $organization = $this->organization();
        $industries = app(IndustryService::class);

        return view('settings.fields', [
            'organization' => $organization,
            'fields' => $industries->leadFields($organization),
            'preset' => $industries->presetLeadFields($organization),
            'isPreset' => $industries->leadFields($organization) == $industries->presetLeadFields($organization),
            'types' => IndustryService::FIELD_TYPES,
            'industryLabel' => $industries->industryLabel($organization),
            'industries' => config('leadflow.industries'),
            'vocabulary' => $industries->vocabulary($organization),
        ]);
    }

    public function updateFields(Request $request): RedirectResponse
    {
        $organization = $this->organization();
        $industries = app(IndustryService::class);

        $fields = [];
        $rows = $request->input('fields', []);

        if (is_array($rows)) {
            uasort($rows, fn ($a, $b) => (int) ($a['_order'] ?? 0) <=> (int) ($b['_order'] ?? 0));

            foreach ($rows as $row) {
                if (is_array($row)) {
                    $fields[] = [
                        'key' => $row['key'] ?? null,
                        'label' => $row['label'] ?? '',
                        'type' => $row['type'] ?? 'text',
                        'options' => isset($row['options']) && is_string($row['options']) ? preg_split('/\s*,\s*/', trim($row['options']), -1, PREG_SPLIT_NO_EMPTY) : [],
                        'required' => ! empty($row['required']),
                        'core' => ! empty($row['core']),
                    ];
                }
            }
        }

        // Core fields (phone / email / city) can be renamed or reordered but never lost.
        $core = [];
        foreach ($industries->presetLeadFields($organization) as $field) {
            if (! empty($field['core'])) {
                $core[$field['key']] = $field;
            }
        }

        $fields = array_values(array_filter($industries->normaliseFields($fields), fn ($f) => ! empty($f['core']) || trim($f['label']) !== ''));

        foreach ($core as $key => $field) {
            if (! in_array($key, array_column($fields, 'key'), true)) {
                $fields[] = $field;
            }
        }

        $industries->saveLeadFields($organization, $fields);

        return back()->with('success', count($fields) . ' lead fields saved. New leads and the lead form now use these fields.');
    }

    public function resetFields(): RedirectResponse
    {
        $organization = $this->organization();
        app(IndustryService::class)->resetLeadFields($organization);

        return back()->with('success', 'Lead fields reset to the ' . app(IndustryService::class)->industryLabel($organization) . ' preset.');
    }

    /** Wording: what the business calls a booking and the upfront payment. */
    public function updateVocabulary(Request $request): RedirectResponse
    {
        $request->validate([
            'booking' => 'required|string|max:40',
            'payment' => 'required|string|max:40',
            'customer' => 'nullable|string|max:40',
        ]);

        app(IndustryService::class)->saveVocabulary($this->organization(), [
            'booking' => $request->input('booking'),
            'payment' => $request->input('payment'),
            'payment_long' => $request->input('payment'),
            'customer' => $request->input('customer') ?: null,
        ]);

        return back()->with('success', 'Wording saved. Bookings, WhatsApp messages and reminders now say “' . $request->input('booking') . '” and “' . $request->input('payment') . '”.');
    }

    /**
     * Show team management page
     */
    public function team(): View
    {
        $organization = $this->organization();
        $members = User::where('organization_id', $organization->id)
            ->withCount('leads')
            ->orderByRaw("FIELD(role, 'admin', 'manager', 'agent')")
            ->get();

        $planLimits = $organization->getPlanLimits();
        $canAddMore = $organization->canAddUser();

        return view('settings.team', compact('organization', 'members', 'planLimits', 'canAddMore'));
    }

    /**
     * Invite team member
     */
    public function inviteMember(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|min:2',
            'phone' => 'required|string|max:15|unique:users,phone',
            'email' => 'nullable|email|max:255|unique:users,email',
            'role' => 'required|in:admin,manager,agent',
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        $organization = $this->organization();

        if (!$organization->canAddUser()) {
            return back()->withErrors(['error' => 'Team member limit reached for your plan. Please upgrade.']);
        }

        $member = User::create([
            'organization_id' => $organization->id,
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'role' => $request->role,
            'is_active' => true,
            'password' => $request->filled('password') ? $request->password : null,
        ]);

        return back()->with('success', "{$member->name} has been added to your team.");
    }

    /**
     * Update a team member's profile: name, phone, email, role, and — only
     * if they don't already have one — a password.
     */
    public function updateMember(Request $request, User $user): RedirectResponse
    {
        if ($user->organization_id !== $this->organizationId()) {
            abort(403);
        }

        // Cannot edit your own membership row from here (self-editing lives
        // in the account/profile settings, not the team list).
        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'You cannot edit your own membership here.']);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255|min:2',
            'phone' => 'required|string|max:15|unique:users,phone,' . $user->id,
            'email' => 'nullable|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|in:admin,manager,agent',
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        $user->name = $data['name'];
        $user->phone = $data['phone'];
        $user->email = $data['email'] ?? null;
        $user->role = $data['role'];

        // A password can only be set once from here — an existing one isn't
        // overwritten by this form (it doesn't even render the fields for it).
        if (!empty($data['password']) && !$user->password) {
            $user->password = $data['password'];
        }

        $user->save();

        return back()->with('success', "{$user->name}'s profile updated.");
    }

    /**
     * Toggle team member active status
     */
    public function toggleMember(User $user): RedirectResponse
    {
        if ($user->organization_id !== $this->organizationId()) {
            abort(403);
        }

        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'You cannot deactivate yourself.']);
        }

        $user->update(['is_active' => !$user->is_active]);

        $status = $user->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "{$user->name} has been {$status}.");
    }

    /**
     * Remove team member
     */
    public function removeMember(User $user): RedirectResponse
    {
        if ($user->organization_id !== $this->organizationId()) {
            abort(403);
        }

        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'You cannot remove yourself.']);
        }

        // Unassign leads
        $user->leads()->update(['assigned_to' => null]);

        $name = $user->name;
        $user->delete();

        return back()->with('success', "{$name} has been removed from the team.");
    }

    /**
     * Show plan/billing page
     */
    // public function billing(): View
    // {
    //     $organization = $this->organization();
    //     $plans = config('leadflow.plans');
    //     $currentPlan = $plans[$organization->plan] ?? $plans['free'];

    //     return view('settings.billing', compact('organization', 'plans', 'currentPlan'));
    // }
    
     public function billing(): RedirectResponse
    {
        return redirect()->route('billing.index');
    }

    /**
     * Account danger zone
     */
    public function deleteAccount(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm' => 'required|in:DELETE',
        ]);

        $organization = $this->organization();

        // Soft delete everything
        $organization->leads()->delete();
        $organization->users()->where('id', '!=', auth()->id())->delete();
        $organization->forms()->delete();
        $organization->widgets()->delete();
        $organization->delete();

        auth()->logout();
        $request->session()->invalidate();

        return redirect()->route('login')
            ->with('success', 'Your account has been deleted.');
    }
}