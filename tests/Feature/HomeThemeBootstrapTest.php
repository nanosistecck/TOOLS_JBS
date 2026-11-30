<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class HomeThemeBootstrapTest extends TestCase
{
    public function test_theme_bootstrap_is_rendered_before_vite(): void
    {
        $this->withoutVite();

        $response = $this->actingAs(User::factory()->make())
            ->get('/');

        $response->assertOk()
            ->assertSee('data-theme', false)
            ->assertSee('tocare.theme', false)
            ->assertSee('prefers-color-scheme', false);
    }
}
