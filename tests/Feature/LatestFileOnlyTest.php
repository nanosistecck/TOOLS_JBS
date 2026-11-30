<?php

namespace Tests\Feature;

use App\Models\DocumentSubmission;
use App\Models\DocumentTemplate;
use App\Models\User;
use App\Services\DocumentGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class LatestFileOnlyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function templateContent(): string
    {
        $phpWord = new PhpWord();
        $phpWord->addSection()->addText('${nomeProdutor}');
        $path = tempnam(sys_get_temp_dir(), 'docgen') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);
        $content = file_get_contents($path);
        unlink($path);

        return $content;
    }

    private function input(string $producer): array
    {
        return [
            'nomeProdutor' => $producer,
            'cpf' => '123.456.789-00',
            'sif' => '5616',
            'nomeTerra' => 'fazenda boa vista',
            'municipio' => 'belém',
            'estado' => 'pará',
            'dataAbate' => '2026-11-27',
            'dataEmbarque' => '2026-11-26',
            'numeroGTAs' => '123456-N',
            'dataAssinatura' => '2026-11-27',
            'modelo' => 'limpo',
        ];
    }

    public function test_only_the_latest_generated_file_is_kept_and_history_records_remain(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $templatePath = "users/{$user->id}/mdb_garantia/modelos/MODELO B.docx";
        Storage::disk('public')->put($templatePath, $this->templateContent());
        DocumentTemplate::create([
            'user_id' => $user->id,
            'name' => 'MODELO B',
            'slug' => "{$user->id}-modelo-b",
            'form_type' => 'mdb_garantia',
            'variant' => 'limpo',
            'file_path' => $templatePath,
            'original_name' => 'MODELO B.docx',
            'tags' => ['nomeProdutor'],
            'active' => true,
        ]);

        $service = app(DocumentGenerationService::class);
        $service->generate('mdb_garantia', $this->input('primeiro produtor'), 'limpo');
        $service->generate('mdb_garantia', $this->input('segundo produtor'), 'limpo');

        $dir = "users/{$user->id}/mdb_garantia/doc_editados";
        $files = Storage::disk('public')->files($dir);

        $this->assertCount(1, $files);
        $this->assertStringContainsString('SEGUNDO PRODUTOR', $files[0]);
        $this->assertSame(2, DocumentSubmission::forUser($user->id)->count());
    }
}
