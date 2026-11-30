<?php

namespace Tests\Feature;

use App\Models\DocumentTemplate;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class DocumentTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    private function templateContent(): string
    {
        $phpWord = new PhpWord();
        $phpWord->addSection()->addText('${nomeProdutor} ${cpf}');
        $path = tempnam(sys_get_temp_dir(), 'tpltest') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);
        $content = file_get_contents($path);
        unlink($path);
        return $content;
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

    public function test_import_registers_without_moving_files(): void
    {
        $user = User::factory()->create();
        $path = "users/{$user->id}/mdb_garantia/modelos/MODELO B.docx";
        Storage::disk('public')->put($path, $this->templateContent());

        $this->artisan('documents:import-legacy')->assertExitCode(0);

        $template = DocumentTemplate::where('user_id', $user->id)->first();
        $this->assertNotNull($template);
        $this->assertSame($path, $template->file_path);
        $this->assertContains('nomeProdutor', $template->tags);
        $this->assertTrue(Storage::disk('public')->exists($path));
    }

    public function test_import_is_idempotent(): void
    {
        $user = User::factory()->create();
        Storage::disk('public')->put(
            "users/{$user->id}/mdb_garantia/modelos/MODELO B.docx",
            $this->templateContent()
        );

        $this->artisan('documents:import-legacy');
        $this->artisan('documents:import-legacy');

        $this->assertSame(1, DocumentTemplate::where('user_id', $user->id)->count());
    }

    public function test_same_name_different_users_become_separate_records(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        Storage::disk('public')->put("users/{$first->id}/mdb_garantia/modelos/MODELO B.docx", $this->templateContent());
        Storage::disk('public')->put("users/{$second->id}/mdb_garantia/modelos/MODELO B.docx", $this->templateContent());

        $this->artisan('documents:import-legacy');

        $this->assertSame(2, DocumentTemplate::count());
    }

    public function test_import_skips_soft_deleted_slug(): void
    {
        $user = User::factory()->create();
        Storage::disk('public')->put("users/{$user->id}/mdb_garantia/modelos/MODELO B.docx", $this->templateContent());

        $this->artisan('documents:import-legacy');
        DocumentTemplate::forUser($user->id)->first()->delete();
        $this->artisan('documents:import-legacy');

        $this->assertSame(1, DocumentTemplate::withTrashed()->where('user_id', $user->id)->count());
    }

    public function test_only_permission_holder_can_manage(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('documentos.modelos'))->assertForbidden();
        $this->post(route('documentos.modelos.store'), [])->assertForbidden();

        $this->userWithPermission();
        $this->get(route('documentos.modelos'))->assertOk();
    }

    public function test_upload_rejects_non_docx(): void
    {
        $this->userWithPermission();

        $this->post(route('documentos.modelos.store'), [
            'name' => 'Malware',
            'form_type' => 'mdb_garantia',
            'variant' => 'limpo',
            'file' => UploadedFile::fake()->create('malware.exe', 10),
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, DocumentTemplate::count());
    }

    public function test_upload_registers_template(): void
    {
        $user = $this->userWithPermission();

        $this->post(route('documentos.modelos.store'), [
            'name' => 'MODELO NOVO',
            'form_type' => 'mdb_garantia',
            'variant' => 'limpo',
            'file' => UploadedFile::fake()->createWithContent('modelo.docx', $this->templateContent()),
        ])->assertRedirect(route('documentos.modelos'));

        $template = DocumentTemplate::forUser($user->id)->first();
        $this->assertNotNull($template);
        $this->assertTrue(Storage::disk('public')->exists($template->file_path));
        $this->assertContains('nomeProdutor', $template->tags);
    }
}
