<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SystemLog;
use App\Models\User;
use App\Services\OrganizationSetupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function __construct(
        protected OrganizationSetupService $setupService
    ) {}

    public function index(Request $request): View
    {
        $query = Organization::withCount(['leads', 'users'])
            ->with('users');

        // Search
        if ($request->search) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->orWhere('city', 'like', "%{$s}%");
            });
        }

        // Filter by plan
        if ($request->plan) {
            $query->where('plan', $request->plan);
        }

        // Filter by status
        if ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        }

        // Filter by WhatsApp Ads add-on state (settings JSON, see Organization::setAddon / markAddonRequested)
        if ($request->addon === 'whatsapp_ads') {
            $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(settings, '$.addons.whatsapp_ads.enabled')) = 'true'");
        } elseif ($request->addon === 'requested') {
            $query->whereRaw("JSON_EXTRACT(settings, '$.addon_requests.whatsapp_ads') IS NOT NULL")
                ->whereRaw("(JSON_UNQUOTE(JSON_EXTRACT(settings, '$.addons.whatsapp_ads.enabled')) IS NULL OR JSON_UNQUOTE(JSON_EXTRACT(settings, '$.addons.whatsapp_ads.enabled')) <> 'true')");
        }

        $sort = $request->get('sort', 'created_at');
        $dir = $request->get('direction', 'desc');
        $query->orderBy($sort, $dir);

        $organizations = $query->paginate(25)->withQueryString();

        // Organisations that asked for the WhatsApp Ads add-on and are still waiting for it
        $pendingRequests = Organization::query()
            ->whereRaw("JSON_EXTRACT(settings, '$.addon_requests.whatsapp_ads') IS NOT NULL")
            ->get()
            ->filter(fn (Organization $o) => !$o->hasWhatsappAds())
            ->sortByDesc(fn (Organization $o) => $o->addonRequestedAt('whatsapp_ads'))
            ->values();

        return view('super-admin.organizations.index', compact('organizations', 'pendingRequests'));
    }

    /**
     * Show the "create organization" form
     */
    public function create(): View
    {
        $industries = config('leadflow.industries', []);

        return view('super-admin.organizations.create', compact('industries'));
    }

    /**
     * Store a new organization and its admin user
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'industry' => ['nullable', Rule::in(array_keys(config('leadflow.industries', [])))],
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'website' => 'nullable|url|max:255',
            'city' => 'nullable|string|max:120',
            'state' => 'nullable|string|max:120',
            'gstin' => 'nullable|string|max:20',
            'plan' => ['required', Rule::exists('subscription_plans', 'plan_key')],
            'plan_duration_days' => 'nullable|integer|min:1|max:365',
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email|max:255|unique:users,email',
            'admin_phone' => 'nullable|string|max:30',
            'admin_password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $organization = $this->setupService->createWithAdmin($validated);

        SystemLog::log(
            'org_created',
            "Organization '{$organization->name}' created with admin '{$validated['admin_email']}'",
            Auth::guard('super_admin')->id(),
            ['model_type' => 'Organization', 'model_id' => $organization->id]
        );

        return redirect()->route('super.organizations.show', $organization)
            ->with('success', "Organization '{$organization->name}' created successfully.");
    }

    public function show(Organization $organization): View
    {
        $organization->loadCount(['leads', 'users', 'forms', 'widgets']);

        $users = User::where('organization_id', $organization->id)->get();

        $subscriptions = Subscription::where('organization_id', $organization->id)
            ->with('plan')
            ->latest()
            ->take(5)
            ->get();

        $payments = Payment::where('organization_id', $organization->id)
            ->latest()
            ->take(10)
            ->get();

        $invoices = Invoice::where('organization_id', $organization->id)
            ->latest('issued_at')
            ->take(5)
            ->get();

        $leadsPerMonth = Lead::where('organization_id', $organization->id)
            ->where('created_at', '>=', now()->subMonths(6))
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as count')
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('count', 'month')
            ->toArray();

        return view('super-admin.organizations.show', compact(
            'organization', 'users', 'subscriptions', 'payments', 'invoices', 'leadsPerMonth'
        ));
    }

    /**
     * Toggle active status
     */
    public function toggleStatus(Organization $organization): RedirectResponse
    {
        $organization->update(['is_active' => !$organization->is_active]);

        SystemLog::log(
            $organization->is_active ? 'org_activated' : 'org_deactivated',
            "Organization '{$organization->name}' " . ($organization->is_active ? 'activated' : 'deactivated'),
            Auth::guard('super_admin')->id(),
            ['model_type' => 'Organization', 'model_id' => $organization->id]
        );

        return back()->with('success', "Organization '{$organization->name}' " . ($organization->is_active ? 'activated' : 'deactivated'));
    }

    /**
     * Change organization plan
     */
    public function changePlan(Request $request, Organization $organization): RedirectResponse
    {
        $request->validate([
            'plan' => ['required', Rule::exists('subscription_plans', 'plan_key')],
            'duration_days' => 'nullable|integer|min:1|max:365',
        ]);

        $oldPlan = $organization->plan;
        $durationDays = $request->integer('duration_days', 30);

        if ($durationDays < 1) {
            $durationDays = 30;
        }

        $organization->update([
            'plan' => $request->plan,
            'plan_expires_at' => $request->plan === 'free' ? null : now()->addDays($durationDays),
        ]);

        SystemLog::log(
            'plan_changed',
            "Plan changed: {$oldPlan} → {$request->plan} for '{$organization->name}' ({$durationDays} days)",
            Auth::guard('super_admin')->id(),
            [
                'model_type' => 'Organization',
                'model_id' => $organization->id,
                'old_values' => ['plan' => $oldPlan],
                'new_values' => ['plan' => $request->plan, 'days' => $durationDays],
            ]
        );

        return back()->with('success', "Plan changed to {$request->plan} for {$durationDays} days.");
    }

    /**
     * Switch a paid add-on (config('leadflow.addons')) on or off for an organisation —
     * done once the customer's request (Support ticket) and payment are settled.
     */
    public function toggleAddon(Request $request, Organization $organization, string $addon): RedirectResponse
    {
        $config = (array) config("leadflow.addons.{$addon}", []);
        abort_unless($config !== [], 404);

        $enabled = !$organization->addonEnabled($addon);
        $label = (string) ($config['label'] ?? ucfirst($addon));
        $price = (float) ($config['price'] ?? 0);

        $organization->setAddon($addon, $enabled, $price);

        SystemLog::log(
            'addon_toggled',
            "Add-on '{$label}' " . ($enabled ? 'enabled' : 'disabled') . " for '{$organization->name}'",
            Auth::guard('super_admin')->id(),
            [
                'model_type' => 'Organization',
                'model_id' => $organization->id,
                'new_values' => ['addon' => $addon, 'enabled' => $enabled, 'price' => $price],
            ]
        );

        return back()->with('success', "{$label} add-on " . ($enabled ? 'enabled' : 'disabled') . " for {$organization->name}.");
    }

    /** Toggle one feature module (config('leadflow.modules')) on/off for an organisation. */
    public function toggleModule(Request $request, Organization $organization, string $module): RedirectResponse
    {
        $config = (array) config("leadflow.modules.{$module}", []);
        abort_unless($config !== [] && ($config['status'] ?? 'live') === 'live', 404);

        if (!\App\Support\PlatformModules::isEnabled($module)) {
            return back()->with('error', 'This module is switched off for every customer on the Modules page. Enable it there first.');
        }

        $enabled = in_array($module, $organization->disabledModules(), true);
        $organization->setModuleEnabled($module, $enabled);
        $label = (string) ($config['label'] ?? ucfirst(str_replace('_', ' ', $module)));

        SystemLog::log('module_toggled', "Module '{$label}' " . ($enabled ? 'enabled' : 'disabled') . " for '{$organization->name}'", Auth::guard('super_admin')->id(), ['model_type' => 'Organization', 'model_id' => $organization->id, 'new_values' => ['module' => $module, 'enabled' => $enabled]]);

        return back()->with('success', "{$label} " . ($enabled ? 'enabled' : 'disabled') . " for {$organization->name}.");
    }

    /**
     * Login as organization admin (impersonation)
     */
    public function impersonate(Organization $organization): RedirectResponse
    {
        $admin = User::where('organization_id', $organization->id)
            ->where('role', 'admin')
            ->where('is_active', true)
            ->first();

        if (!$admin) {
            return back()->withErrors(['error' => 'No active admin found for this organization.']);
        }

        SystemLog::log(
            'impersonation',
            "Impersonated admin '{$admin->name}' of '{$organization->name}'",
            Auth::guard('super_admin')->id(),
            ['model_type' => 'User', 'model_id' => $admin->id]
        );

        // Store super admin session so we can return
        session(['impersonating_from' => Auth::guard('super_admin')->id()]);

        Auth::guard('web')->login($admin);

        return redirect()->route('dashboard')
            ->with('success', '🎭 You are now viewing as ' . $organization->name);
    }

    /**
     * Stop impersonation
     */
    public function stopImpersonate(): RedirectResponse
    {
        $superAdminId = session('impersonating_from');

        if (!$superAdminId) {
            return redirect()->route('dashboard');
        }

        Auth::guard('web')->logout();
        session()->forget('impersonating_from');

        return redirect()->route('super.dashboard')
            ->with('success', '✅ Returned to Super Admin panel.');
    }

    /**
     * Delete organization
     */
    public function destroy(Organization $organization): RedirectResponse
    {
        $name = $organization->name;

        SystemLog::log(
            'org_deleted',
            "Organization '{$name}' permanently deleted",
            Auth::guard('super_admin')->id(),
            ['model_type' => 'Organization', 'model_id' => $organization->id]
        );

        $organization->forceDelete();

        return redirect()->route('super.organizations.index')
            ->with('success', "Organization '{$name}' deleted permanently.");
    }
}