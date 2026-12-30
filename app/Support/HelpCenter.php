<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * The in-app help center: how-to guides for every module and for business setup.
 *
 * Content lives in resources/help/articles.json (checked by dev-tools/help-check.mjs).
 * A module article uses the module key as its slug, opens the module's sidebar page and
 * is only shown to a user who can open that module. An article can also name the roles
 * allowed to read it (for example team and billing pages for admins).
 */
class HelpCenter
{
    /** @var array{groups: array<int, array<string, mixed>>, articles: array<int, array<string, mixed>>}|null */
    private static ?array $catalog = null;

    /** @return array{groups: array<int, array<string, mixed>>, articles: array<int, array<string, mixed>>} */
    public static function catalog(): array
    {
        if (self::$catalog === null) {
            $path = resource_path('help/articles.json');
            $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
            self::$catalog = is_array($decoded)
                ? ['groups' => (array) ($decoded['groups'] ?? []), 'articles' => (array) ($decoded['articles'] ?? [])]
                : ['groups' => [], 'articles' => []];
        }

        return self::$catalog;
    }

    /**
     * Groups with the articles this user can read, in catalogue order. Empty groups are left out.
     *
     * @return array<int, array{key: string, label: string, description: string, articles: array<int, array<string, mixed>>}>
     */
    public static function groupsFor(User $user): array
    {
        $catalog = self::catalog();
        $groups = [];

        foreach ($catalog['groups'] as $group) {
            $articles = [];
            foreach ($catalog['articles'] as $article) {
                if (($article['group'] ?? null) === ($group['key'] ?? null) && self::visible($article, $user)) {
                    $articles[] = self::present($article, $user);
                }
            }

            if ($articles !== []) {
                $groups[] = [
                    'key' => (string) $group['key'],
                    'label' => (string) $group['label'],
                    'description' => (string) ($group['description'] ?? ''),
                    'articles' => $articles,
                ];
            }
        }

        return $groups;
    }

    /**
     * Modules that are not built yet (status "soon"), for the index page only. They have no
     * guide until they are live. Shown to users whose role the module is planned for.
     *
     * @return array<int, array{key: string, label: string, description: string, icon: string}>
     */
    public static function comingSoon(User $user): array
    {
        $items = [];
        foreach ((array) config('leadflow.modules', []) as $key => $module) {
            if (! is_array($module) || ($module['status'] ?? null) !== 'soon') {
                continue;
            }
            $roles = (array) ($module['roles'] ?? []);
            if (! $user->isAdmin() && ! in_array($user->role, $roles, true)) {
                continue;
            }
            $items[] = [
                'key' => (string) $key,
                'label' => (string) ($module['label'] ?? $key),
                'description' => (string) ($module['description'] ?? ''),
                'icon' => (string) ($module['icon'] ?? 'grid'),
            ];
        }

        return $items;
    }

    /** One article for this user, or null when the slug is unknown or hidden from them. */
    public static function find(string $slug, User $user): ?array
    {
        foreach (self::catalog()['articles'] as $article) {
            if (($article['slug'] ?? null) === $slug && self::visible($article, $user)) {
                return self::present($article, $user);
            }
        }

        return null;
    }

    /**
     * The module article for the page the user is on, or null when the page has none
     * (or the user cannot open that module).
     */
    public static function slugForRoute(?string $routeName, User $user): ?string
    {
        if ($routeName === null || $routeName === '') {
            return null;
        }

        foreach ((array) config('leadflow.menu_groups', []) as $group) {
            foreach ((array) ($group['modules'] ?? []) as $key) {
                $module = config("leadflow.modules.{$key}");
                if (! is_array($module) || empty($module['nav'])) {
                    continue;
                }

                $nav = (string) $module['nav'][0];
                $dot = strrpos($nav, '.');
                $base = $dot === false ? $nav : substr($nav, 0, $dot);

                if ($routeName === $nav || str_starts_with($routeName, $base . '.')) {
                    return self::find((string) $key, $user) !== null ? (string) $key : null;
                }
            }
        }

        return null;
    }

    private static function visible(array $article, User $user): bool
    {
        $module = empty($article['module']) ? null : config('leadflow.modules.' . $article['module']);
        $canAccess = empty($article['module']) || $user->canAccessModule((string) $article['module']);

        return self::allows($article, is_array($module) ? $module : null, $canAccess, $user->role);
    }

    /**
     * The visibility rule, free of database lookups so it can be unit tested.
     * A module article needs a live module the user can open. An article with roles
     * needs one of those roles. An article with neither is for everyone.
     *
     * @param  array<string, mixed>|null  $module  The config entry for the article's module, if any.
     */
    public static function allows(array $article, ?array $module, bool $canAccessModule, ?string $role): bool
    {
        if (! empty($article['module'])) {
            if ($module === null || ($module['status'] ?? 'live') !== 'live') {
                return false;
            }
            if (! $canAccessModule) {
                return false;
            }
        }

        $roles = (array) ($article['roles'] ?? []);

        return $roles === [] || in_array($role, $roles, true);
    }

    /** Adds what the views need: the sidebar path, the page link, the group name and a search text. */
    private static function present(array $article, User $user): array
    {
        $moduleKey = isset($article['module']) ? (string) $article['module'] : null;
        $module = $moduleKey !== null ? config('leadflow.modules.' . $moduleKey) : null;
        $nav = is_array($module) ? ($module['nav'] ?? null) : null;

        $openRoute = $article['open'] ?? (is_array($nav) ? (string) $nav[0] : null);
        $openLabel = $article['open_label'] ?? (is_array($nav) ? 'Open ' . $nav[1] : null);
        $groupLabel = self::groupLabelOf($article);
        $where = is_array($nav) && $groupLabel !== ''
            ? 'Sidebar → ' . $groupLabel . ' → ' . $nav[1]
            : null;

        $searchParts = [$article['title'] ?? '', $article['summary'] ?? '', $groupLabel];
        foreach ((array) ($article['sections'] ?? []) as $section) {
            $searchParts[] = (string) ($section['heading'] ?? '');
            foreach ([...(array) ($section['steps'] ?? []), ...(array) ($section['tips'] ?? [])] as $line) {
                $searchParts[] = (string) $line;
            }
            foreach ((array) ($section['chat'] ?? []) as $line) {
                $searchParts[] = (string) ($line['text'] ?? '');
            }
        }

        return [
            'slug' => (string) $article['slug'],
            'group' => (string) $article['group'],
            'group_label' => $groupLabel,
            'title' => (string) $article['title'],
            'summary' => (string) $article['summary'],
            'icon' => (string) ($article['icon'] ?? (is_array($module) ? ($module['icon'] ?? 'grid') : 'grid')),
            'sections' => (array) ($article['sections'] ?? []),
            'related' => self::relatedFor($article, $user),
            'where' => $where,
            'open_url' => $openRoute !== null && Route::has($openRoute) ? route($openRoute) : null,
            'open_label' => $openLabel,
            'search' => mb_strtolower(implode(' ', array_filter($searchParts, fn ($p) => $p !== ''))),
        ];
    }

    /** Other guides this guide points to, limited to the ones this user can read. */
    private static function relatedFor(array $article, User $user): array
    {
        $items = [];
        foreach ((array) ($article['related'] ?? []) as $slug) {
            foreach (self::catalog()['articles'] as $other) {
                if (($other['slug'] ?? null) === $slug && self::visible($other, $user)) {
                    $items[] = ['slug' => (string) $other['slug'], 'title' => (string) $other['title']];
                    break;
                }
            }
        }

        return $items;
    }

    private static function groupLabelOf(array $article): string
    {
        foreach (self::catalog()['groups'] as $group) {
            if (($group['key'] ?? null) === ($article['group'] ?? null)) {
                return (string) ($group['label'] ?? '');
            }
        }

        return '';
    }
}
