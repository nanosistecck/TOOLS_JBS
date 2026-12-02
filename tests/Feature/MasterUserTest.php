<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_registered_user_becomes_master_when_none_exists(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->assertTrue($first->fresh()->is_master);
        $this->assertFalse($second->fresh()->is_master);
    }

    public function test_new_user_is_promoted_only_when_no_master_exists(): void
    {
        $existing = User::factory()->create();
        $existing->forceFill(['is_master' => true])->save();

        $newcomer = User::factory()->create();

        $this->assertFalse($newcomer->fresh()->is_master);
        $this->assertTrue($existing->fresh()->is_master);
    }

    public function test_master_promote_command_keeps_a_single_master(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->artisan('master:promote', ['email' => $second->email])
            ->expectsOutput("Master definido: {$second->email}")
            ->assertExitCode(0);

        $this->assertTrue($second->fresh()->is_master);
        $this->assertFalse($first->fresh()->is_master);
    }

    public function test_new_registration_cannot_claim_master_when_existing_users_have_no_master(): void
    {
        $existing = User::factory()->create();
        $existing->forceFill(['is_master' => false])->save();

        $newcomer = User::factory()->create();

        $this->assertFalse($newcomer->fresh()->is_master);
        $this->actingAs($newcomer)->get(route('admin.usuarios.index'))->assertForbidden();
        $this->assertSame(0, User::where('is_master', true)->count());
    }

    public function test_master_promote_command_fails_for_unknown_email(): void
    {
        User::factory()->create();

        $this->artisan('master:promote', ['email' => 'ninguem@exemplo.com'])
            ->expectsOutput('Usuário não encontrado: ninguem@exemplo.com')
            ->assertExitCode(1);
    }
}
