<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class EditDocFormTest extends TestCase
{
    public function test_edit_doc_page_keeps_its_route_and_props(): void
    {
        $this->withoutVite();

        $this->actingAs(User::factory()->make())
            ->get('/editardoc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pages/word/index')
                ->has('RotaPost')
                ->has('form')
                ->has('defaults'));
    }

    public function test_edit_doc_form_uses_theme_tokens_and_grouped_sections(): void
    {
        $source = file_get_contents(resource_path('PagesVuejs/Pages/word/index.vue'));

        $this->assertStringContainsString('glass-panel', $source);
        $this->assertStringContainsString('var(--surface-glass)', $source);
        $this->assertStringContainsString('Produtor e terra', $source);
        $this->assertStringContainsString('Abate e embarque', $source);
        $this->assertStringContainsString('Emissão', $source);
        $this->assertStringNotContainsString('--doc-surface: #ffffff', $source);
    }
}
