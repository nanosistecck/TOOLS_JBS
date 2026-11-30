<?php

namespace Tests\Feature;

use App\Models\DocumentTemplate;
use App\Models\User;
use App\Services\DocumentGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class CustomVariantGenerationTest extends TestCase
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
        $phpWord->addSection()->addText('${nomeProdutor} - ${cpf}');

        $path = tempnam(sys_get_temp_dir(), 'variant') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);
        $content = file_get_contents($path);
        unlink($path);

        return $content;
    }

    private function makeCustomTemplate(User $user, string $variant): DocumentTemplate
    {
        $folder = DocumentTemplate::storageFolderFor('mdb_garantia', $variant);
        $path = "users/{$user->id}/mdb_garantia/{$folder}/MODELO NOVO.docx";
        Storage::disk('public')->put($path, $this->templateContent());

        return DocumentTemplate::create([
            'user_id' => $user->id,
            'name' => 'MODELO NOVO',
            'slug' => "modelo-novo-{$variant}",
            'form_type' => 'mdb_garantia',
            'variant' => $variant,
            'file_path' => $path,
            'original_name' => 'MODELO NOVO.docx',
            'tags' => ['nomeProdutor', 'cpf'],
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
            'modelo' => 'nova',
        ];
    }

    public function test_generation_accepts_custom_variant_from_own_model(): void
    {
        $user = $this->actingUser();
        $template = $this->makeCustomTemplate($user, 'nova');

        $submission = app(DocumentGenerationService::class)
            ->generate('mdb_garantia', $this->validInput(), 'nova');

        $this->assertNotNull($submission);
        $this->assertSame('ready', $submission->status);
        $this->assertTrue(Storage::disk('public')->exists(
            "users/{$user->id}/mdb_garantia/doc_editados/MODELO NOVO - JOÃO SILVA.docx"
        ));
        $this->assertTrue($template->fresh()->exists());
    }

    public function test_generation_rejects_variant_without_own_model(): void
    {
        $this->actingUser();

        try {
            app(DocumentGenerationService::class)
                ->generate('mdb_garantia', $this->validInput(), 'inexistente');
            $this->fail('Era esperada ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('modelo', $e->errors());
            $this->assertStringContainsString('Modelo inválido.', $e->getMessage());
        }
    }
}
