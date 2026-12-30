<?php

namespace App\Http\Controllers;

use App\Models\FollowUp;
use App\Services\LeadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        // Modules box: every live module with a one-line live number; admins can switch modules
        // on/off and pick the industry preset right here, members choose what stays on the dashboard.
        $organization = $user->organization;
        $isAdmin = $user->isAdmin() && $organization;
        $pinned = $user->pinnedModules();

        // Colour the tiles by the menu area they belong to (sales, messaging, work, capture, hr).
        $menuGroupOf = [];
        foreach ((array) config('leadflow.menu_groups', []) as $groupId => $group) {
            foreach ((array) ($group['modules'] ?? []) as $moduleKey) {
                $menuGroupOf[(string) $moduleKey] = (string) $groupId;
            }
        }

        $moduleTiles = [];
        foreach ((array) config('leadflow.modules', []) as $key => $module) {
            if (!is_array($module) || ($module['status'] ?? 'live') !== 'live' || empty($module['nav']) || !\App\Support\PlatformModules::isEnabled((string) $key)) {
                continue;
            }
            $enabled = $organization?->hasModule((string) $key) ?? false;
            $accessible = $user->canAccessModule((string) $key);
            // Members see the modules they can access; admins also see the switched-off ones so they can switch them on.
            if (!$isAdmin && !$accessible) {
                continue;
            }
            $moduleTiles[] = [
                'key' => (string) $key,
                'label' => (string) $module['nav'][1],
                'icon' => (string) ($module['icon'] ?? 'grid'),
                'group' => $menuGroupOf[(string) $key] ?? '',
                'url' => route($module['nav'][0]),
                'stat' => $accessible ? \App\Support\ModuleStats::for($orgId, $user, (string) $key) : null,
                'enabled' => $enabled,
                'accessible' => $accessible,
                'pinned' => $pinned === [] || in_array((string) $key, $pinned, true),
            ];
        }

        // The member's default module comes first on the dashboard.
        $defaultKey = $user->defaultModule();
        usort($moduleTiles, fn ($a, $b) => (($b['key'] === $defaultKey) <=> ($a['key'] === $defaultKey)) ?: 0);
        foreach ($moduleTiles as &$tile) {
            $tile['default'] = $tile['key'] === $defaultKey && $tile['enabled'];
        }
        unset($tile);

        $industry = (string) ($organization?->industry ?? 'other');
        $recommended = (array) config("leadflow.industry_modules.{$industry}", []);
        $industries = (array) config('leadflow.industries', []);

        return view('dashboard', compact('stats', 'todayFollowUps', 'overdueFollowUps', 'showMetaConnect', 'moduleTiles', 'isAdmin', 'industry', 'recommended', 'industries', 'organization'));
    }

    /** Admin: switch one module on/off for the workspace from the dashboard. */
    public function toggleModule(Request $request, string $module): RedirectResponse
    {
        $this->authorizeModuleAdmin();

        $config = (array) config("leadflow.modules.{$module}", []);
        abort_unless($config !== [] && ($config['status'] ?? 'live') === 'live' && \App\Support\PlatformModules::isEnabled($module), 404);

        $organization = $request->user()->organization;
        $enable = in_array($module, $organization->disabledModules(), true);

        // Module sold as an add-on (Super Admin → Add-ons): switching it on needs the purchase first.
        if (($addonKey = \App\Support\AddonCatalog::moduleGate($module)) !== null && $enable && ! $organization->hasAddon($addonKey)) {
            $addon = \App\Support\AddonCatalog::get($addonKey);

            return redirect()->to(route('marketplace.index') . '#' . $addonKey)
                ->with('error', ($config['label'] ?? $module) . ' comes with the ' . ($addon['label'] ?? $addonKey) . ' add-on (₹' . number_format((float) ($addon['price'] ?? 0)) . '/' . ($addon['period'] ?? 'month') . '). Buy it once to switch the module on.');
        }

        $organization->setModuleEnabled($module, $enable);

        return back()->with('success', ($config['label'] ?? $module) . ' ' . ($enable ? 'switched on. Choose who sees it under Settings → Team access.' : 'switched off for your team.'));
    }

    /** Any member: which modules stay on their dashboard. */
    public function pinModules(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'modules' => ['required', 'array', 'min:1'],
            'modules.*' => ['string'],
            'default_module' => ['nullable', 'string', 'max:64'],
        ]);
        $user = $request->user();
        $user->pinModules((array) $data['modules']);
        $default = (string) ($data['default_module'] ?? '');
        $user->update(['default_module' => in_array($default, $data['modules'], true) ? $default : null]);

        return back()->with('success', 'Your dashboard modules are saved.');
    }

    /** Admin: apply the industry recommendation (switches recommended modules on, never off). */
    public function applyIndustry(Request $request): RedirectResponse
    {
        $this->authorizeModuleAdmin();

        $industries = array_keys((array) config('leadflow.industries', []));
        $data = $request->validate(['industry' => ['required', 'string', 'in:' . implode(',', $industries)]]);

        $organization = $request->user()->organization;
        $organization->update(['industry' => $data['industry']]);

        $enabled = 0;
        foreach ((array) config("leadflow.industry_modules.{$data['industry']}", []) as $key) {
            if (in_array($key, $organization->disabledModules(), true) && \App\Support\PlatformModules::isEnabled((string) $key)) {
                $organization->setModuleEnabled((string) $key, true);
                $enabled++;
            }
        }

        return back()->with('success', 'Industry set to ' . ((array) config('leadflow.industries'))[$data['industry']] . '.' . ($enabled ? " {$enabled} recommended module" . ($enabled === 1 ? '' : 's') . ' switched on.' : ' All recommended modules were already on.'));
    }

    protected function authorizeModuleAdmin(): void
    {
        $user = auth()->user();
        abort_unless($user->isAdmin() && $user->organization, 403);
    }
}