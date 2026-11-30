<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Throwable;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to the Google authentication page.
     */
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Obtain the user information from Google and sign them in.
     */
    public function callback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $e) {
            return $this->loginError('Sessão do Google inválida. Tente novamente.');
        } catch (Throwable $e) {
            return $this->loginError('Falha ao autenticar com Google.');
        }

        $email = $googleUser->getEmail();
        $googleId = $googleUser->getId();

        if (! $email || ! $googleId) {
            return $this->loginError('Não foi possível obter os dados da conta do Google.');
        }

        // 1. Usuário já vinculado a este Google ID.
        $user = User::where('google_id', $googleId)->first();

        // 2. E-mail já cadastrado: vincula o google_id sem tocar na senha local.
        if (! $user) {
            $user = User::where('email', $email)->first();

            if ($user) {
                if ($user->google_id && $user->google_id !== $googleId) {
                    return $this->loginError('Este e-mail já está vinculado a outra conta do Google.');
                }

                $user->forceFill([
                    'google_id' => $googleId,
                    'email_verified_at' => $user->email_verified_at ?: now(),
                ])->save();
            }
        }

        // 3. Usuário novo: cria conta com senha aleatória e e-mail verificado.
        if (! $user) {
            $user = User::create([
                'name' => $googleUser->getName() ?: $googleUser->getNickname() ?: explode('@', $email)[0],
                'email' => $email,
                'google_id' => $googleId,
                'password' => Str::random(32),
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, true);

        $request->session()->regenerate();

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    /**
     * Render the login page with an error message.
     */
    private function loginError(string $message): Response
    {
        return Inertia::render('Auth/Login', [
            'status' => 'error',
            'message' => $message,
        ]);
    }
}
