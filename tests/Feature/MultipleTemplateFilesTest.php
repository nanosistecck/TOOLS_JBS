<?php

namespace Tests\Feature;

use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateFile;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentGenerationService;
use App\Services\TemplateFilesBackfill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class MultipleTemplateFilesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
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

    private function docxContent(): string
    {
        $phpWord = new PhpWord();
        $phpWord->addSection()->addText('${nomeProdutor}');
        $path = tempnam(sys_get_temp_dir(), 'multitpl') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);
        $content = file_get_contents($path);
        unlink($path);

        return $content;
    }

    private function docxUpload(string $name): UploadedFile
    {
        return UploadedFile::fake()
            ->createWithContent($name, $this->docxContent())
            ->mimeType('application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    }

    private function makeTemplate(User $user, string $name = 'MODELO'): DocumentTemplate
    {
        $path = "users/{$user->id}/mdb_garantia/modelos/{$name}.docx";
        Storage::disk('public')->put($path, $this->docxContent());

        return DocumentTemplate::create([
            'user_id' => $user->id,
            'name' => $name,
            'slug' => "{$user->id}-{$name}",
            'form_type' => 'mdb_garantia',
            'variant' => 'limpo',
            'file_path' => $path,
            'original_name' => "{$name}.docx",
            'tags' => ['nomeProdutor'],
            'active' => true,
            'uploaded_by' => $user->id,
        ]);
    }

    public function test_backfill_creates_one_file_row_per_existing_template(): void
    {
        $this->assertTrue(class_exists(TemplateFilesBackfill::class));
        $user = User::factory()->create();
        $template = $this->makeTemplate($user);

        app(TemplateFilesBackfill::class)->run();

        $this->assertSame(1, DocumentTemplateFile::where('template_id', $template->id)->count());
        $this->assertSame($template->file_path, DocumentTemplateFile::first()->file_path);
    }

    public function test_store_accepts_multiple_files_for_one_template(): void
    {
        $user = $this->userWithPermission();

        $this->post(route('documentos.modelos.store'), [
            'name' => 'PACOTE',
            'form_type' => 'mdb_garantia',
            'variant' => 'limpo',
            'file' => $this->docxUpload('principal.docx'),
            'files' => [$this->docxUpload('segundo.docx'), $this->docxUpload('terceiro.docx')],
        ])->assertRedirect(route('documentos.modelos'));

        $template = DocumentTemplate::where('user_id', $user->id)->where('name', 'PACOTE')->firstOrFail();
        $this->assertSame(3, DocumentTemplateFile::where('template_id', $template->id)->count());
    }

    public function test_generation_creates_one_output_per_file(): void
    {
        $user = $this->userWithPermission();
        $template = $this->makeTemplate($user);

        foreach (['A', 'B'] as $name) {
            $path = "users/{$user->id}/mdb_garantia/modelos/{$name}.docx";
            Storage::disk('public')->put($path, $this->docxContent());
            DocumentTemplateFile::create([
                'user_id' => $user->id,
                'template_id' => $template->id,
                'file_path' => $path,
                'original_name' => "{$name}.docx",
                'tags' => ['nomeProdutor'],
            ]);
        }

        app(DocumentGenerationService::class)->generate('mdb_garantia', [
            'nomeProdutor' => 'joão silva',
            'cpf' => '123.456.789-00',
            'sif' => '5616',
            'nomeTerra' => 'fazenda a',
            'municipio' => 'belém',
            'estado' => 'pará',
            'dataAssinatura' => '2026-11-27',
            'modelo' => 'limpo',
            'modelo_id' => $template->id,
            'frigorifico' => '',
            'totalAbater' => '',
            'numeroGTAs' => '',
        ], 'limpo');

        $files = Storage::disk('public')->files("users/{$user->id}/mdb_garantia/doc_editados");
        $this->assertCount(2, $files);
        $this->assertStringContainsString('A - JOÃO SILVA.docx', $files[0] . '|' . ($files[1] ?? ''));
        $this->assertStringContainsString('B - JOÃO SILVA.docx', $files[0] . '|' . ($files[1] ?? ''));
    }

    public function test_model_manager_ui_supports_multiple_files(): void
    {
        $source = file_get_contents(resource_path('PagesVuejs/Pages/documents/Modelos.vue'));

        $this->assertStringContainsString('multiple', $source);
        $this->assertStringContainsString('upload.files', $source);
        $this->assertStringContainsString('aoSelecionarArquivos($event, edicao)', $source);
        // A rota agora é montada pelo helper url(), que alterna entre o contexto pessoal e o administrativo.
        $this->assertStringContainsString("url('arquivos.destroy'", $source);
    }

    public function test_file_removal_requires_template_owner(): void
    {
        $owner = $this->userWithPermission();
        $template = $this->makeTemplate($owner);
        $path = "users/{$owner->id}/mdb_garantia/modelos/FILE.docx";
        Storage::disk('public')->put($path, $this->docxContent());
        $file = DocumentTemplateFile::create([
            'user_id' => $owner->id,
            'template_id' => $template->id,
            'file_path' => $path,
            'original_name' => 'FILE.docx',
        ]);

        $other = User::factory()->create();
        $permission = Permission::firstOrCreate(['name' => 'documents.templates.manage']);
        $role = Role::firstOrCreate(['name' => 'gestor-modelos']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $other->assignRole($role);

        $this->actingAs($other->fresh())
            ->delete(route('documentos.modelos.arquivos.destroy', [$template, $file]))
            ->assertNotFound();

        $this->actingAs($owner)
            ->delete(route('documentos.modelos.arquivos.destroy', [$template, $file]))
            ->assertRedirect(route('documentos.modelos'));

        $this->assertNull($file->fresh());
    }
}
