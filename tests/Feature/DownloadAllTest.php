<?php

namespace Tests\Feature;

use Tests\TestCase;

class DownloadAllTest extends TestCase
{
    public function test_download_all_uses_individual_links_without_zip(): void
    {
        foreach (['savefile.vue', 'conformidadeSavefile.vue'] as $file) {
            $source = file_get_contents(resource_path("PagesVuejs/Pages/word/{$file}"));

            $this->assertStringContainsString('baixarTodos', $source, $file);
            $this->assertStringContainsString('download_links[arquivo]', $source, $file);
            $this->assertStringContainsString('setTimeout(resolve, 600)', $source, $file);
            $this->assertStringContainsString('arquivos', $source, $file);
            $this->assertStringNotContainsString('ZipArchive', $source, $file);
            $this->assertStringNotContainsString('jszip', $source, $file);
        }
    }
}
