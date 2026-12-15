<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

/**
 * Registro de nuevos usuarios (CREATE del CRUD de usuarios).
 */
final class RegisterForm extends Component
{
    private const int MAX_ATTEMPTS = 5;

    private const int DECAY_SECONDS = 3600;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register(): void
    {
        $throttleKey = 'register:' . (request()->ip() ?? 'unknown');

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);
            $this->addError('email', "Has alcanzado el límite de registros recientes. Intenta de nuevo en {$minutes} min.");

            return;
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

        $user = User::query()->create([
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
            'password' => $validated['password'],
        ]);

        Auth::login($user, remember: true);
        Session::regenerate();

        $this->redirectRoute('dashboard');
    }

    public function render(): View
    {
        return view('livewire.auth.register-form');
    }
}
