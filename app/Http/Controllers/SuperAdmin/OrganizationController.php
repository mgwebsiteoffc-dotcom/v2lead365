<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SystemLog;
use App\Models\IntentScoringRule;
use App\Models\User;
use App\Services\IndustryService;
use App\Services\IntentSignalService;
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

        // Filter by add-on state (settings JSON, see Organization::setAddon / markAddonRequested).
        // "requested" = asked for any add-on and still waiting; "<key>" = that add-on switched on.
        if ($request->addon === 'requested') {
            $query->whereRaw("JSON_EXTRACT(settings, '$.addon_requests') IS NOT NULL");
        } elseif (is_string($request->addon) && $request->addon !== '' && $request->addon !== 'all') {
            $key = preg_replace('/[^a-z0-9_]/', '', $request->addon);
            $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(settings, '$.addons.\"{$key}\".enabled')) = 'true'");
        }

        $sort = $request->get('sort', 'created_at');
        $dir = $request->get('direction', 'desc');
        $query->orderBy($sort, $dir);

        $organizations = $query->paginate(25)->withQueryString();

        // Organisations that asked for an add-on and are still waiting for it
        $catalog = \App\Support\AddonCatalog::all();
        $pendingRequests = Organization::query()
            ->whereRaw("JSON_EXTRACT(settings, '$.addon_requests') IS NOT NULL")
            ->get()
            ->filter(function (Organization $o) use ($catalog) {
                foreach (array_keys($catalog) as $key) {
                    if ($o->addonRequestedAt($key) && !$o->hasAddon($key)) {
                        return true;
                    }
                }

                return false;
            })
            ->sortByDesc(function (Organization $o) use ($catalog) {
                $dates = array_filter(array_map(fn ($key) => $o->addonRequestedAt($key), array_keys($catalog)));

                return $dates ? max($dates) : null;
            })
            ->values();

        return view('super-admin.organizations.index', compact('organizations', 'pendingRequests') + ['addonCatalog' => $catalog]);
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

        $addonCatalog = \App\Support\AddonCatalog::all(false);

        return view('super-admin.organizations.show', compact('addonCatalog') + compact(
            'organization', 'users', 'subscriptions', 'payments', 'invoices', 'leadsPerMonth'
        ));
    }

    /**
     * Toggle active status
     */
    /* ───────────────────────── Business setup (industry, fields, wording, signals) ───────────────────────── */

    public function business(Organization $organization, IndustryService $industries, IntentSignalService $signals): View
    {
        $owner = IndustryController::ownerOf($organization);
        $rules = $owner ? $signals->rules($owner) : collect();

        return view('super-admin.organizations.business', [
            'organization' => $organization,
            'owner' => $owner,
            'industries' => $industries->industries(),
            'industryLabel' => $industries->industryLabel($organization),
            'fields' => $industries->leadFields($organization),
            'presetFields' => $industries->presetLeadFields($organization),
            'usesPresetFields' => $industries->leadFields($organization) == $industries->presetLeadFields($organization),
            'types' => IndustryService::FIELD_TYPES,
            'vocabulary' => $industries->vocabulary($organization),
            'presetVocabulary' => $industries->platformVocabulary($industries->industryKey($organization)),
            'rules' => $rules,
            'library' => $industries->intentSignalLibrary($organization, $rules->keys()->all()),
        ]);
    }

    public function updateBusinessIndustry(Request $request, Organization $organization, IndustryService $industries): RedirectResponse
    {
        $data = $request->validate(['industry' => ['required', 'string', Rule::in(array_keys($industries->industries()))]]);

        $organization->update(['industry' => $data['industry']]);

        return back()->with('success', 'Industry set to ' . $industries->industries()[$data['industry']] . '. Fields, wording and intent signals follow it until customised.');
    }

    public function updateBusinessFields(Request $request, Organization $organization, IndustryService $industries): RedirectResponse
    {
        $fields = $this->fieldRows($request);

        $industries->saveLeadFields($organization, $fields);

        return back()->with('success', count($fields) . ' lead fields saved for ' . $organization->name . '.');
    }

    public function updateBusinessVocabulary(Request $request, Organization $organization, IndustryService $industries): RedirectResponse
    {
        $data = $request->validate([
            'booking' => ['required', 'string', 'max:40'],
            'payment' => ['required', 'string', 'max:40'],
            'customer' => ['nullable', 'string', 'max:40'],
        ]);

        $industries->saveVocabulary($organization, [
            'booking' => $data['booking'],
            'payment' => $data['payment'],
            'payment_long' => $data['payment'],
            'customer' => $data['customer'] ?? null,
        ]);

        return back()->with('success', 'Wording saved for ' . $organization->name . '.');
    }

    public function updateBusinessSignals(Request $request, Organization $organization, IntentSignalService $signals): RedirectResponse
    {
        $owner = IndustryController::ownerOf($organization);
        abort_unless($owner, 422, 'This organisation has no admin user yet.');

        $data = $request->validate([
            'points' => ['nullable', 'array'],
            'points.*' => ['nullable', 'integer', 'min:-100', 'max:100'],
            'enabled' => ['nullable', 'array'],
            'enabled.*' => ['string'],
            'labels' => ['nullable', 'array'],
            'labels.*' => ['nullable', 'string', 'max:80'],
            'remove' => ['nullable', 'array'],
            'remove.*' => ['string'],
        ]);

        $signals->updateRules($owner, $data['points'] ?? [], $data['enabled'] ?? [], $data['labels'] ?? [], $data['remove'] ?? []);

        return back()->with('success', 'Intent signals saved for ' . $organization->name . '.');
    }

    public function addBusinessSignal(Request $request, Organization $organization, IntentSignalService $signals, IndustryService $industries): RedirectResponse
    {
        $owner = IndustryController::ownerOf($organization);
        abort_unless($owner, 422, 'This organisation has no admin user yet.');

        $data = $request->validate([
            'key' => ['nullable', 'string', 'max:64'],
            'label' => ['nullable', 'string', 'max:80'],
            'points' => ['nullable', 'integer', 'min:-100', 'max:100'],
        ]);

        $key = (string) ($data['key'] ?? '');
        $known = $key !== '' && array_key_exists($key, $industries->intentSignalLibrary($organization, $signals->rules($owner)->keys()->all()));
        $label = trim((string) ($data['label'] ?? ''));

        if (! $known && $label === '') {
            return back()->with('error', 'Pick a signal from the list or type a name for a custom one.');
        }

        $rule = $signals->addRule($owner, $label, (int) ($data['points'] ?? 0), $known ? $key : null);

        return back()->with('success', '"' . $rule->label . '" added to ' . $organization->name . "'s intent signals.");
    }

    public function removeBusinessSignal(Request $request, Organization $organization, IntentScoringRule $rule, IntentSignalService $signals): RedirectResponse
    {
        $owner = IndustryController::ownerOf($organization);
        abort_unless($owner && (int) $rule->user_id === (int) $owner->id, 404);

        $signals->removeRule($owner, $rule);

        return back()->with('success', 'Signal removed for ' . $organization->name . '.');
    }

    /** Put the organisation back on its industry's current fields, wording and signals. */
    public function applyBusinessPreset(Organization $organization, IndustryService $industries, IntentSignalService $signals): RedirectResponse
    {
        $industries->resetLeadFields($organization);

        $settings = is_array($organization->settings) ? $organization->settings : [];
        unset($settings['labels'], $settings['intent_signals_hidden']);
        $organization->forceFill(['settings' => $settings])->save();

        if ($owner = IndustryController::ownerOf($organization)) {
            IntentScoringRule::where('user_id', $owner->id)->delete();
            $signals->syncDefaults($owner);
        }

        return back()->with('success', $organization->name . ' now uses the ' . $industries->industryLabel($organization) . ' preset for fields, wording and intent signals.');
    }

    /** Normalise the fields[i][…] rows submitted by the editor. */
    protected function fieldRows(Request $request): array
    {
        $fields = [];

        foreach (array_values((array) $request->input('fields', [])) as $row) {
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

        return $fields;
    }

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
     * Switch a paid add-on (Super Admin → Add-ons catalogue) on or off for an organisation —
     * done once the customer's request (Support ticket) and payment are settled.
     */
    public function toggleAddon(Request $request, Organization $organization, string $addon): RedirectResponse
    {
        $config = \App\Support\AddonCatalog::get($addon);
        abort_unless($config !== null, 404);

        // Toggle the manual grant, whatever the plan package includes.
        $enabled = !$organization->addonEnabled($addon);
        $label = (string) ($config['label'] ?? ucfirst($addon));
        $price = (float) ($config['price'] ?? 0);

        // A manual grant by the Super Admin has no expiry; it stays on until switched off.
        $organization->setAddon($addon, $enabled, $price);
        if ($enabled) {
            $organization->settings = is_array($organization->settings) ? $organization->settings : [];
            $addons = $organization->settings['addons'] ?? [];
            unset($addons[$addon]['expires_at']);
            $organization->settings['addons'] = $addons;
            $organization->save();
        }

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
            ->with('success', ' You are now viewing as ' . $organization->name);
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
            ->with('success', ' Returned to Super Admin panel.');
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