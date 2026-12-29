<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use App\Services\IndustryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Super Admin → Industries & fields: the platform-wide defaults every new
 * organisation of an industry starts from (wording, lead fields, intent
 * signals). Organisations can still customise their own copy in the app.
 */
class IndustryController extends Controller
{
    public function __construct(protected IndustryService $industries) {}

    public function index(IndustryService $industries): View
    {
        $counts = Organization::query()
            ->selectRaw('industry, COUNT(*) as total')
            ->whereNotNull('industry')
            ->groupBy('industry')
            ->pluck('total', 'industry');

        $rows = [];

        foreach ($industries->industries() as $key => $label) {
            $editor = $industries->platformEditor($key);

            $rows[] = [
                'key' => $key,
                'label' => $label,
                'organisations' => (int) ($counts[$key] ?? 0),
                'customised' => $editor['customised'],
                'booking' => $editor['vocabulary']['booking'] ?? '—',
                'payment' => $editor['vocabulary']['payment'] ?? '—',
                'fields' => count($editor['lead_fields']),
                'signals' => count($editor['intent_signals']),
            ];
        }

        return view('super-admin.industries.index', ['rows' => $rows]);
    }

    public function edit(string $industry): View
    {
        abort_unless(array_key_exists($industry, $this->industries->industries()), 404);

        return view('super-admin.industries.edit', [
            'industry' => $industry,
            'industryLabel' => $this->industries->industries()[$industry],
            'editor' => $this->industries->platformEditor($industry),
            'builtIn' => $this->industries->configEditor($industry),
            'types' => IndustryService::FIELD_TYPES,
            'library' => (array) config('leadflow.intent_signal_library', []),
            'industries' => $this->industries->industries(),
        ]);
    }

    public function update(Request $request, string $industry): RedirectResponse
    {
        abort_unless(array_key_exists($industry, $this->industries->industries()), 404);

        $data = $request->validate([
            'vocabulary' => ['required', 'array'],
            'vocabulary.booking' => ['required', 'string', 'max:40'],
            'vocabulary.payment' => ['required', 'string', 'max:40'],
            'vocabulary.payment_long' => ['nullable', 'string', 'max:40'],
            'vocabulary.customer' => ['nullable', 'string', 'max:40'],
            'fields' => ['nullable', 'array'],
            'fields.*.key' => ['nullable', 'string', 'max:60'],
            'fields.*.label' => ['nullable', 'string', 'max:60'],
            'fields.*.type' => ['nullable', 'string', 'max:20'],
            'fields.*.options' => ['nullable', 'string', 'max:500'],
            'fields.*.required' => ['nullable', 'string'],
            'fields.*.core' => ['nullable', 'string'],
            'signals' => ['nullable', 'array'],
            'signals.*.key' => ['required', 'string', 'max:64'],
            'signals.*.label' => ['required', 'string', 'max:80'],
            'signals.*.points' => ['required', 'integer', 'min:-100', 'max:100'],
            'signals.*.description' => ['nullable', 'string', 'max:200'],
        ]);

        $vocabulary = $data['vocabulary'];
        $vocabulary['payment_long'] = $vocabulary['payment_long'] ?? $vocabulary['payment'];

        $fields = [];

        foreach (array_values($data['fields'] ?? []) as $row) {
            $fields[] = [
                'key' => $row['key'] ?? null,
                'label' => $row['label'] ?? '',
                'type' => $row['type'] ?? 'text',
                'options' => isset($row['options']) && is_string($row['options']) ? preg_split('/\s*,\s*/', trim($row['options']), -1, PREG_SPLIT_NO_EMPTY) : [],
                'required' => ! empty($row['required']),
                'core' => ! empty($row['core']),
            ];
        }

        $this->industries->savePlatformPreset($industry, $vocabulary, $fields, array_values($data['signals'] ?? []));

        return redirect()->route('super.industries.edit', $industry)
            ->with('success', $this->industries->industries()[$industry] . ' preset saved. New organisations of this industry start with it; existing ones keep their own fields unless they apply the preset.');
    }

    public function reset(string $industry): RedirectResponse
    {
        abort_unless(array_key_exists($industry, $this->industries->industries()), 404);

        $this->industries->resetPlatformPreset($industry);

        return back()->with('success', $this->industries->industries()[$industry] . ' preset reset to the built-in defaults.');
    }

    /** Library signals for the "add signal" picker (not already in this preset). */
    public static function libraryOptions(array $library, array $presetSignals): array
    {
        $used = array_column($presetSignals, 'key');

        return array_filter($library, fn ($definition, $key) => ! in_array($key, $used, true), ARRAY_FILTER_USE_BOTH);
    }

    /** The business owner of an organisation — whose intent rules the super admin edits. */
    public static function ownerOf(Organization $organization): ?User
    {
        return User::where('organization_id', $organization->id)
            ->whereIn('role', ['admin', 'manager'])
            ->orderBy('id')
            ->first();
    }

}
