<?php

namespace Tests\Feature;

use App\Models\DocumentSubmission;
use App\Models\DocumentTemplate;
use App\Models\Producer;
use App\Models\Property;
use App\Models\User;
use App\Services\CatalogService;
use App\Services\DocumentGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class CatalogMasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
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
        $path = tempnam(sys_get_temp_dir(), 'docgen') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);
        $content = file_get_contents($path);
        unlink($path);

        return $content;
    }

    private function makeTemplate(User $user): void
    {
        $path = "users/{$user->id}/mdb_garantia/modelos/MODELO B.docx";
        Storage::disk('public')->put($path, $this->templateContent());
        DocumentTemplate::create([
            'user_id' => $user->id,
            'name' => 'MODELO B',
            'slug' => "{$user->id}-modelo-b",
            'form_type' => 'mdb_garantia',
            'variant' => 'limpo',
            'file_path' => $path,
            'original_name' => 'MODELO B.docx',
            'tags' => ['nomeProdutor'],
            'active' => true,
        ]);
    }

    private function input(string $producer, string $property): array
    {
        return [
            'nomeProdutor' => $producer,
            'cpf' => '123.456.789-00',
            'sif' => '5616',
            'nomeTerra' => $property,
            'municipio' => 'belém',
            'estado' => 'pará',
            'dataAbate' => '2026-11-27',
            'dataEmbarque' => '2026-11-26',
            'numeroGTAs' => '123456-N',
            'dataAssinatura' => '2026-11-27',
            'modelo' => 'limpo',
        ];
    }

    public function test_master_records_are_reused_and_duplicate_farm_is_replaced(): void
    {
        $user = $this->user();
        $this->makeTemplate($user);
        $service = app(DocumentGenerationService::class);

        $service->generate('mdb_garantia', $this->input('joão silva', 'fazenda a'), 'limpo');
        $service->generate('mdb_garantia', $this->input('JOÃO SILVA', 'FAZENDA A'), 'limpo');

        $this->assertSame(1, Producer::forUser($user->id)->count());
        $this->assertSame(1, Property::forUser($user->id)->count());
        $this->assertSame('JOÃO SILVA', Producer::forUser($user->id)->first()->name);
        $this->assertSame('FAZENDA A', Property::forUser($user->id)->first()->name);
        $this->assertSame(1, DocumentSubmission::forUser($user->id)->count());
    }

    public function test_foreign_ids_are_ignored(): void
    {
        $user = $this->user();
        $other = User::factory()->create();
        $foreignProducer = Producer::create(['user_id' => $other->id, 'name' => 'ALHEIO', 'cpf' => null]);
        $this->makeTemplate($user);

        $input = $this->input('JOÃO SILVA', 'FAZENDA A');
        $input['produtor_id'] = $foreignProducer->id;
        app(DocumentGenerationService::class)->generate('mdb_garantia', $input, 'limpo');

        $this->assertSame(1, Producer::forUser($user->id)->count());
        $this->assertSame('JOÃO SILVA', Producer::forUser($user->id)->first()->name);
        $this->assertSame('ALHEIO', $foreignProducer->fresh()->name);
        $this->assertSame(1, Producer::forUser($other->id)->count());
    }

    public function test_invalid_input_creates_no_master_records(): void
    {
        $user = $this->user();
        $this->makeTemplate($user);
        $input = $this->input('JOÃO SILVA', 'FAZENDA A');
        $input['nomeProdutor'] = '';

        try {
            app(DocumentGenerationService::class)->generate('mdb_garantia', $input, 'limpo');
            $this->fail('Era esperado ValidationException.');
        } catch (ValidationException) {
            $this->assertSame(0, Producer::forUser($user->id)->count());
            $this->assertSame(0, Property::forUser($user->id)->count());
            $this->assertSame(0, DocumentSubmission::forUser($user->id)->count());
        }
    }

    public function test_database_failure_does_not_block_generation(): void
    {
        $user = $this->user();
        $this->makeTemplate($user);

        $this->mock(CatalogService::class)
            ->shouldReceive('resolve')
            ->once()
            ->andThrow(new \RuntimeException('banco indisponível'));

        $submission = app(DocumentGenerationService::class)
            ->generate('mdb_garantia', $this->input('JOÃO SILVA', 'FAZENDA A'), 'limpo');

        $this->assertNotNull($submission);
        $this->assertNull($submission->producer_id);
        $this->assertNull($submission->property_id);
    }

    public function test_new_entry_with_existing_name_updates_master_attributes(): void
    {
        $user = $this->user();
        $this->makeTemplate($user);
        $service = app(DocumentGenerationService::class);

        $first = $this->input('JOÃO SILVA', 'FAZENDA A');
        $first['cpf'] = '111.111.111-11';
        $first['municipio'] = 'BELÉM';
        $first['estado'] = 'PARÁ';
        $service->generate('mdb_garantia', $first, 'limpo');

        $second = $this->input('joão silva', 'fazenda a');
        $second['cpf'] = '222.222.222-22';
        $second['municipio'] = 'SALVADOR';
        $second['estado'] = 'BA';
        $service->generate('mdb_garantia', $second, 'limpo');

        $this->assertSame(1, Producer::forUser($user->id)->count());
        $this->assertSame('222.222.222-22', Producer::forUser($user->id)->first()->cpf);
        $this->assertSame(1, Property::forUser($user->id)->count());
        $this->assertSame('SALVADOR', Property::forUser($user->id)->first()->municipio);
        $this->assertSame('BA', Property::forUser($user->id)->first()->estado);
    }

    public function test_conformidade_cpf_is_persisted_and_searchable_in_history(): void
    {
        $user = $this->user();
        $path = "users/{$user->id}/conformidade_ntbr/modelos/MODELO.docx";
        Storage::disk('public')->put($path, $this->templateContent());
        DocumentTemplate::create([
            'user_id' => $user->id,
            'name' => 'MODELO',
            'slug' => "{$user->id}-modelo",
            'form_type' => 'conformidade',
            'variant' => 'padrao',
            'file_path' => $path,
            'original_name' => 'MODELO.docx',
            'tags' => ['nomeProdutor'],
            'active' => true,
        ]);

        $submission = app(DocumentGenerationService::class)->generate('conformidade', [
            'gta' => '123456-N',
            'cpf' => '123.456.789-00',
            'nomeProdutor' => 'JOÃO SILVA',
            'nomeFazenda' => 'FAZENDA A',
            'municipio' => 'BELÉM',
            'dataAtual' => '2026-11-29',
        ], 'padrao');

        $this->assertSame('12345678900', $submission->producer_cpf);

        $this->withoutVite()->actingAs($user)
            ->get('/documentos/historico?busca=12345678900')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('submissoes.data.0.id', $submission->id));
    }

    public function test_editing_selected_master_updates_it(): void
    {
        $user = $this->user();
        $this->makeTemplate($user);
        $service = app(DocumentGenerationService::class);

        $service->generate('mdb_garantia', $this->input('JOÃO SILVA', 'FAZENDA A'), 'limpo');
        $producer = Producer::forUser($user->id)->first();
        $input = $this->input('JOÃO SILVA EDITADO', 'FAZENDA A');
        $input['produtor_id'] = $producer->id;
        $submission = $service->generate('mdb_garantia', $input, 'limpo');

        $this->assertSame(1, Producer::forUser($user->id)->count());
        $this->assertSame('JOÃO SILVA EDITADO', $producer->fresh()->name);
        $this->assertSame('JOÃO SILVA EDITADO', $submission->producer_name);
    }
}
