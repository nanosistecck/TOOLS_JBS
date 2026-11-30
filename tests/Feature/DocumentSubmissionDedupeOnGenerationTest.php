<?php

namespace Tests\Feature;

use App\Models\DocumentGeneratedFile;
use App\Models\DocumentSubmission;
use App\Models\DocumentTemplate;
use App\Models\User;
use App\Services\DocumentGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class DocumentSubmissionDedupeOnGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function actingUser(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    private function makeTemplate(User $user): DocumentTemplate
    {
        $phpWord = new PhpWord();
        $phpWord->addSection()->addText('${nomeProdutor} ${cpf}');
        $path = tempnam(sys_get_temp_dir(), 'dedupe') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);
        $content = file_get_contents($path);
        unlink($path);

        $storagePath = "users/{$user->id}/mdb_garantia/modelos/MODELO.docx";
        Storage::disk('public')->put($storagePath, $content);

        return DocumentTemplate::create([
            'user_id' => $user->id,
            'name' => 'MODELO',
            'slug' => "{$user->id}-modelo-dedupe",
            'form_type' => 'mdb_garantia',
            'variant' => 'limpo',
            'file_path' => $storagePath,
            'original_name' => 'MODELO.docx',
            'tags' => ['nomeProdutor', 'cpf'],
            'active' => true,
        ]);
    }

    private function input(string $farm, string $producer = 'joão silva'): array
    {
        return [
            'nomeProdutor' => $producer,
            'cpf' => '123.456.789-00',
            'sif' => '5616',
            'nomeTerra' => $farm,
            'municipio' => 'belém',
            'estado' => 'pará',
            'totalAbater' => null,
            'dataAbate' => '2026-11-27',
            'dataEmbarque' => '2026-11-28',
            'numeroGTAs' => '123456-N',
            'dataAssinatura' => '2026-11-27',
            'modelo' => 'limpo',
        ];
    }

    public function test_second_generation_replaces_previous_record(): void
    {
        $user = $this->actingUser();
        $this->makeTemplate($user);

        app(DocumentGenerationService::class)->generate('mdb_garantia', $this->input('fazenda boa'), 'limpo');
        $second = app(DocumentGenerationService::class)->generate('mdb_garantia', $this->input('fazenda boa'), 'limpo');

        $this->assertSame(1, DocumentSubmission::count());
        $this->assertSame($second->id, DocumentSubmission::first()->id);
        $this->assertSame('FAZENDA BOA', DocumentSubmission::first()->values['nomeTerra']);
    }

    public function test_same_producer_different_farm_keeps_both(): void
    {
        $user = $this->actingUser();
        $this->makeTemplate($user);

        app(DocumentGenerationService::class)->generate('mdb_garantia', $this->input('fazenda boa'), 'limpo');
        app(DocumentGenerationService::class)->generate('mdb_garantia', $this->input('fazenda outra'), 'limpo');

        $this->assertSame(2, DocumentSubmission::count());
    }

    public function test_continue_editing_keeps_single_record(): void
    {
        $user = $this->actingUser();
        $this->makeTemplate($user);

        $first = app(DocumentGenerationService::class)->generate('mdb_garantia', $this->input('fazenda boa'), 'limpo');
        $input = $this->input('fazenda boa');
        $input['source_submission_id'] = $first->id;

        $second = app(DocumentGenerationService::class)->generate('mdb_garantia', $input, 'limpo');

        $this->assertSame(1, DocumentSubmission::count());
        $this->assertSame($second->id, DocumentSubmission::first()->id);
        $this->assertNull(DocumentSubmission::first()->source_submission_id);
    }

    public function test_old_generated_files_are_removed(): void
    {
        $user = $this->actingUser();
        $this->makeTemplate($user);

        app(DocumentGenerationService::class)->generate('mdb_garantia', $this->input('fazenda boa'), 'limpo');
        $second = app(DocumentGenerationService::class)->generate('mdb_garantia', $this->input('fazenda boa'), 'limpo');

        $this->assertSame(1, DocumentGeneratedFile::count());
        $this->assertSame($second->id, DocumentGeneratedFile::first()->submission_id);
    }
}
