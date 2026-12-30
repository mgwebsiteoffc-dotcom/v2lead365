<?php

namespace Tests\Unit;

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
}
