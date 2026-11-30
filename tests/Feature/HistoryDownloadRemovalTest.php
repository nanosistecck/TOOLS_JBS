<?php

namespace Tests\Feature;

use Tests\TestCase;

class HistoryDownloadRemovalTest extends TestCase
{
    public function test_download_is_only_offered_after_editing(): void
    {
        $historico = file_get_contents(resource_path('PagesVuejs/Pages/documents/Historico.vue'));
        $this->assertStringNotContainsString('Baixar', $historico);
        $this->assertStringNotContainsString("route('salvar.documentos'", $historico);
        $this->assertStringNotContainsString("route('conformidade.salvar'", $historico);

        $detalhes = file_get_contents(resource_path('PagesVuejs/Pages/documents/Detalhes.vue'));
        $this->assertStringNotContainsString('Baixar', $detalhes);
        $this->assertStringNotContainsString('download_url', $detalhes);

        $savefile = file_get_contents(resource_path('PagesVuejs/Pages/word/savefile.vue'));
        $this->assertStringContainsString('download_links', $savefile);

        $conformidadeSavefile = file_get_contents(resource_path('PagesVuejs/Pages/word/conformidadeSavefile.vue'));
        $this->assertStringContainsString('download_links', $conformidadeSavefile);
    }
}
