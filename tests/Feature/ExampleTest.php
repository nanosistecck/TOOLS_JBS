<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        // A home exige autenticação; a rota pública é /login.
        $this->get('/')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertStatus(200);
    }
}
