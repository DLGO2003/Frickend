<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Auth\LoginForm;
use App\Livewire\Auth\RegisterForm;
use App\Livewire\Profile\AccountSettings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

final class AuthAndUserCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitado_es_redirigido_a_login_en_vistas_protegidas(): void
    {
        $this->get(route('library'))->assertRedirect(route('login'));
        $this->get(route('burst'))->assertRedirect(route('login'));
        $this->get(route('lists.index'))->assertRedirect(route('login'));
        $this->get(route('profile'))->assertRedirect(route('login'));
    }

    public function test_registro_crea_usuario_e_inicia_sesion(): void
    {
        Livewire::test(RegisterForm::class)
            ->set('name', 'Laura Gómez')
            ->set('email', 'laura@frickend.test')
            ->set('password', 'secreto123')
            ->set('password_confirmation', 'secreto123')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'laura@frickend.test')->first();

        $this->assertNotNull($user);
        $this->assertSame('Laura Gómez', $user->name);
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_y_logout_funcionan_correctamente(): void
    {
        $user = User::factory()->create([
            'email' => 'carlos@frickend.test',
            'password' => 'clave1234',
        ]);

        // Contraseña incorrecta falla.
        Livewire::test(LoginForm::class)
            ->set('email', 'carlos@frickend.test')
            ->set('password', 'incorrecta')
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();

        // Contraseña correcta autentica.
        Livewire::test(LoginForm::class)
            ->set('email', 'carlos@frickend.test')
            ->set('password', 'clave1234')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        // Logout cierra sesión.
        $this->post(route('logout'))
            ->assertRedirect(route('dashboard'));

        $this->assertGuest();
    }

    public function test_usuario_puede_editar_perfil_cambiar_clave_y_eliminar_cuenta(): void
    {
        $user = User::factory()->create([
            'name' => 'Mario Original',
            'email' => 'mario@frickend.test',
            'password' => 'original123',
        ]);

        // UPDATE perfil
        Livewire::actingAs($user)
            ->test(AccountSettings::class)
            ->assertSet('name', 'Mario Original')
            ->set('name', 'Mario Actualizado')
            ->set('email', 'mario.nuevo@frickend.test')
            ->call('updateProfile')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $user->refresh();
        $this->assertSame('Mario Actualizado', $user->name);
        $this->assertSame('mario.nuevo@frickend.test', $user->email);

        // UPDATE contraseña
        Livewire::actingAs($user)
            ->test(AccountSettings::class)
            ->set('current_password', 'original123')
            ->set('new_password', 'nuevaClave99')
            ->set('new_password_confirmation', 'nuevaClave99')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $this->assertTrue(Hash::check('nuevaClave99', $user->refresh()->password));

        // DELETE cuenta
        Livewire::actingAs($user)
            ->test(AccountSettings::class)
            ->set('delete_password', 'nuevaClave99')
            ->call('deleteAccount')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertNull(User::query()->find($user->id));
        $this->assertGuest();
    }
}
