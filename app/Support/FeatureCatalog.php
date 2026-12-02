<?php

namespace App\Support;

/**
 * Catalog of product feature pages shown under /features/{slug}.
 *
 * Content lives in resources/data/product-features.json so it can be edited
 * without touching controllers or views. Each entry contains the page copy,
 * the "how it works" process steps, outcomes, FAQs (also rendered as FAQPage
 * JSON-LD) and related feature slugs.
 */
class FeatureCatalog
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        static $all = null;

        if ($all === null) {
            $path = resource_path('data/product-features.json');
            $decoded = is_readable($path) ? json_decode((string) file_get_contents($path), true) : null;
            $all = is_array($decoded) ? $decoded : [];
        }

        return $all;
    }

    /** @return string[] */
    public static function slugs(): array
    {
        return array_keys(self::all());
    }

    public static function exists(string $slug): bool
    {
        return isset(self::all()[$slug]);
    }

    /** @return array<string, mixed>|null */
    public static function find(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }

    /**
     * Resolve related slugs to [slug => feature] entries, ignoring unknown slugs.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function related(array $feature, int $limit = 3): array
    {
        $related = [];

        foreach ((array) ($feature['related'] ?? []) as $slug) {
            $entry = self::find((string) $slug);
            if ($entry !== null) {
                $related[$slug] = $entry;
            }
            if (count($related) >= $limit) {
                break;
            }
        }

        return $related;
    }

    /**
     * HowTo JSON-LD built from a feature's process steps (AEO-friendly).
     *
     * @return array<string, mixed>
     */
    public static function howToSchema(array $feature): array
    {
        $steps = [];

        foreach ((array) ($feature['process'] ?? []) as $i => $step) {
            $steps[] = [
                '@type' => 'HowToStep',
                'position' => $i + 1,
                'name' => (string) ($step['title'] ?? ''),
                'text' => (string) ($step['desc'] ?? ''),
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'HowTo',
            'name' => 'How '.($feature['name'] ?? 'this feature').' works in Lead365 CRM',
            'description' => (string) ($feature['short'] ?? ''),
            'step' => $steps,
        ];
    }

    /**
     * ItemList JSON-LD of all feature pages (used on /features).
     *
     * @return array<string, mixed>
     */
    public static function itemListSchema(): array
    {
        $items = [];

        foreach (self::all() as $slug => $feature) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => count($items) + 1,
                'name' => (string) ($feature['name'] ?? $slug),
                'url' => url('/features/'.$slug),
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => 'Lead365 CRM features',
            'itemListElement' => $items,
        ];
    }
}
