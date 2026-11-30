<?php

namespace Tests\Feature;

use App\Models\DocumentGeneratedFile;
use App\Models\DocumentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentDownloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    private function user(): User
    {
        return User::factory()->create();
    }

    private function submissionFor(User $user, string $name = 'JOÃO SILVA', string $cpf = '12345678900'): DocumentSubmission
    {
        return DocumentSubmission::create([
            'user_id' => $user->id,
            'form_type' => 'mdb_garantia',
            'producer_name' => $name,
            'producer_cpf' => $cpf,
            'raw_data' => ['nomeProdutor' => mb_strtolower($name), 'cpf' => $cpf],
            'values' => ['nomeProdutor' => $name],
            'status' => 'ready',
        ]);
    }

    private function fileFor(DocumentSubmission $submission): DocumentGeneratedFile
    {
        $path = "users/{$submission->user_id}/mdb_garantia/doc_editados/MODELO B.docx";
        Storage::disk('public')->put($path, 'conteúdo do documento');

        return DocumentGeneratedFile::create([
            'submission_id' => $submission->id,
            'user_id' => $submission->user_id,
            'template_name' => 'MODELO B',
            'file_name' => 'MODELO B.docx',
            'file_path' => $path,
        ]);
    }

    public function test_owner_can_download(): void
    {
        $user = $this->user();
        $file = $this->fileFor($this->submissionFor($user));
        $this->actingAs($user);

        $this->get(route('documentos.download', $file))
            ->assertOk()
            ->assertDownload('MODELO B.docx');
    }

    public function test_other_user_cannot_download(): void
    {
        $file = $this->fileFor($this->submissionFor($this->user()));
        $this->actingAs($this->user());

        $this->get(route('documentos.download', $file))->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $file = $this->fileFor($this->submissionFor($this->user()));

        $this->get(route('documentos.download', $file))->assertRedirect(route('login'));
    }

    public function test_history_search_by_producer_name_and_cpf(): void
    {
        $user = $this->user();
        $this->submissionFor($user, 'JOÃO SILVA', '12345678900');
        $other = $this->submissionFor($this->user(), 'MARIA SOUZA', '99999999999');
        $this->actingAs($user);

        $this->get(route('documentos.historico', ['busca' => 'JOÃO']))
            ->assertInertia(fn ($page) => $page
                ->component('Pages/documents/Historico')
                ->has('submissoes.data', 1)
                ->where('submissoes.data.0.producer_name', 'JOÃO SILVA'));

        $this->get(route('documentos.historico', ['busca' => '99999999999']))
            ->assertInertia(fn ($page) => $page->has('submissoes.data', 0));
    }

    public function test_edit_route_prefills_from_submission(): void
    {
        $user = $this->user();
        $submission = $this->submissionFor($user);
        $this->actingAs($user);

        $this->get(route('documentos.editar', $submission))
            ->assertInertia(fn ($page) => $page
                ->component('Pages/word/index')
                ->where('edicao.raw_data.nomeProdutor', 'joão silva')
                ->where('edicao.id', $submission->id));
    }

    public function test_legacy_storage_route_rejects_other_users_path(): void
    {
        $owner = $this->user();
        $this->fileFor($this->submissionFor($owner));
        $this->actingAs($this->user());

        $this->get('/storage/users/' . $owner->id . '/mdb_garantia/doc_editados/MODELO B.docx')
            ->assertForbidden();
    }

    public function test_legacy_storage_route_requires_auth(): void
    {
        $this->get('/storage/users/1/mdb_garantia/doc_editados/MODELO B.docx')
            ->assertRedirect(route('login'));
    }
}
