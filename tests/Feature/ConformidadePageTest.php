<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ConformidadePageTest extends TestCase
{
    public function test_conformidade_page_keeps_its_route_and_props(): void
    {
        $this->withoutVite();

        $this->actingAs(User::factory()->make())
            ->get('/declaracao-conformidade')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pages/word/conformidade')
                ->has('RotaPost')
                ->has('form_type')
                ->has('form'));
    }

    public function test_conformidade_page_uses_the_shared_visual_pattern(): void
    {
        $source = file_get_contents(resource_path('PagesVuejs/Pages/word/conformidade.vue'));

        $this->assertStringContainsString('glass-panel', $source);
        $this->assertStringContainsString('var(--surface-glass)', $source);
        $this->assertStringContainsString('Identificação', $source);
        $this->assertStringContainsString('Emissão', $source);
        $this->assertStringContainsString('docs-alert', $source);
        $this->assertStringContainsString('docs-footer', $source);
        $this->assertStringNotContainsString('--doc-surface: #ffffff', $source);
    }
}
