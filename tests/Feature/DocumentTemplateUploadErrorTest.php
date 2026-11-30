<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DocumentTemplateUploadErrorTest extends TestCase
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

        return $user->fresh();
    }

    public function test_failed_upload_shows_a_clear_message(): void
    {
        $user = $this->userWithPermission();
        $failedFile = new UploadedFile('', 'grande.docx', null, UPLOAD_ERR_INI_SIZE, true);

        $response = $this->actingAs($user)->post(route('documentos.modelos.store'), [
            'name' => 'MODELO GRANDE',
            'form_type' => 'mdb_garantia',
            'variant' => 'real',
            'file' => $failedFile,
        ]);

        $response->assertSessionHasErrors([
            'file' => 'Não foi possível enviar o arquivo. Verifique o tamanho e tente novamente.',
        ]);
    }
}
