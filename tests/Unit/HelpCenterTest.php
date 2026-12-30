<?php

namespace Tests\Unit;

use App\Support\HelpCenter;
use PHPUnit\Framework\TestCase;

/**
 * Static checks for the help center content (resources/help/articles.json). Deliberately
 * extends the plain PHPUnit TestCase: no application boot and no database. Module keys,
 * route names and icon names are checked against the app by dev-tools/help-check.mjs.
 */
class HelpCenterTest extends TestCase
{
    /** @return array{groups: array<int, array<string, mixed>>, articles: array<int, array<string, mixed>>} */
    private function catalog(): array
    {
        $path = dirname(__DIR__, 2) . '/resources/help/articles.json';
        $decoded = json_decode((string) file_get_contents($path), true);

        $this->assertIsArray($decoded, 'resources/help/articles.json must be valid JSON');

        return $decoded;
    }

    public function test_every_article_belongs_to_a_known_group_and_has_a_unique_slug(): void
    {
        $catalog = $this->catalog();
        $groupKeys = array_column($catalog['groups'], 'key');
        $slugs = [];

        foreach ($catalog['articles'] as $article) {
            $this->assertContains($article['group'], $groupKeys, "Unknown group for {$article['slug']}");
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $article['slug']);
            $this->assertNotContains($article['slug'], $slugs, "Duplicate slug {$article['slug']}");
            $slugs[] = $article['slug'];
        }

        $this->assertSame(count($groupKeys), count(array_unique($groupKeys)), 'Group keys must be unique');
    }

    public function test_every_article_has_a_title_summary_and_at_least_one_step_or_tip(): void
    {
        foreach ($this->catalog()['articles'] as $article) {
            $this->assertNotSame('', trim((string) $article['title']), $article['slug']);
            $this->assertNotSame('', trim((string) $article['summary']), $article['slug']);
            $this->assertNotEmpty($article['sections'], "{$article['slug']} has no sections");

            foreach ($article['sections'] as $section) {
                $this->assertNotSame('', trim((string) $section['heading']), "{$article['slug']} has an untitled section");
                $this->assertGreaterThan(
                    0,
                    count($section['steps'] ?? []) + count($section['tips'] ?? []),
                    "{$article['slug']} › {$section['heading']} is empty"
                );
            }
        }
    }

    public function test_guide_text_is_plain_text_not_markup(): void
    {
        foreach ($this->catalog()['articles'] as $article) {
            $texts = [$article['title'], $article['summary']];
            foreach ($article['sections'] as $section) {
                $texts[] = $section['heading'];
                foreach (array_merge($section['steps'] ?? [], $section['tips'] ?? []) as $line) {
                    $texts[] = $line;
                }
                foreach ($section['chat'] ?? [] as $line) {
                    $this->assertContains($line['who'], ['Lead', 'AI', 'Team'], "Unknown speaker in {$article['slug']}");
                    $texts[] = $line['text'];
                }
            }

            foreach ($texts as $text) {
                $this->assertDoesNotMatchRegularExpression('/[<>]/', (string) $text, "Markup found in {$article['slug']}");
            }
        }
    }

    public function test_module_articles_use_the_module_key_as_slug(): void
    {
        foreach ($this->catalog()['articles'] as $article) {
            if (! empty($article['module'])) {
                $this->assertSame($article['module'], $article['slug'], "Module article {$article['slug']} must use its module key");
            }
        }
    }

    public function test_role_restrictions_use_known_roles_only(): void
    {
        $known = ['admin', 'manager', 'agent'];

        foreach ($this->catalog()['articles'] as $article) {
            foreach ($article['roles'] ?? [] as $role) {
                $this->assertContains($role, $known, "Unknown role {$role} in {$article['slug']}");
            }
        }
    }

    public function test_related_guides_point_to_existing_guides(): void
    {
        $slugs = array_column($this->catalog()['articles'], 'slug');

        foreach ($this->catalog()['articles'] as $article) {
            foreach ($article['related'] ?? [] as $related) {
                $this->assertContains($related, $slugs, "{$article['slug']} links to missing guide {$related}");
            }
        }
    }

    public function test_a_module_article_needs_a_live_module_the_user_can_open(): void
    {
        $article = ['slug' => 'leads', 'module' => 'leads'];
        $live = ['status' => 'live'];

        $this->assertTrue(HelpCenter::allows($article, $live, true, 'agent'));
        $this->assertFalse(HelpCenter::allows($article, $live, false, 'admin'), 'No module access, no article');
        $this->assertFalse(HelpCenter::allows($article, ['status' => 'soon'], true, 'admin'), 'Coming-soon modules stay hidden');
        $this->assertFalse(HelpCenter::allows($article, ['status' => 'app'], true, 'admin'), 'App-only features stay hidden');
        $this->assertFalse(HelpCenter::allows($article, null, true, 'admin'), 'Unknown module stays hidden');
    }

    public function test_an_article_with_roles_needs_one_of_those_roles(): void
    {
        $article = ['slug' => 'payroll', 'module' => 'payroll', 'roles' => ['admin']];
        $live = ['status' => 'live'];

        $this->assertTrue(HelpCenter::allows($article, $live, true, 'admin'));
        $this->assertFalse(HelpCenter::allows($article, $live, true, 'manager'));
        $this->assertFalse(HelpCenter::allows($article, $live, true, 'agent'));
    }

    public function test_a_general_article_is_for_everyone(): void
    {
        $article = ['slug' => 'getting-started', 'group' => 'start'];

        $this->assertTrue(HelpCenter::allows($article, null, false, 'agent'));
        $this->assertTrue(HelpCenter::allows($article, null, false, null));
    }

    public function test_every_live_module_article_is_for_a_live_module(): void
    {
        $modules = require dirname(__DIR__, 2) . '/config/leadflow.php';
        $modules = $modules['modules'] ?? [];

        foreach ($this->catalog()['articles'] as $article) {
            if (empty($article['module'])) {
                continue;
            }
            $this->assertArrayHasKey($article['module'], $modules, "Unknown module {$article['module']}");
            $this->assertSame('live', $modules[$article['module']]['status'] ?? 'live', "{$article['slug']} is for a module that is not live");
        }
    }
}
