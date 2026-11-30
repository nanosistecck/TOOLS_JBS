<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class HomeLayoutTest extends TestCase
{
    public function test_home_keeps_its_route_and_inertia_props(): void
    {
        $this->withoutVite();

        $this->actingAs(User::factory()->make())
            ->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pages/index/index')
                ->has('canLogin')
                ->has('canRegister'));
    }

    public function test_home_marks_temporary_items_as_removable(): void
    {
        $source = file_get_contents(resource_path('PagesVuejs/Pages/index/index.vue'));

        $this->assertStringContainsString('data-removable="atalho-temporario"', $source);
        $this->assertStringContainsString('data-removable="card-adicionar"', $source);
    }
}
