<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\SystemLog;
use App\Support\AddonCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Super Admin → Add-ons: the marketplace catalogue (what customers can buy on
 * top of any plan). Grants per organisation are on the organisation page.
 */
class AddonController extends Controller
{
    public function index(): View
    {
        $addons = Addon::orderBy('sort_order')->orderBy('name')->get();

        return view('super-admin.addons.index', ['addons' => $addons]);
    }

    public function create(): View
    {
        return view('super-admin.addons.create', ['addon' => new Addon(['status' => 'live', 'period' => 'month', 'currency' => 'INR', 'icon' => 'package'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['key'] = $this->keyFrom($data['key'] ?? '', $data['name']);

        $addon = Addon::create($data);
        AddonCatalog::forget();

        $this->log('addon_created', "Add-on '{$addon->name}' created", $addon, null, $data);

        return redirect()->route('super.addons.index')->with('success', "Add-on '{$addon->name}' created.");
    }

    public function edit(Addon $addon): View
    {
        return view('super-admin.addons.edit', ['addon' => $addon]);
    }

    public function update(Request $request, Addon $addon): RedirectResponse
    {
        $data = $this->validated($request, $addon);
        $data['key'] = $this->keyFrom($data['key'] ?? '', $addon->name);

        $old = $addon->only(array_keys($data));
        $addon->update($data);
        AddonCatalog::forget();

        $this->log('addon_updated', "Add-on '{$addon->name}' updated", $addon, $old, $data);

        return redirect()->route('super.addons.index')->with('success', "Add-on '{$addon->name}' updated.");
    }

    public function toggle(Addon $addon): RedirectResponse
    {
        $addon->update(['status' => $addon->status === 'live' ? 'hidden' : 'live']);
        AddonCatalog::forget();

        $this->log('addon_toggled', "Add-on '{$addon->name}' " . ($addon->status === 'live' ? 'shown' : 'hidden') . ' in the marketplace', $addon);

        return back()->with('success', "'{$addon->name}' is now " . ($addon->status === 'live' ? 'visible' : 'hidden') . ' in the marketplace.');
    }

    public function destroy(Addon $addon): RedirectResponse
    {
        $name = $addon->name;
        $this->log('addon_deleted', "Add-on '{$name}' deleted", $addon);
        $addon->delete();
        AddonCatalog::forget();

        return redirect()->route('super.addons.index')->with('success', "Add-on '{$name}' deleted. Organisations keep any grant already stored for it.");
    }

    protected function validated(Request $request, ?Addon $addon = null): array
    {
        $keyRule = $addon
            ? Rule::unique('addons', 'key')->ignore($addon->id)
            : Rule::unique('addons', 'key');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'key' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
            'tagline' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'currency' => ['nullable', 'string', 'max:8'],
            'period' => ['required', Rule::in(array_keys(Addon::PERIODS))],
            'icon' => ['nullable', 'string', 'max:60'],
            'gates_module' => ['nullable', 'string', 'max:60', Rule::in(array_keys((array) config('leadflow.modules', [])))],
            'features' => ['nullable', 'array', 'max:30'],
            'features.*' => ['nullable', 'string', 'max:200'],
            'popular' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(['live', 'hidden'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $data['features'] = array_values(array_filter(array_map('trim', $data['features'] ?? []), fn ($f) => $f !== ''));
        $data['popular'] = $request->boolean('popular');
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['currency'] = strtoupper(($data['currency'] ?? '') ?: 'INR');
        $data['icon'] = $data['icon'] ?: 'package';
        $data['gates_module'] = $data['gates_module'] ?? null;
        $data['status'] = $data['status'] ?? 'hidden'; // "Visible in the marketplace" unticked

        // Validate the key after deriving it from the name (create without an explicit key).
        $data['key'] = $this->keyFrom($data['key'] ?? '', $data['name']);

        $request->merge(['key' => $data['key']]);
        $request->validate(['key' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/', $keyRule]]);

        return $data;
    }

    protected function keyFrom(string $key, string $name): string
    {
        $key = trim($key);

        if ($key !== '') {
            return $key;
        }

        $key = strtolower(preg_replace('/[^a-z0-9]+/', '_', strtolower($name)));
        $key = trim($key, '_');

        return $key !== '' ? $key : 'addon_' . substr(md5($name), 0, 8);
    }

    protected function log(string $action, string $description, Addon $addon, ?array $old = null, ?array $new = null): void
    {
        SystemLog::log($action, $description, Auth::guard('super_admin')->id(), array_filter([
            'model_type' => 'Addon',
            'model_id' => $addon->id,
            'old_values' => $old,
            'new_values' => $new,
        ], fn ($v) => $v !== null));
    }
}
