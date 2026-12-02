<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function userWithMaster(bool $master): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_master' => $master])->save();

        return $user;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.usuarios.index'))->assertRedirect(route('login'));
    }

    public function test_non_master_gets_forbidden(): void
    {
        $this->actingAs($this->userWithMaster(false))
            ->get(route('admin.usuarios.index'))
            ->assertForbidden();
    }

    public function test_master_sees_user_list_with_name_and_email(): void
    {
        $master = $this->userWithMaster(true);
        User::factory()->create(['name' => 'Ana Alvo', 'email' => 'ana@exemplo.com']);

        $this->actingAs($master)
            ->get(route('admin.usuarios.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pages/admin/Usuarios')
                ->where('auth.user.is_master', true)
                ->has('usuarios.data', 2)
                ->where('usuarios.data', fn ($users) => collect($users)->contains(
                    fn ($u) => $u['email'] === 'ana@exemplo.com' && $u['name'] === 'Ana Alvo'
                )));
    }

    public function test_search_filters_by_name_and_email(): void
    {
        $master = $this->userWithMaster(true);
        User::factory()->create(['name' => 'Bruno', 'email' => 'bruno@exemplo.com']);
        User::factory()->create(['name' => 'Carla', 'email' => 'carla@exemplo.com']);

        $this->actingAs($master)
            ->get(route('admin.usuarios.index', ['busca' => 'carla']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('usuarios.data', 1)
                ->where('usuarios.data.0.email', 'carla@exemplo.com'));
    }

    public function test_shared_prop_marks_non_master_as_false(): void
    {
        $this->actingAs($this->userWithMaster(false))
            ->get(route('documentos.modelos'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.user.is_master', false));
    }
}
