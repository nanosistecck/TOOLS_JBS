<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class OrganizarPorFerramentaRemovalTest extends TestCase
{
    public function test_move_route_is_removed(): void
    {
        $this->assertFalse(Route::has('documentos.modelos.mover'));
    }

    public function test_modelos_screen_has_no_tool_targets_section(): void
    {
        $source = file_get_contents(resource_path('PagesVuejs/Pages/documents/Modelos.vue'));

        $this->assertStringNotContainsString('Organizar por ferramenta', $source);
        $this->assertStringNotContainsString('tool_targets', $source);
        $this->assertStringNotContainsString('moverModelo', $source);
        $this->assertStringNotContainsString('modeloArrastando', $source);
        $this->assertStringNotContainsString('draggable', $source);
    }
}
