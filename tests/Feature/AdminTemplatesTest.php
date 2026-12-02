<?php

namespace Tests\Feature;

use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class AdminTemplatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    private function master(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_master' => true])->save();

        return $user;
    }

    private function owner(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_master' => false])->save();

        return $user;
    }

    private function docx(string $name): UploadedFile
    {
        $phpWord = new PhpWord();
        $phpWord->addSection()->addText('${nomeProdutor}');
        $path = tempnam(sys_get_temp_dir(), 'admintpl') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);
        $content = file_get_contents($path);
        unlink($path);

        return UploadedFile::fake()
            ->createWithContent($name, $content)
            ->mimeType('application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    }

    private function templateFor(User $owner, string $name = 'MODELO'): DocumentTemplate
    {
        $path = "users/{$owner->id}/mdb_garantia/modelos/{$name}.docx";
        Storage::disk('public')->put($path, 'conteudo');

        return DocumentTemplate::create([
            'user_id' => $owner->id,
            'uploaded_by' => $owner->id,
            'name' => $name,
            'slug' => "{$owner->id}-{$name}",
            'form_type' => 'mdb_garantia',
            'variant' => 'limpo',
            'file_path' => $path,
            'original_name' => "{$name}.docx",
            'tags' => ['nomeProdutor'],
            'active' => true,
        ]);
    }

    public function test_master_sees_only_target_user_templates(): void
    {
        $master = $this->master();
        $alvo = $this->owner();
        $terceiro = $this->owner();
        $this->templateFor($alvo, 'DO ALVO');
        $this->templateFor($terceiro, 'DO TERCEIRO');

        $this->actingAs($master)
            ->get(route('admin.modelos', $alvo))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pages/documents/Modelos')
                ->where('alvo.email', $alvo->email)
                ->where('base_rota', 'admin.modelos')
                ->has('modelos', 1)
                ->where('modelos.0.name', 'DO ALVO'));
    }

    public function test_master_uploads_on_behalf_of_user(): void
    {
        $master = $this->master();
        $alvo = $this->owner();

        $this->actingAs($master)
            ->post(route('admin.modelos.store', $alvo), [
                'name' => 'PACOTE ADMIN',
                'form_type' => 'mdb_garantia',
                'variant' => 'limpo',
                'file' => $this->docx('principal.docx'),
                'files' => [$this->docx('segundo.docx')],
            ])
            ->assertRedirect(route('admin.modelos', $alvo));

        $template = DocumentTemplate::where('user_id', $alvo->id)->firstOrFail();
        $this->assertSame($master->id, $template->uploaded_by);
        $this->assertStringStartsWith("users/{$alvo->id}/", $template->file_path);
        $this->assertTrue(Storage::disk('public')->exists($template->file_path));
        $this->assertSame(2, DocumentTemplateFile::where('template_id', $template->id)->count());
    }

    public function test_master_updates_toggles_and_deletes_target_template(): void
    {
        $master = $this->master();
        $alvo = $this->owner();
        $template = $this->templateFor($alvo);

        $this->actingAs($master)
            ->put(route('admin.modelos.update', [$alvo, $template]), ['name' => 'RENOMEADO'])
            ->assertRedirect(route('admin.modelos', $alvo));
        $this->assertSame('RENOMEADO', $template->fresh()->name);

        $this->actingAs($master)
            ->post(route('admin.modelos.toggle', [$alvo, $template]))
            ->assertRedirect(route('admin.modelos', $alvo));
        $this->assertFalse($template->fresh()->active);

        $this->actingAs($master)
            ->delete(route('admin.modelos.destroy', [$alvo, $template]))
            ->assertRedirect(route('admin.modelos', $alvo));
        $this->assertSoftDeleted($template);
    }

    public function test_master_replaces_and_appends_files_via_method_spoofed_post(): void
    {
        $master = $this->master();
        $alvo = $this->owner();
        $template = $this->templateFor($alvo);
        $originalPath = $template->file_path;

        $this->actingAs($master)
            ->post(route('admin.modelos.update', [$alvo, $template]), [
                '_method' => 'put',
                'name' => 'NOVO NOME',
                'file' => $this->docx('substituto.docx'),
                'files' => [$this->docx('anexo.docx')],
            ])
            ->assertRedirect(route('admin.modelos', $alvo));

        $template->refresh();
        $this->assertSame($originalPath, $template->file_path);
        $this->assertSame('substituto.docx', $template->original_name);
        $this->assertSame(1, DocumentTemplateFile::where('template_id', $template->id)->count());
    }

    public function test_master_cannot_touch_template_of_another_user_via_admin_url(): void
    {
        $master = $this->master();
        $alvo = $this->owner();
        $terceiro = $this->owner();
        $template = $this->templateFor($terceiro);
        $file = DocumentTemplateFile::create([
            'user_id' => $terceiro->id,
            'template_id' => $template->id,
            'file_path' => 'users/' . $terceiro->id . '/arquivo.docx',
            'original_name' => 'arquivo.docx',
        ]);

        $this->actingAs($master);
        $this->get(route('admin.modelos.editar', [$alvo, $template]))->assertNotFound();
        $this->put(route('admin.modelos.update', [$alvo, $template]), ['name' => 'X'])->assertNotFound();
        $this->post(route('admin.modelos.toggle', [$alvo, $template]))->assertNotFound();
        $this->delete(route('admin.modelos.destroy', [$alvo, $template]))->assertNotFound();
        $this->delete(route('admin.modelos.arquivos.destroy', [$alvo, $template, $file]))->assertNotFound();
    }

    public function test_master_still_cannot_use_personal_route_for_target_template(): void
    {
        $master = $this->master();
        $alvo = $this->owner();
        $template = $this->templateFor($alvo);

        $this->actingAs($master)
            ->get(route('documentos.modelos.editar', $template))
            ->assertNotFound();
    }

    public function test_non_master_cannot_access_any_admin_template_action(): void
    {
        $this->master();
        $owner = $this->owner();
        $template = $this->templateFor($owner);
        $file = DocumentTemplateFile::create([
            'user_id' => $owner->id,
            'template_id' => $template->id,
            'file_path' => "users/{$owner->id}/anexo.docx",
            'original_name' => 'anexo.docx',
        ]);

        $this->actingAs($owner);
        $this->get(route('admin.modelos', $owner))->assertForbidden();
        $this->get(route('admin.modelos.editar', [$owner, $template]))->assertForbidden();
        $this->post(route('admin.modelos.store', $owner), [])->assertForbidden();
        $this->put(route('admin.modelos.update', [$owner, $template]), [])->assertForbidden();
        $this->post(route('admin.modelos.toggle', [$owner, $template]))->assertForbidden();
        $this->delete(route('admin.modelos.destroy', [$owner, $template]))->assertForbidden();
        $this->delete(route('admin.modelos.arquivos.destroy', [$owner, $template, $file]))->assertForbidden();
        $this->assertFalse($template->fresh()->trashed());
        $this->assertNotNull($file->fresh());
    }

    public function test_master_removes_only_files_belonging_to_selected_template(): void
    {
        $master = $this->master();
        $owner = $this->owner();
        $template = $this->templateFor($owner);
        $other = $this->templateFor($owner, 'OUTRO');
        $file = DocumentTemplateFile::create([
            'user_id' => $owner->id,
            'template_id' => $template->id,
            'file_path' => "users/{$owner->id}/anexo.docx",
            'original_name' => 'anexo.docx',
        ]);
        Storage::disk('public')->put($file->file_path, 'backup');

        $this->actingAs($master);
        $this->delete(route('admin.modelos.arquivos.destroy', [$owner, $other, $file]))->assertNotFound();
        $this->assertNotNull($file->fresh());
        $this->delete(route('admin.modelos.arquivos.destroy', [$owner, $template, $file]))
            ->assertRedirect(route('admin.modelos', $owner));
        $this->assertNull($file->fresh());
        Storage::disk('public')->assertExists($file->file_path);
        $this->actingAs($owner)->get(route('documentos.modelos'))
            ->assertInertia(fn (Assert $page) => $page->has('modelos', 2));
    }

    public function test_admin_screen_does_not_expose_submissions(): void
    {
        $master = $this->master();
        $alvo = $this->owner();

        $this->actingAs($master)
            ->get(route('admin.modelos', $alvo))
            ->assertInertia(fn (Assert $page) => $page->missing('submissoes'));
    }
}
