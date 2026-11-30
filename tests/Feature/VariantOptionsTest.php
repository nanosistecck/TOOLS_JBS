<?php

namespace Tests\Feature;

use App\Models\DocumentTemplate;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VariantOptionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function userWithPermission(): User
    {
        $user = User::factory()->create();
        $permission = Permission::firstOrCreate(['name' => 'documents.templates.manage']);
        $role = Role::firstOrCreate(['name' => 'gestor-modelos']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->assignRole($role);
        $this->actingAs($user->fresh());

        return $user;
    }

    private function templateFor(User $user, string $variant): DocumentTemplate
    {
        return DocumentTemplate::create([
            'user_id' => $user->id,
            'name' => "Modelo {$variant}",
            'slug' => "modelo-{$variant}-" . DocumentTemplate::count(),
            'form_type' => 'mdb_garantia',
            'variant' => $variant,
            'file_path' => "users/{$user->id}/mdb_garantia/modelos/modelo.docx",
            'original_name' => 'modelo.docx',
            'active' => true,
        ]);
    }

    public function test_storage_folder_for_config_variant(): void
    {
        $this->assertSame('modelos_g', DocumentTemplate::storageFolderFor('mdb_garantia', 'ass_g'));
    }

    public function test_storage_folder_for_custom_variant(): void
    {
        $this->assertSame(
            'modelos-minha-variante',
            DocumentTemplate::storageFolderFor('mdb_garantia', 'Minha Variante!')
        );
    }

    public function test_storage_folder_for_empty_slug(): void
    {
        $this->assertSame('modelos', DocumentTemplate::storageFolderFor('mdb_garantia', '!!!'));
    }

    public function test_variant_options_only_include_user_variants(): void
    {
        $user = $this->userWithPermission();
        $this->templateFor($user, 'ass_g');
        $this->templateFor($user, 'nova');
        $this->templateFor($user, 'nova');

        $response = $this->get(route('documentos.modelos'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Pages/documents/Modelos')
            ->where('variant_options.mdb_garantia', ['ass_g', 'nova']));
    }

    public function test_index_does_not_send_tool_targets(): void
    {
        $user = $this->userWithPermission();

        $response = $this->get(route('documentos.modelos'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->missing('tool_targets'));
    }
}
