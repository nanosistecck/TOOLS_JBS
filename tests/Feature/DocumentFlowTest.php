<?php

namespace Tests\Feature;

use App\Models\DocumentGeneratedFile;
use App\Models\DocumentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class DocumentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
    }

    private function templateContent(): string
    {
        $phpWord = new PhpWord();
        $phpWord->addSection()->addText('${nomeProdutor} - ${cpf}');
        $path = tempnam(sys_get_temp_dir(), 'flow') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);
        $content = file_get_contents($path);
        unlink($path);
        return $content;
    }

    private function makeTemplate(string $formType = 'mdb_garantia', string $variant = 'limpo', string $name = 'MODELO B'): void
    {
        $folder = $formType === 'conformidade'
            ? 'conformidade_ntbr/modelos'
            : ($variant === 'limpo' ? 'mdb_garantia/modelos' : "mdb_garantia/modelos_{$variant}");
        Storage::disk('public')->put(
            "users/" . auth()->id() . "/{$folder}/{$name}.docx",
            $this->templateContent()
        );
    }

    private function garantiaPayload(): array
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

    public function test_post_to_gerar_documentos_creates_submission_and_redirects(): void
    {
        $this->makeTemplate();

        $response = $this->post(route('gerar.documentos'), $this->garantiaPayload());

        $response->assertRedirect(route('salvar.documentos'));
        $this->assertDatabaseHas('document_submissions', [
            'user_id' => auth()->id(),
            'form_type' => 'mdb_garantia',
            'producer_name' => 'JOÃO SILVA',
            'status' => 'ready',
        ]);
        $this->assertTrue(Storage::disk('public')->exists(
            'users/' . auth()->id() . '/mdb_garantia/doc_editados/MODELO B - JOÃO SILVA.docx'
        ));
    }

    public function test_conformidade_flow_keeps_redirect_and_pattern(): void
    {
        $this->makeTemplate('conformidade', 'padrao', 'DECLARAÇÃO');

        $this->post(route('conformidade.gerar'), [
            'gta' => '123-N',
            'nomeProdutor' => 'joão silva',
            'nomeFazenda' => 'fazenda boa vista',
            'municipio' => 'belém',
            'dataAtual' => '2026-11-27',
        ])->assertRedirect(route('conformidade.salvar'));

        $this->assertTrue(Storage::disk('public')->exists(
            'users/' . auth()->id() . '/conformidade_ntbr/doc_editados/DECLARAÇÃO - JOÃO SILVA - 2026.11.27.docx'
        ));
    }

    public function test_save_file_lists_files_from_database(): void
    {
        $submission = DocumentSubmission::create([
            'user_id' => auth()->id(),
            'form_type' => 'mdb_garantia',
            'producer_name' => 'JOÃO SILVA',
            'raw_data' => [],
            'values' => [],
            'status' => 'ready',
        ]);
        DocumentGeneratedFile::create([
            'submission_id' => $submission->id,
            'user_id' => auth()->id(),
            'template_name' => 'MODELO B',
            'file_name' => 'MODELO B - JOÃO SILVA.docx',
            'file_path' => 'users/' . auth()->id() . '/mdb_garantia/doc_editados/MODELO B - JOÃO SILVA.docx',
        ]);

        $this->get(route('salvar.documentos', ['submissao' => $submission->id]))
            ->assertInertia(fn ($page) => $page
                ->component('Pages/word/savefile')
                ->has('arquivos', 1)
                ->where('arquivos.0', 'MODELO B - JOÃO SILVA.docx'));
    }

    public function test_email_falls_back_to_authenticated_user(): void
    {
        Mail::fake();
        $user = auth()->user();
        $submission = DocumentSubmission::create([
            'user_id' => $user->id,
            'form_type' => 'mdb_garantia',
            'producer_name' => 'JOÃO SILVA',
            'raw_data' => [],
            'values' => [],
            'status' => 'ready',
        ]);
        $path = 'users/' . $user->id . '/mdb_garantia/doc_editados/MODELO B - JOÃO SILVA.docx';
        Storage::disk('public')->put($path, 'conteúdo');
        DocumentGeneratedFile::create([
            'submission_id' => $submission->id,
            'user_id' => $user->id,
            'template_name' => 'MODELO B',
            'file_name' => 'MODELO B - JOÃO SILVA.docx',
            'file_path' => $path,
        ]);

        $this->post(route('enviar.email'), [
            'emailUser' => '',
            'emailSendSelect' => 'Escolha um email',
        ])->assertOk();

        Mail::assertSent(\App\Mail\DocumentsReady::class, fn ($mail) => $mail->hasTo($user->email));
    }

    public function test_continuing_an_edit_keeps_the_source_reference(): void
    {
        $this->makeTemplate();
        $original = DocumentSubmission::create([
            'user_id' => auth()->id(),
            'form_type' => 'mdb_garantia',
            'producer_name' => 'JOÃO SILVA',
            'raw_data' => [],
            'values' => [],
            'status' => 'ready',
        ]);

        $payload = $this->garantiaPayload();
        $payload['source_submission_id'] = $original->id;
        $this->post(route('gerar.documentos'), $payload)->assertRedirect(route('salvar.documentos'));

        $this->assertSame(2, DocumentSubmission::count());
        $this->assertDatabaseHas('document_submissions', [
            'id' => $original->id + 1,
            'source_submission_id' => $original->id,
        ]);
    }

    public function test_frigorifico_is_persisted_in_raw_data(): void
    {
        $this->makeTemplate();
        $payload = $this->garantiaPayload();
        $payload['frigorifico'] = 'JBS S/A';

        $this->post(route('gerar.documentos'), $payload)->assertRedirect(route('salvar.documentos'));

        $this->assertDatabaseHas('document_submissions', [
            'raw_data->frigorifico' => 'JBS S/A',
        ]);
    }

    public function test_invalid_modelo_is_rejected(): void
    {
        $this->makeTemplate();
        $payload = $this->garantiaPayload();
        $payload['modelo'] = 'inexistente';

        $this->post(route('gerar.documentos'), $payload)->assertSessionHasErrors('modelo');
        $this->assertSame(0, DocumentSubmission::count());
    }

    public function test_conformidade_save_file_lists_conformidade_files(): void
    {
        $submission = DocumentSubmission::create([
            'user_id' => auth()->id(),
            'form_type' => 'conformidade',
            'producer_name' => 'JOÃO SILVA',
            'raw_data' => [],
            'values' => [],
            'status' => 'ready',
        ]);
        DocumentGeneratedFile::create([
            'submission_id' => $submission->id,
            'user_id' => auth()->id(),
            'template_name' => 'DECLARAÇÃO',
            'file_name' => 'DECLARAÇÃO - JOÃO SILVA.docx',
            'file_path' => 'users/' . auth()->id() . '/conformidade_ntbr/doc_editados/DECLARAÇÃO - JOÃO SILVA.docx',
        ]);

        $this->get(route('conformidade.salvar', ['submissao' => $submission->id]))
            ->assertInertia(fn ($page) => $page
                ->component('Pages/word/conformidadeSavefile')
                ->has('arquivos', 1)
                ->where('arquivos.0', 'DECLARAÇÃO - JOÃO SILVA.docx'));
    }

    public function test_legacy_route_names_still_resolve(): void
    {
        $this->assertSame(url('/editardoc'), route('editarword.page'));
        $this->assertSame(url('/file-save'), route('salvar.documentos'));
        $this->assertSame(url('/conformidade-file-save'), route('conformidade.salvar'));
    }
}
