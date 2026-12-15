<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Inicio de sesión de usuarios registrados.
 */
final class LoginForm extends Component
{
    private const int MAX_ATTEMPTS = 5;

    private const int DECAY_SECONDS = 60;

    public string $email = '';

    public string $password = '';

    public bool $remember = true;

    public function login(): void
    {
        $credentials = $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = $this->throttleKey($credentials['email']);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('email', "Demasiados intentos de inicio de sesión. Intenta de nuevo en {$seconds} segundos.");

            return;
        }

        if (! Auth::attempt($credentials, $this->remember)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            $this->addError('email', 'Las credenciales no coinciden con ninguna cuenta.');

            return;
        }

        RateLimiter::clear($throttleKey);
        Session::regenerate();

        $this->redirectIntended(default: route('dashboard'));
    }

    private function throttleKey(string $email): string
    {
        return 'login:' . Str::transliterate(Str::lower(trim($email))) . '|' . request()->ip();
    }

    public function render(): View
    {
        return view('livewire.auth.login-form');
    }
}
