<?php

namespace Tests\Feature;

use App\Models\DocumentGeneratedFile;
use App\Models\DocumentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentSubmissionDestroyTest extends TestCase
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

    private function submissionFor(User $user, string $name = 'JOÃO SILVA'): DocumentSubmission
    {
        return DocumentSubmission::create([
            'user_id' => $user->id,
            'form_type' => 'mdb_garantia',
            'producer_name' => $name,
            'producer_cpf' => '12345678900',
            'raw_data' => ['nomeProdutor' => $name],
            'values' => ['nomeProdutor' => $name],
            'status' => 'ready',
        ]);
    }

    private function fileFor(DocumentSubmission $submission, bool $createPhysicalFile = true): DocumentGeneratedFile
    {
        $path = "users/{$submission->user_id}/mdb_garantia/doc_editados/MODELO B-{$submission->id}.docx";

        if ($createPhysicalFile) {
            Storage::disk('public')->put($path, 'conteúdo do documento');
        }

        return DocumentGeneratedFile::create([
            'submission_id' => $submission->id,
            'user_id' => $submission->user_id,
            'template_name' => 'MODELO B',
            'file_name' => 'MODELO B.docx',
            'file_path' => $path,
        ]);
    }

    public function test_owner_can_delete_one_submission_and_its_file(): void
    {
        $user = $this->user();
        $submission = $this->submissionFor($user);
        $file = $this->fileFor($submission);

        $response = $this->actingAs($user)->delete(route('documentos.destroy', $submission));

        $response->assertRedirect(route('documentos.historico'));
        $this->assertDatabaseMissing('document_submissions', ['id' => $submission->id]);
        $this->assertDatabaseMissing('document_generated_files', ['id' => $file->id]);
        Storage::disk('public')->assertMissing($file->file_path);
    }

    public function test_destroy_ignores_missing_physical_file(): void
    {
        $user = $this->user();
        $submission = $this->submissionFor($user);
        $file = $this->fileFor($submission, false);

        $response = $this->actingAs($user)->delete(route('documentos.destroy', $submission));

        $response->assertRedirect(route('documentos.historico'));
        $this->assertDatabaseMissing('document_submissions', ['id' => $submission->id]);
        $this->assertDatabaseMissing('document_generated_files', ['id' => $file->id]);
    }

    public function test_cannot_delete_another_users_submission(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $submission = $this->submissionFor($owner);
        $this->fileFor($submission);

        $response = $this->actingAs($other)->delete(route('documentos.destroy', $submission));

        $response->assertForbidden();
        $this->assertDatabaseHas('document_submissions', ['id' => $submission->id]);
    }

    public function test_guest_cannot_delete(): void
    {
        $submission = $this->submissionFor($this->user());

        $response = $this->delete(route('documentos.destroy', $submission));

        $response->assertRedirect('/login');
        $this->assertDatabaseHas('document_submissions', ['id' => $submission->id]);
    }

    public function test_destroy_all_removes_every_users_submission(): void
    {
        $user = $this->user();
        $other = $this->user();
        $mine = collect([
            $this->submissionFor($user, 'PRIMEIRO'),
            $this->submissionFor($user, 'SEGUNDO'),
            $this->submissionFor($user, 'TERCEIRO'),
        ]);
        $mine->each(fn (DocumentSubmission $submission) => $this->fileFor($submission));
        $foreign = $this->submissionFor($other, 'ALHEIO');
        $this->fileFor($foreign);

        $response = $this->actingAs($user)->delete(route('documentos.destroyAll') . '?busca=PRIMEIRO');

        $response->assertRedirect(route('documentos.historico'));
        foreach ($mine as $submission) {
            $this->assertDatabaseMissing('document_submissions', ['id' => $submission->id]);
        }
        $this->assertDatabaseHas('document_submissions', ['id' => $foreign->id]);
        $this->assertSame(1, DocumentSubmission::count());
        $response->assertSessionHas('status', '3 registros excluídos.');
    }
}
