<?php

namespace Tests\Feature;

use App\Models\DocumentTemplate;
use App\Models\User;
use App\Services\DocumentGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class ModelChoiceTest extends TestCase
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
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    private function templateContent(): string
    {
        $phpWord = new PhpWord();
        $phpWord->addSection()->addText('${nomeProdutor}');
        $path = tempnam(sys_get_temp_dir(), 'modelchoice') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);
        $content = file_get_contents($path);
        unlink($path);

        return $content;
    }

    private function makeTemplate(User $user, string $name, string $formType, string $variant): DocumentTemplate
    {
        $path = "users/{$user->id}/{$formType}/modelos/{$name}.docx";
        Storage::disk('public')->put($path, $this->templateContent());

        return DocumentTemplate::create([
            'user_id' => $user->id,
            'name' => $name,
            'slug' => "{$user->id}-{$formType}-{$variant}-" . strtolower(str_replace(' ', '-', $name)),
            'form_type' => $formType,
            'variant' => $variant,
            'file_path' => $path,
            'original_name' => "{$name}.docx",
            'tags' => ['nomeProdutor'],
            'active' => true,
            'uploaded_by' => $user->id,
        ]);
    }

    private function validInput(): array
    {
        return [
            'nomeProdutor' => 'joão silva',
            'cpf' => '123.456.789-00',
            'sif' => '5616',
            'nomeTerra' => 'fazenda a',
            'municipio' => 'belém',
            'estado' => 'pará',
            'dataAbate' => '2026-11-27',
            'dataEmbarque' => '2026-11-26',
            'numeroGTAs' => '123456-N',
            'dataAssinatura' => '2026-11-27',
            'modelo' => 'limpo',
        ];
    }

    public function test_controllers_send_only_the_users_registered_models(): void
    {
        $user = $this->user();
        $own = $this->makeTemplate($user, 'MODELO A', 'mdb_garantia', 'limpo');
        $this->makeTemplate($user, 'MODELO CONFORMIDADE', 'conformidade', 'padrao');
        $other = User::factory()->create();
        $this->makeTemplate($other, 'MODELO ALHEIO', 'mdb_garantia', 'limpo');

        $this->get('/editardoc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('modelos', 1)
                ->where('modelos.0.id', $own->id)
                ->where('modelos.0.name', 'MODELO A'));

        $this->get('/declaracao-conformidade')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('modelos', 1)
                ->where('modelos.0.name', 'MODELO CONFORMIDADE'));
    }

    public function test_selected_model_id_is_used_and_foreign_id_is_ignored(): void
    {
        $user = $this->user();
        $first = $this->makeTemplate($user, 'MODELO A', 'mdb_garantia', 'limpo');
        $second = $this->makeTemplate($user, 'MODELO B', 'mdb_garantia', 'limpo');

        $input = $this->validInput();
        $input['modelo_id'] = $second->id;
        app(DocumentGenerationService::class)->generate('mdb_garantia', $input, 'limpo');

        $files = Storage::disk('public')->files("users/{$user->id}/mdb_garantia/doc_editados");
        $this->assertCount(1, $files);
        $this->assertStringContainsString('MODELO B', $files[0]);
        $this->assertStringNotContainsString('MODELO A', $files[0]);

        $other = User::factory()->create();
        $foreign = $this->makeTemplate($other, 'MODELO ALHEIO', 'mdb_garantia', 'limpo');
        $input = $this->validInput();
        $input['modelo_id'] = $foreign->id;
        app(DocumentGenerationService::class)->generate('mdb_garantia', $input, 'limpo');

        $files = Storage::disk('public')->files("users/{$user->id}/mdb_garantia/doc_editados");
        $this->assertCount(2, $files);
        $this->assertFalse((bool) array_filter($files, fn ($path) => str_contains($path, 'ALHEIO')));
        $this->assertTrue($first->fresh()->exists());
    }

    public function test_forms_have_a_model_select_from_the_catalog(): void
    {
        foreach (['index.vue', 'conformidade.vue'] as $file) {
            $source = file_get_contents(resource_path("PagesVuejs/Pages/word/{$file}"));

            $this->assertStringContainsString('modelo_id', $source, $file);
            $this->assertStringContainsString('modelos', $source, $file);
            $this->assertStringNotContainsString('value="ass_g"', $source, $file);
            $this->assertStringNotContainsString('value="digital"', $source, $file);
        }
    }
}
