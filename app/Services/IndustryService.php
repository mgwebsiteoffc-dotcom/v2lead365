<?php

namespace App\Services;

use App\Models\IndustryPreset;
use App\Models\Organization;
use Illuminate\Support\Facades\Schema;

/**
 * Industry-driven wording and defaults for a multi-industry SaaS.
 *
 * Every organisation picks an industry at setup (Organization.industry). This
 * service turns that into (a) the vocabulary a business uses — what it calls a
 * booking and the upfront payment, (b) the lead fields its reps fill in, and
 * (c) the intent signals it starts with. Admins override any of it in
 * Settings → Business fields; overrides live in organizations.settings.
 */
class IndustryService
{
    /** Per-request cache of the super-admin presets (one row per industry). */
    private array $platformPresets = [];

    public const FIELD_TYPES = [
        'text' => 'Short text',
        'textarea' => 'Long text',
        'number' => 'Number',
        'email' => 'Email',
        'tel' => 'Phone',
        'date' => 'Date',
        'select' => 'Dropdown',
    ];

    public function industryKey(?Organization $organization): string
    {
        $key = (string) ($organization?->industry ?? 'other');

        return array_key_exists($key, (array) config('leadflow.industries', [])) ? $key : 'other';
    }

    public function industryLabel(?Organization $organization): string
    {
        return (string) config('leadflow.industries.' . $this->industryKey($organization), 'Other');
    }

    /**
     * booking       "Site visit"      – used as a label / heading
     * booking_lower "site visit"      – used inside sentences
     * payment       "Token"           – short label (buttons, table heads)
     * payment_lower "token"
     * payment_long  "Token amount"    – form labels
     * customer      "Buyer"
     *
     * @return array{booking: string, booking_lower: string, payment: string, payment_lower: string, payment_long: string, customer: string, overridable: bool}
     */
    public function vocabulary(?Organization $organization): array
    {
        $base = $this->platformVocabulary($this->industryKey($organization));
        $overrides = $this->settings($organization)['labels'] ?? [];

        $vocabulary = [
            'booking' => $this->clean($overrides['booking'] ?? null) ?: ($base['booking'] ?? 'Appointment'),
            'payment' => $this->clean($overrides['payment'] ?? null) ?: ($base['payment'] ?? 'Booking amount'),
            'payment_long' => $this->clean($overrides['payment_long'] ?? null) ?: ($base['payment_long'] ?? $base['payment'] ?? 'Booking amount'),
            'customer' => $this->clean($overrides['customer'] ?? null) ?: ($base['customer'] ?? 'Customer'),
        ];

        $vocabulary['booking_lower'] = mb_strtolower($vocabulary['booking']);
        $vocabulary['payment_lower'] = mb_strtolower($vocabulary['payment']);
        $vocabulary['overridable'] = true;

        return $vocabulary;
    }

    public function saveVocabulary(Organization $organization, array $labels): void
    {
        $settings = $this->settings($organization);
        $labels = array_filter(array_map(fn ($v) => $this->clean(is_string($v) ? $v : null), $labels));

        if ($labels === []) {
            unset($settings['labels']);
        } else {
            $settings['labels'] = array_merge($settings['labels'] ?? [], $labels);
        }

        $this->save($organization, $settings);
    }

    /**
     * The organisation's lead fields: saved customisations, else the industry
     * preset. Core fields (phone, email, city) always come first and cannot be
     * removed — they map to real lead columns.
     *
     * @return array<int, array{key: string, label: string, type: string, options: array<int, string>, required: bool, core: bool}>
     */
    public function leadFields(?Organization $organization): array
    {
        $saved = $this->settings($organization)['lead_fields'] ?? null;

        if (is_array($saved) && $saved !== []) {
            return $this->normaliseFields($saved);
        }

        return $this->presetLeadFields($organization);
    }

    public function presetLeadFields(?Organization $organization): array
    {
        return $this->presetFieldsFor($this->industryKey($organization));
    }

    /** Lead field preset for an industry key: super-admin row first, then config. */
    public function presetFieldsFor(string $industry): array
    {
        $saved = $this->platformPreset($industry)['lead_fields'] ?? null;

        if (is_array($saved) && $saved !== []) {
            return $this->normaliseFields($saved);
        }

        return $this->normaliseFields(config('leadflow.lead_field_presets.' . $industry) ?: config('leadflow.lead_field_presets.*'));
    }

    /** Lead fields that are not the built-in phone / email / city columns. */
    public function customLeadFields(?Organization $organization): array
    {
        return array_values(array_filter($this->leadFields($organization), fn ($f) => empty($f['core'])));
    }

    /** key => label for every lead field, for displaying stored custom_fields. */
    public function leadFieldLabels(?Organization $organization): array
    {
        $labels = [];

        foreach ($this->leadFields($organization) as $field) {
            $labels[$field['key']] = $field['label'];
        }

        return $labels;
    }

    public function saveLeadFields(Organization $organization, array $fields): void
    {
        $settings = $this->settings($organization);
        $settings['lead_fields'] = $this->normaliseFields($fields);
        $this->save($organization, $settings);
    }

    public function resetLeadFields(Organization $organization): void
    {
        $settings = $this->settings($organization);
        unset($settings['lead_fields']);
        $this->save($organization, $settings);
    }

    /** Keys of intent signals removed by the admin so defaults are not re-seeded. */
    public function hiddenIntentSignals(Organization $organization): array
    {
        return array_values(array_filter((array) ($this->settings($organization)['intent_signals_hidden'] ?? []), 'is_string'));
    }

    public function hideIntentSignal(Organization $organization, string $key): void
    {
        $settings = $this->settings($organization);
        $settings['intent_signals_hidden'] = array_values(array_unique(array_merge($this->hiddenIntentSignals($organization), [$key])));
        $this->save($organization, $settings);
    }

    /** Intent signals the organisation starts with: key => [label, points, description]. */
    public function intentSignalPreset(?Organization $organization): array
    {
        return $this->intentSignalsFor($this->industryKey($organization));
    }

    /** Intent signal preset for an industry key: super-admin row first, then config. */
    public function intentSignalsFor(string $industry): array
    {
        $saved = $this->platformPreset($industry)['intent_signals'] ?? null;

        if (is_array($saved) && $saved !== []) {
            $preset = [];

            foreach ($saved as $signal) {
                $key = (string) ($signal['key'] ?? '');

                if ($key === '') {
                    continue;
                }

                $preset[$key] = [
                    (string) ($signal['label'] ?? $key),
                    (int) ($signal['points'] ?? 0),
                    (string) ($signal['description'] ?? config('leadflow.intent_signal_library.' . $key . '.2', '')),
                ];
            }

            return $preset;
        }

        $library = (array) config('leadflow.intent_signal_library', []);
        $keys = (array) (config('leadflow.intent_signal_presets.' . $industry) ?? config('leadflow.intent_signal_presets.*'));
        $preset = [];

        foreach ($keys as $key) {
            if (isset($library[$key])) {
                $preset[$key] = $library[$key];
            }
        }

        return $preset;
    }

    /** Every library signal that fits the industry but is not in the preset. */
    public function intentSignalLibrary(?Organization $organization, array $existingKeys = []): array
    {
        $industry = $this->industryKey($organization);
        $preset = array_keys($this->intentSignalPreset($organization));
        $library = [];

        foreach ((array) config('leadflow.intent_signal_library', []) as $key => $definition) {
            $industries = (array) ($definition[3] ?? '*');

            if (in_array($key, $preset, true) || in_array($key, $existingKeys, true)) {
                continue;
            }

            if (! in_array('*', $industries, true) && ! in_array($industry, $industries, true)) {
                continue;
            }

            $library[$key] = $definition;
        }

        return $library;
    }

    /** The label the industry gives a signal (used to refresh untouched defaults). */
    public function intentSignalLabel(?Organization $organization, string $key): ?string
    {
        $preset = $this->intentSignalPreset($organization);

        return isset($preset[$key]) ? (string) $preset[$key][0] : config('leadflow.intent_signal_library.' . $key . '.0');
    }

    /* ────────────────────────── Super admin: platform-wide presets ────────────────────────── */

    /** @return array<string, string> industry key => label */
    public function industries(): array
    {
        return (array) config('leadflow.industries', ['other' => 'Other']);
    }

    /** Wording defaults for an industry key (super-admin row, else config). */
    public function platformVocabulary(string $industry): array
    {
        $saved = $this->platformPreset($industry)['vocabulary'] ?? null;

        if (is_array($saved) && ($saved['booking'] ?? '') !== '') {
            return $saved;
        }

        return (array) (config('leadflow.industry_vocabulary.' . $industry) ?? config('leadflow.industry_vocabulary.other'));
    }

    /**
     * Everything the super-admin editor shows for one industry.
     *
     * @return array{vocabulary: array, lead_fields: array, intent_signals: array<int, array{key: string, label: string, points: int, description: string, custom: bool}>, customised: bool}
     */
    public function platformEditor(string $industry): array
    {
        $library = (array) config('leadflow.intent_signal_library', []);
        $signals = [];

        foreach ($this->intentSignalsFor($industry) as $key => [$label, $points, $description]) {
            $signals[] = [
                'key' => $key,
                'label' => $label,
                'points' => $points,
                'description' => $description,
                'custom' => ! isset($library[$key]),
            ];
        }

        return [
            'vocabulary' => $this->platformVocabulary($industry),
            'lead_fields' => $this->presetFieldsFor($industry),
            'intent_signals' => $signals,
            'customised' => $this->platformPreset($industry) !== [],
        ];
    }

    /** Built-in (config) values, for "reset to default". */
    public function configEditor(string $industry): array
    {
        $library = (array) config('leadflow.intent_signal_library', []);
        $signals = [];

        foreach ((array) (config('leadflow.intent_signal_presets.' . $industry) ?? config('leadflow.intent_signal_presets.*')) as $key) {
            if (isset($library[$key])) {
                [$label, $points, $description] = $library[$key];
                $signals[] = ['key' => $key, 'label' => $label, 'points' => $points, 'description' => $description, 'custom' => false];
            }
        }

        return [
            'vocabulary' => (array) (config('leadflow.industry_vocabulary.' . $industry) ?? config('leadflow.industry_vocabulary.other')),
            'lead_fields' => $this->normaliseFields(config('leadflow.lead_field_presets.' . $industry) ?: config('leadflow.lead_field_presets.*')),
            'intent_signals' => $signals,
            'customised' => false,
        ];
    }

    public function savePlatformPreset(string $industry, array $vocabulary, array $leadFields, array $signals): IndustryPreset
    {
        $signals = array_values(array_filter(array_map(fn ($s) => is_array($s) ? [
            'key' => (string) ($s['key'] ?? ''),
            'label' => mb_substr(trim((string) ($s['label'] ?? '')), 0, 80),
            'points' => max(-100, min(100, (int) ($s['points'] ?? 0))),
            'description' => mb_substr(trim((string) ($s['description'] ?? '')), 0, 200),
        ] : null, $signals), fn ($s) => $s && $s['key'] !== '' && $s['label'] !== ''));

        $vocabulary = array_filter(array_map(fn ($v) => mb_substr(trim((string) $v), 0, 40), $vocabulary), fn ($v) => $v !== '');

        return IndustryPreset::updateOrCreate(['industry' => $industry], [
            'vocabulary' => $vocabulary !== [] ? $vocabulary : null,
            'lead_fields' => $this->normaliseFields($leadFields),
            'intent_signals' => $signals,
        ]);
    }

    public function resetPlatformPreset(string $industry): void
    {
        IndustryPreset::where('industry', $industry)->delete();
        $this->platformPresets = [];
    }

    /** The super-admin row for an industry (empty array when none / table missing). */
    protected function platformPreset(string $industry): array
    {
        if (array_key_exists($industry, $this->platformPresets)) {
            return $this->platformPresets[$industry];
        }

        $row = null;

        try {
            if (Schema::hasTable('industry_presets')) {
                $row = IndustryPreset::for($industry);
            }
        } catch (\Throwable) {
            $row = null;
        }

        return $this->platformPresets[$industry] = $row ? [
            'vocabulary' => (array) ($row->vocabulary ?? []),
            'lead_fields' => (array) ($row->lead_fields ?? []),
            'intent_signals' => (array) ($row->intent_signals ?? []),
        ] : [];
    }

    /**
     * Validate + normalise a submitted field list. Keys are derived from the
     * label when missing and made unique.
     */
    public function normaliseFields(array $fields): array
    {
        $out = [];
        $used = [];

        foreach ($fields as $field) {
            $label = $this->clean(is_array($field) ? ($field['label'] ?? '') : null);

            if ($label === '') {
                continue;
            }

            $type = (string) ($field['type'] ?? 'text');

            if (! array_key_exists($type, self::FIELD_TYPES)) {
                $type = 'text';
            }

            $options = array_values(array_filter(array_map(
                fn ($o) => $this->clean(is_string($o) ? $o : (is_scalar($o) ? (string) $o : null)),
                (array) ($field['options'] ?? [])
            )));

            $key = $this->clean(is_array($field) ? ($field['key'] ?? null) : null);
            $key = $key !== '' ? preg_replace('/[^a-z0-9_]/', '_', strtolower($key)) : '';
            $key = trim((string) $key, '_') ?: preg_replace('/[^a-z0-9]+/', '_', strtolower($label));
            $key = trim($key, '_') ?: 'field';

            $base = $key;
            $i = 2;

            while (isset($used[$key])) {
                $key = $base . '_' . $i++;
            }

            $used[$key] = true;

            $out[] = [
                'key' => $key,
                'label' => $label,
                'type' => $type === 'select' && $options === [] ? 'text' : $type,
                'options' => $options,
                'required' => ! empty($field['required']),
                'core' => ! empty($field['core']) || in_array($key, ['phone', 'email', 'city'], true),
            ];
        }

        return $out;
    }

    protected function settings(?Organization $organization): array
    {
        $settings = $organization?->settings;

        return is_array($settings) ? $settings : [];
    }

    protected function save(Organization $organization, array $settings): void
    {
        $organization->forceFill(['settings' => $settings])->save();
    }

    protected function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, 80);
    }
}
