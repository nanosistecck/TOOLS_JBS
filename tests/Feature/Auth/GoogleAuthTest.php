<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private const GOOGLE_ID = 'google-123456789';

    private const EMAIL = 'google-user@example.com';

    private function mockGoogleUser(string $id, string $email, string $name): void
    {
        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getId')->andReturn($id);
        $googleUser->shouldReceive('getEmail')->andReturn($email);
        $googleUser->shouldReceive('getName')->andReturn($name);
        $googleUser->shouldReceive('getNickname')->andReturn(null);

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);
    }

    public function test_user_linked_by_google_id_is_logged_in(): void
    {
        $user = User::factory()->create([
            'google_id' => self::GOOGLE_ID,
            'email' => self::EMAIL,
        ]);

        $this->mockGoogleUser(self::GOOGLE_ID, self::EMAIL, 'Google User');

        $response = $this->get('/auth/google/callback');

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_existing_email_is_linked_without_overwriting_local_password(): void
    {
        $originalHash = Hash::make('password123');
        $user = User::factory()->create([
            'email' => self::EMAIL,
            'password' => $originalHash,
            'google_id' => null,
        ]);

        $this->mockGoogleUser(self::GOOGLE_ID, self::EMAIL, 'Google User');

        $response = $this->get('/auth/google/callback');

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(RouteServiceProvider::HOME);

        $user->refresh();
        $this->assertSame(self::GOOGLE_ID, $user->google_id);
        $this->assertSame($originalHash, $user->password);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_new_google_user_is_created_with_verified_email_and_random_password(): void
    {
        $this->mockGoogleUser(self::GOOGLE_ID, self::EMAIL, 'Google User');

        $response = $this->get('/auth/google/callback');

        $user = User::where('email', self::EMAIL)->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(RouteServiceProvider::HOME);

        $this->assertSame(self::GOOGLE_ID, $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotSame('password', $user->password);
        $this->assertTrue(Hash::check('password', $user->password) === false);
    }

    public function test_conflicting_google_id_for_existing_email_is_rejected(): void
    {
        $user = User::factory()->create([
            'email' => self::EMAIL,
            'google_id' => 'another-google-id',
        ]);

        $this->mockGoogleUser(self::GOOGLE_ID, self::EMAIL, 'Google User');

        $response = $this->get('/auth/google/callback');

        $this->assertGuest();
        $response->assertOk();
        $response->assertSee('vinculado a outra conta do Google', false);

        $this->assertSame('another-google-id', $user->fresh()->google_id);
    }

    public function test_invalid_state_renders_login_error_without_authenticating(): void
    {
        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andThrow(new InvalidStateException());

        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);

        $response = $this->get('/auth/google/callback');

        $this->assertGuest();
        $response->assertOk();
        $response->assertSee('Tente novamente.', false);
    }

    public function test_redirect_delegates_to_socialite(): void
    {
        $driver = Mockery::mock();
        $driver->shouldReceive('redirect')->once()->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

        $response = $this->get('/auth/google');

        $response->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    public function test_logout_uses_the_named_auth_route_and_is_not_duplicated(): void
    {
        $route = Route::getRoutes()->getByName('logout');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame(
            AuthenticatedSessionController::class.'@destroy',
            $route->getActionName()
        );
        $this->assertStringNotContainsString(
            "/logout",
            file_get_contents(base_path('routes/google.php'))
        );
    }
}
