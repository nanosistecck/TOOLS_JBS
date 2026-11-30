<?php

namespace Tests\Feature;

use Tests\TestCase;

class DownloadPagesAppearanceTest extends TestCase
{
    public function test_download_pages_use_the_shared_visual_pattern(): void
    {
        $files = [
            'PagesVuejs/Pages/word/savefile.vue',
            'PagesVuejs/Pages/word/conformidadeSavefile.vue',
        ];

        foreach ($files as $file) {
            $source = file_get_contents(resource_path($file));

            $this->assertStringContainsString('glass-panel', $source, $file);
            $this->assertStringContainsString('var(--surface-glass)', $source, $file);
            $this->assertStringContainsString('docs-header', $source, $file);
            $this->assertStringContainsString('docs-alert', $source, $file);
            $this->assertStringNotContainsString('--doc-surface: #ffffff', $source, $file);
        }
    }
}
