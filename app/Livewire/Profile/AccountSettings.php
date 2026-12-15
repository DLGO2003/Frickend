<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

/**
 * Gestión de la cuenta del usuario autenticado (READ, UPDATE y DELETE del CRUD).
 */
final class AccountSettings extends Component
{
    public string $name = '';

    public string $email = '';

    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    public string $delete_password = '';

    public function mount(): void
    {
        /** @var User $user */
        $user = auth()->user();

        $this->name = $user->name;
        $this->email = $user->email;
    }

    /**
     * Actualiza nombre y correo electrónico.
     */
    public function updateProfile(): void
    {
        /** @var User $user */
        $user = auth()->user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ]);

        $user->fill([
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
        ]);
        $user->save();

        $this->dispatch('toast', message: 'Perfil actualizado correctamente', type: 'success');
    }

    /**
     * Cambia la contraseña actual del usuario.
     */
    public function updatePassword(): void
    {
        $validated = $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'new_password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        /** @var User $user */
        $user = auth()->user();
        $user->password = $validated['new_password'];
        $user->save();

        $this->reset('current_password', 'new_password', 'new_password_confirmation');

        $this->dispatch('toast', message: 'Contraseña actualizada correctamente', type: 'success');
    }

    /**
     * Elimina definitivamente la cuenta del usuario autenticado.
     */
    public function deleteAccount(): void
    {
        $this->validate([
            'delete_password' => ['required', 'string', 'current_password'],
        ]);

        /** @var User $user */
        $user = auth()->user();

        Auth::logout();
        Session::invalidate();
        Session::regenerateToken();

        $user->delete();

        $this->redirectRoute('dashboard');
    }

    public function render(): View
    {
        return view('livewire.profile.account-settings', [
            'user' => auth()->user(),
        ]);
    }
}
