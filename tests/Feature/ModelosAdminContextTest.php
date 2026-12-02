<?php

namespace Tests\Feature;

use Tests\TestCase;

class ModelosAdminContextTest extends TestCase
{
    private function source(): string
    {
        return file_get_contents(resource_path('PagesVuejs/Pages/documents/Modelos.vue'));
    }

    public function test_component_accepts_admin_context_props(): void
    {
        $source = $this->source();

        $this->assertStringContainsString('alvo:', $source);
        $this->assertStringContainsString('base_rota:', $source);
        $this->assertStringContainsString("url('store')", $source);
        $this->assertStringContainsString('Voltar aos usuários', $source);
    }

    public function test_edit_submits_post_with_method_spoofing(): void
    {
        $source = $this->source();

        $this->assertStringContainsString("_method: 'put'", $source);
        $this->assertStringNotContainsString('edicao.put(', $source);
    }
}
