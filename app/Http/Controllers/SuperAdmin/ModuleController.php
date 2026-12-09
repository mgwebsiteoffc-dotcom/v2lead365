<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\SystemLog;
use App\Support\PlatformModules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Platform-wide module switches: what every customer can (or cannot) use. */
class ModuleController extends Controller
{
    public function index(): View
    {
        $organizations = Organization::query()->get(['id', 'settings']);
        $groups = [];

        foreach ((array) config('leadflow.menu_groups', []) as $group) {
            foreach ($group['modules'] ?? [] as $key) {
                $module = config("leadflow.modules.{$key}");
                if (!is_array($module)) {
                    continue;
                }

                // Customers that switched this module on themselves (independent of the platform switch)
                $customersOn = $organizations->filter(fn (Organization $o) => !in_array($key, $o->disabledModules(), true))->count();

                $groups[(string) $group['label']][] = [
                    'key' => $key,
                    'label' => (string) ($module['label'] ?? $key),
                    'description' => (string) ($module['description'] ?? ''),
                    'status' => (string) ($module['status'] ?? 'live'),
                    'enabled' => PlatformModules::isEnabled($key),
                    'customers_on' => $customersOn,
                ];
            }
        }

        return view('super-admin.modules.index', [
            'groups' => $groups,
            'customers' => $organizations->count(),
        ]);
    }

    public function toggle(Request $request, string $module): RedirectResponse
    {
        $config = (array) config("leadflow.modules.{$module}", []);
        abort_unless($config !== [] && ($config['status'] ?? 'live') === 'live', 404);

        $enabled = !PlatformModules::isEnabled($module);
        PlatformModules::setEnabled($module, $enabled);

        $label = (string) ($config['label'] ?? $module);

        SystemLog::log(
            'module_platform_toggled',
            "Module '{$label}' " . ($enabled ? 'enabled' : 'disabled') . ' for all customers',
            Auth::guard('super_admin')->id(),
            ['model_type' => 'PlatformModuleSetting', 'new_values' => ['module' => $module, 'enabled' => $enabled]]
        );

        return back()->with('success', "{$label} is now " . ($enabled ? 'available' : 'unavailable') . ' to every customer.');
    }
}
