<?php

namespace Tests\Feature;

use App\Models\DocumentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoricoDeleteUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_index_sends_flash_status_to_history(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['status' => 'Registro excluído.'])
            ->get(route('documentos.historico'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Pages/documents/Historico')
            ->where('status', 'Registro excluído.'));
    }

    public function test_index_sends_total_registros_ignoring_filters(): void
    {
        $user = User::factory()->create();
        foreach (['JOÃO SILVA', 'MARIA SOUZA', 'PEDRO LIMA'] as $name) {
            DocumentSubmission::create([
                'user_id' => $user->id,
                'form_type' => 'mdb_garantia',
                'producer_name' => $name,
                'raw_data' => ['nomeProdutor' => $name],
                'values' => ['nomeProdutor' => $name],
                'status' => 'ready',
            ]);
        }

        $response = $this->actingAs($user)->get(route('documentos.historico', ['busca' => 'JOÃO']));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Pages/documents/Historico')
            ->where('totalRegistros', 3));
    }

    public function test_history_wires_delete_buttons_and_confirmation_dialog(): void
    {
        $source = file_get_contents(resource_path('PagesVuejs/Pages/documents/Historico.vue'));

        $this->assertStringContainsString('ConfirmDialog', $source);
        $this->assertStringContainsString("route('documentos.destroy'", $source);
        $this->assertStringContainsString("route('documentos.destroyAll')", $source);
        $this->assertStringContainsString('Excluir todos', $source);
        $this->assertStringContainsString('aria-live', $source);
    }

    public function test_history_route_still_renders(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('documentos.historico'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Pages/documents/Historico'));
    }
}
