<?php

namespace Tests\Feature;

use App\Models\DocumentSubmission;
use App\Models\Producer;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_shows_the_property_used_in_the_generation(): void
    {
        $user = User::factory()->create();
        $producer = Producer::create(['user_id' => $user->id, 'name' => 'JOÃO SILVA ATUALIZADO', 'cpf' => null]);
        $property = Property::create([
            'user_id' => $user->id,
            'producer_id' => $producer->id,
            'name' => 'FAZENDA ATUALIZADA',
        ]);

        DocumentSubmission::create([
            'user_id' => $user->id,
            'form_type' => 'mdb_garantia',
            'producer_id' => $producer->id,
            'property_id' => $property->id,
            'producer_name' => 'JOÃO SILVA',
            'producer_cpf' => '12345678900',
            'raw_data' => ['nomeProdutor' => 'JOÃO SILVA', 'nomeTerra' => 'FAZENDA DA ÉPOCA'],
            'values' => [],
            'warnings' => [],
            'variant' => 'limpo',
            'status' => 'ready',
        ]);

        $this->actingAs($user)
            ->get('/documentos/historico')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pages/documents/Historico')
                ->where('submissoes.data.0.producer_name', 'JOÃO SILVA')
                ->where('submissoes.data.0.property_label', 'FAZENDA DA ÉPOCA'));

        $source = file_get_contents(resource_path('PagesVuejs/Pages/documents/Historico.vue'));
        $this->assertStringContainsString('<th scope="col">Propriedade</th>', $source);
        $this->assertStringContainsString('colspan="6"', $source);
    }
}
