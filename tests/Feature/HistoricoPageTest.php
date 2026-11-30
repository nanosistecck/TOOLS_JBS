<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoricoPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_page_keeps_its_route_and_props(): void
    {
        $this->withoutVite();

        $this->actingAs(User::factory()->create())
            ->get('/documentos/historico')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pages/documents/Historico')
                ->has('busca')
                ->has('tipo')
                ->has('submissoes')
                ->has('canManage'));
    }

    public function test_history_page_uses_the_same_theme_pattern(): void
    {
        $source = file_get_contents(resource_path('PagesVuejs/Pages/documents/Historico.vue'));

        $this->assertStringContainsString('glass-panel', $source);
        $this->assertStringContainsString('var(--surface-glass)', $source);
        $this->assertStringContainsString('Filtros', $source);
        $this->assertStringContainsString('docs-footer', $source);
        $this->assertStringContainsString('--bs-table-bg: transparent', $source);
        $this->assertStringNotContainsString('--doc-surface: #ffffff', $source);
    }
}
