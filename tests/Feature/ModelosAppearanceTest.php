<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelosAppearanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_modelos_page_keeps_route_and_props(): void
    {
        $user = User::factory()->create();
        $permission = Permission::firstOrCreate(['name' => 'documents.templates.manage']);
        $role = Role::firstOrCreate(['name' => 'gestor-modelos']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->assignRole($role);

        $this->actingAs($user->fresh())
            ->get('/documentos/modelos')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pages/documents/Modelos')
                ->has('modelos')
                ->has('form_types')
                ->missing('tool_targets'));
    }

    public function test_modelos_page_uses_glass_pattern_and_drop_zone(): void
    {
        $source = file_get_contents(resource_path('PagesVuejs/Pages/documents/Modelos.vue'));

        $this->assertStringContainsString('glass-panel', $source);
        $this->assertStringContainsString('var(--surface-glass)', $source);
        $this->assertStringContainsString('docs-header', $source);
        $this->assertStringContainsString('drop-zone', $source);
        $this->assertStringContainsString('@drop.prevent', $source);
        $this->assertStringContainsString('filtroFerramenta', $source);
        $this->assertStringContainsString('min-width: 140px', $source);
        $this->assertStringNotContainsString('Organizar por ferramenta', $source);
        $this->assertStringNotContainsString('draggable', $source);
        $this->assertStringNotContainsString('--doc-surface: #ffffff', $source);
    }
}
