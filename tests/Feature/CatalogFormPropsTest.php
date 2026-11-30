<?php

namespace Tests\Feature;

use App\Models\DocumentSubmission;
use App\Models\Producer;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogFormPropsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_controllers_send_the_user_catalog_to_both_forms(): void
    {
        $user = User::factory()->create();
        $producer = Producer::create(['user_id' => $user->id, 'name' => 'JOÃO SILVA', 'cpf' => null]);
        Property::create([
            'user_id' => $user->id,
            'producer_id' => $producer->id,
            'name' => 'FAZENDA A',
            'municipio' => 'BELÉM',
            'estado' => 'PARÁ',
        ]);

        $other = User::factory()->create();
        Producer::create(['user_id' => $other->id, 'name' => 'ALHEIO', 'cpf' => null]);

        $this->actingAs($user)
            ->get('/editardoc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pages/word/index')
                ->has('produtores', 1)
                ->has('propriedades', 1)
                ->where('produtores.0.name', 'JOÃO SILVA'));

        $this->actingAs($user)
            ->get('/declaracao-conformidade')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pages/word/conformidade')
                ->has('produtores', 1)
                ->has('propriedades', 1));
    }

    public function test_edit_route_sends_selected_catalog_ids(): void
    {
        $user = User::factory()->create();
        $producer = Producer::create(['user_id' => $user->id, 'name' => 'JOÃO SILVA', 'cpf' => null]);
        $property = Property::create([
            'user_id' => $user->id,
            'producer_id' => $producer->id,
            'name' => 'FAZENDA A',
        ]);
        $submission = DocumentSubmission::create([
            'user_id' => $user->id,
            'form_type' => 'mdb_garantia',
            'producer_id' => $producer->id,
            'property_id' => $property->id,
            'producer_name' => 'JOÃO SILVA',
            'raw_data' => ['nomeProdutor' => 'JOÃO SILVA', 'nomeTerra' => 'FAZENDA A'],
            'values' => [],
            'warnings' => [],
            'variant' => 'limpo',
            'status' => 'ready',
        ]);

        $this->actingAs($user)
            ->get("/documentos/{$submission->id}/editar")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pages/word/index')
                ->has('produtores', 1)
                ->has('propriedades', 1)
                ->where('edicao.produtor_id', $producer->id)
                ->where('edicao.propriedade_id', $property->id));
    }

    public function test_conformidade_has_a_cpf_field_without_word_output(): void
    {
        $field = config('forms.conformidade.fields.cpf');

        $this->assertIsArray($field);
        $this->assertContains('string', $field['rules']);
        $this->assertSame([], $field['outputs']);
    }
}
