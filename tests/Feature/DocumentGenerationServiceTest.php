<?php

namespace Tests\Feature;

use App\Models\DocumentGeneratedFile;
use App\Models\DocumentSubmission;
use App\Models\DocumentTemplate;
use App\Models\User;
use App\Services\DocumentGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class DocumentGenerationServiceTest extends TestCase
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

    private function templateContent(): string
    {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection();
        $section->addText('${nomeProdutor} - ${cpf} - ${diaAbate}');

        $path = tempnam(sys_get_temp_dir(), 'docgen') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);
        $content = file_get_contents($path);
        unlink($path);

        return $content;
    }

    private function makeTemplate(
        User $user,
        string $formType = 'mdb_garantia',
        string $variant = 'limpo',
        string $name = 'MODELO B'
    ): DocumentTemplate {
        $storageFolder = $formType === 'conformidade' ? 'conformidade_ntbr' : 'mdb_garantia';
        $folder = $formType === 'conformidade' ? 'modelos' : "modelos_{$variant}";
        if ($variant === 'limpo' && $formType !== 'conformidade') {
            $folder = 'modelos';
        }
        $path = "users/{$user->id}/{$storageFolder}/{$folder}/{$name}.docx";
        Storage::disk('public')->put($path, $this->templateContent());

        return DocumentTemplate::create([
            'user_id' => $user->id,
            'name' => $name,
            'slug' => "{$user->id}-" . strtolower(str_replace(' ', '-', $name)),
            'form_type' => $formType,
            'variant' => $variant,
            'file_path' => $path,
            'original_name' => "{$name}.docx",
            'tags' => ['nomeProdutor', 'cpf', 'diaAbate'],
            'active' => true,
        ]);
    }

    private function validInput(): array
    {
        return [
            'nomeProdutor' => 'joão silva',
            'cpf' => '123.456.789-00',
            'sif' => '5616',
            'nomeTerra' => 'fazenda boa vista',
            'municipio' => 'belém',
            'estado' => 'pará',
            'totalAbater' => null,
            'dataAbate' => '2026-11-27',
            'dataEmbarque' => '2026-11-28',
            'numeroGTAs' => '123456-N,45658-N',
            'dataAssinatura' => '2026-11-27',
            'modelo' => 'limpo',
        ];
    }

    public function test_generates_into_current_directory_and_persists_submission(): void
    {
        $user = $this->actingUser();
        $this->makeTemplate($user);

        $submission = app(DocumentGenerationService::class)
            ->generate('mdb_garantia', $this->validInput(), 'limpo');

        $path = "users/{$user->id}/mdb_garantia/doc_editados/MODELO B - JOÃO SILVA.docx";
        $this->assertTrue(Storage::disk('public')->exists($path));
        $zip = new \ZipArchive();
        $zip->open(Storage::disk('public')->path($path));
        $this->assertStringContainsString('JOÃO SILVA', strip_tags((string) $zip->getFromName('word/document.xml')));
        $zip->close();
        $this->assertNotNull($submission);
        $this->assertSame('ready', $submission->status);
        $this->assertSame('JOÃO SILVA', $submission->values['nomeProdutor']);
        $this->assertSame(1, DocumentGeneratedFile::count());
    }

    public function test_invalid_input_does_not_delete_existing_files(): void
    {
        $user = $this->actingUser();
        $this->makeTemplate($user);
        $old = "users/{$user->id}/mdb_garantia/doc_editados/ANTIGO.docx";
        Storage::disk('public')->put($old, 'conteúdo antigo');

        $input = $this->validInput();
        $input['nomeProdutor'] = '';

        try {
            app(DocumentGenerationService::class)->generate('mdb_garantia', $input, 'limpo');
            $this->fail('Era esperada ValidationException');
        } catch (ValidationException) {
            $this->assertTrue(Storage::disk('public')->exists($old));
        }
    }

    public function test_database_failure_does_not_block_generation(): void
    {
        $user = $this->actingUser();
        $this->makeTemplate($user);

        $failOnce = true;
        DocumentSubmission::creating(function () use (&$failOnce) {
            if ($failOnce) {
                $failOnce = false;
                throw new \RuntimeException('Falha simulada ao gravar no banco.');
            }
        });

        $submission = app(DocumentGenerationService::class)
            ->generate('mdb_garantia', $this->validInput(), 'limpo');

        $path = "users/{$user->id}/mdb_garantia/doc_editados/MODELO B - JOÃO SILVA.docx";
        $this->assertTrue(Storage::disk('public')->exists($path));
        $this->assertNull($submission);
    }

    public function test_generation_failure_keeps_old_files(): void
    {
        $user = $this->actingUser();
        $template = $this->makeTemplate($user);
        $template->update(['file_path' => 'users/1/mdb_garantia/modelos/INEXISTENTE.docx']);
        $old = "users/{$user->id}/mdb_garantia/doc_editados/ANTIGO.docx";
        Storage::disk('public')->put($old, 'conteúdo antigo');

        $this->expectException(\RuntimeException::class);

        try {
            app(DocumentGenerationService::class)->generate('mdb_garantia', $this->validInput(), 'limpo');
        } finally {
            $this->assertTrue(Storage::disk('public')->exists($old));
        }
    }

    public function test_sanitizes_producer_name(): void
    {
        $user = $this->actingUser();
        $this->makeTemplate($user);
        $input = $this->validInput();
        $input['nomeProdutor'] = '../../../pwn';

        app(DocumentGenerationService::class)->generate('mdb_garantia', $input, 'limpo');

        $base = "users/{$user->id}/mdb_garantia";
        $this->assertTrue(Storage::disk('public')->exists("{$base}/doc_editados/MODELO B - PWN.docx"));
        $this->assertFalse(Storage::disk('public')->exists("users/pwn.docx"));
    }

    public function test_database_failure_on_template_lookup_does_not_block_generation(): void
    {
        $user = $this->actingUser();
        $this->makeTemplate($user);

        $failLookup = true;
        DocumentTemplate::addGlobalScope('test_db_failure', function ($query) use (&$failLookup) {
            if ($failLookup) {
                $failLookup = false;
                throw new \RuntimeException('Falha simulada ao consultar templates.');
            }
        });

        try {
            $submission = app(DocumentGenerationService::class)
                ->generate('mdb_garantia', $this->validInput(), 'limpo');
        } finally {
            $failLookup = false;
        }


        $path = "users/{$user->id}/mdb_garantia/doc_editados/MODELO B - JOÃO SILVA.docx";
        $this->assertTrue(Storage::disk('public')->exists($path));
        $this->assertNotNull($submission);
    }

    public function test_sanitizes_template_name_used_in_paths(): void
    {
        $user = $this->actingUser();
        $template = $this->makeTemplate($user);
        $template->update(['name' => '../MALICIOSO']);

        app(DocumentGenerationService::class)->generate('mdb_garantia', $this->validInput(), 'limpo');

        $base = "users/{$user->id}/mdb_garantia";
        $this->assertFalse(Storage::disk('public')->exists("{$base}/MALICIOSO.docx"));
        $this->assertTrue(Storage::disk('public')->exists("{$base}/doc_editados/MALICIOSO - JOÃO SILVA.docx"));
    }

    public function test_conformidade_keeps_legacy_filename_pattern(): void
    {
        $user = $this->actingUser();
        $this->makeTemplate($user, 'conformidade', 'padrao', 'DECLARAÇÃO');

        app(DocumentGenerationService::class)->generate('conformidade', [
            'gta' => '123-N',
            'nomeProdutor' => 'joão silva',
            'nomeFazenda' => 'fazenda boa vista',
            'municipio' => 'belém',
            'dataAtual' => '2026-11-27',
        ], 'padrao');

        $this->assertTrue(Storage::disk('public')->exists(
            "users/{$user->id}/conformidade_ntbr/doc_editados/DECLARAÇÃO - JOÃO SILVA - 2026.11.27.docx"
        ));
    }
}
