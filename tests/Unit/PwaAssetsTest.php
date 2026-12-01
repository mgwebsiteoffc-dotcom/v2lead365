<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Static checks for the installable-app (PWA) files. Deliberately extends the
 * plain PHPUnit TestCase: no application boot and no database connection.
 */
class PwaAssetsTest extends TestCase
{
    private function publicPath(string $file = ''): string
    {
        return dirname(__DIR__, 2) . '/public' . ($file !== '' ? '/' . $file : '');
    }

    public function test_manifest_has_the_fields_needed_for_installability(): void
    {
        $manifest = json_decode(file_get_contents($this->publicPath('manifest.webmanifest')), true);

        $this->assertIsArray($manifest, 'manifest.webmanifest must be valid JSON');
        $this->assertNotEmpty($manifest['name']);
        $this->assertNotEmpty($manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertStringStartsWith('/', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);

        $sizes = array_column($manifest['icons'], 'sizes');
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));
    }

    public function test_every_manifest_icon_exists_on_disk(): void
    {
        $manifest = json_decode(file_get_contents($this->publicPath('manifest.webmanifest')), true);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists($this->publicPath(ltrim($icon['src'], '/')), $icon['src']);
        }
    }

    public function test_service_worker_precaches_only_existing_files_and_has_a_fetch_handler(): void
    {
        $sw = file_get_contents($this->publicPath('sw.js'));

        $this->assertStringContainsString("addEventListener('fetch'", $sw);
        $this->assertFileExists($this->publicPath('offline.html'));

        preg_match_all("~'(/[^']+\.(?:html|png))'~", $sw, $matches);
        foreach ($matches[1] as $path) {
            $this->assertFileExists($this->publicPath(ltrim($path, '/')), "sw.js precaches missing file {$path}");
        }
    }
}
