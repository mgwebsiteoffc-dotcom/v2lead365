<?php

namespace App\Support;

use App\Models\Addon;

/**
 * The add-on catalogue as one keyed array, shared by the marketplace, the
 * billing page, the access middleware and the Super Admin.
 *
 * Rows come from the `addons` table (Super Admin managed). Before that
 * migration has run — or if the query fails for any reason — the catalogue
 * falls back to config('leadflow.addons') so the WhatsApp Ads add-on that
 * shipped first keeps working.
 */
class AddonCatalog
{
    /** @var array<string, array>|null */
    protected static ?array $cache = null;

    /** @return array<string, array> key => [key, name, label, tagline, summary, description, price, currency, period, icon, features, popular, status] */
    public static function all(bool $liveOnly = true): array
    {
        $rows = static::load();

        return $liveOnly
            ? array_filter($rows, fn (array $a) => ($a['status'] ?? 'live') === 'live')
            : $rows;
    }

    public static function get(string $key): ?array
    {
        return static::load()[$key] ?? null;
    }

    public static function live(string $key): ?array
    {
        $addon = static::get($key);

        return $addon && ($addon['status'] ?? 'live') === 'live' ? $addon : null;
    }

    /** The add-on key that a module is locked behind, or null when the module is free. */
    public static function moduleGate(string $module): ?string
    {
        foreach (static::load() as $key => $row) {
            if (($row['gates_module'] ?? null) === $module && ($row['status'] ?? 'live') === 'live' && ($row['price'] ?? 0) > 0) {
                return $key;
            }
        }

        return null;
    }

    public static function forget(): void
    {
        static::$cache = null;
    }

    protected static function load(): array
    {
        if (static::$cache !== null) {
            return static::$cache;
        }

        $rows = [];

        try {
            foreach (Addon::orderBy('sort_order')->orderBy('name')->get() as $addon) {
                $rows[$addon->key] = [
                    'key' => $addon->key,
                    'name' => $addon->name,
                    'label' => $addon->name, // "label" is what older call sites read
                    'tagline' => $addon->tagline,
                    'summary' => $addon->tagline ?: $addon->description,
                    'description' => $addon->description,
                    'price' => (float) $addon->price,
                    'currency' => $addon->currency ?: 'INR',
                    'period' => $addon->period ?: 'month',
                    'icon' => $addon->icon ?: 'package',
                    'gates_module' => $addon->gates_module ?: null,
                    'features' => is_array($addon->features) ? $addon->features : [],
                    'popular' => (bool) $addon->popular,
                    'status' => $addon->status ?: 'live',
                    'managed' => true,
                ];
            }
        } catch (\Throwable $e) {
            // Table missing (migration not run yet) — use the config fallback below.
            $rows = [];
        }

        foreach ((array) config('leadflow.addons', []) as $key => $config) {
            if (isset($rows[$key])) {
                continue; // the database row wins
            }

            $rows[$key] = ['key' => $key, 'managed' => false, 'status' => 'live'] + $config;
            $rows[$key]['price'] = (float) ($config['price'] ?? 0);
            $rows[$key]['features'] = (array) ($config['features'] ?? []);
            $rows[$key]['gates_module'] = $config['gates_module'] ?? null;
        }

        return static::$cache = $rows;
    }
}
