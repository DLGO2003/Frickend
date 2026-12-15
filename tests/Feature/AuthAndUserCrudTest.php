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

    public function test_usuario_puede_exportar_su_biblioteca_en_json_y_csv_con_aislamiento(): void
    {
        $this->get(route('profile.export', ['format' => 'json']))->assertRedirect(route('login'));

        $user = User::factory()->create(['name' => 'Daniel Export', 'email' => 'export@frickend.test']);
        $other = User::factory()->create(['name' => 'Otro Usuario', 'email' => 'otro@frickend.test']);

        $myMovie = \App\Models\MediaItem::query()->create([
            'type' => \App\Enums\MediaType::Movie,
            'external_id' => '8101',
            'title' => 'Mi Película Favorita',
            'release_year' => 2025,
            'metadata' => ['genres' => ['Ciencia ficción']],
        ]);

        $otherMovie = \App\Models\MediaItem::query()->create([
            'type' => \App\Enums\MediaType::Movie,
            'external_id' => '8102',
            'title' => 'Película Ajena Privada',
        ]);

        \App\Models\UserMediaTracking::query()->create([
            'user_id' => $user->id,
            'media_item_id' => $myMovie->id,
            'status' => \App\Enums\TrackingStatus::Completed,
            'progress_percent' => 100,
            'rating' => 9,
            'minutes_consumed' => 130,
        ]);

        \App\Models\UserMediaTracking::query()->create([
            'user_id' => $other->id,
            'media_item_id' => $otherMovie->id,
            'status' => \App\Enums\TrackingStatus::Completed,
        ]);

        $dismissedMovie = \App\Models\MediaItem::query()->create([
            'type' => \App\Enums\MediaType::Movie,
            'external_id' => '8103',
            'title' => 'Descartada en Ráfaga',
        ]);

        \App\Models\UserMediaTracking::query()->create([
            'user_id' => $user->id,
            'media_item_id' => $dismissedMovie->id,
            'status' => \App\Enums\TrackingStatus::Dismissed,
        ]);

        $jsonResponse = $this->actingAs($user)->get(route('profile.export', ['format' => 'json']));
        $jsonResponse->assertOk()
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8');

        $payload = json_decode((string) $jsonResponse->getContent(), true);
        $this->assertSame('1.0', $payload['schema_version']);
        $this->assertSame(1, $payload['summary']['total_items']);
        $this->assertSame('Mi Película Favorita', $payload['library'][0]['title']);
        $this->assertSame(9, $payload['library'][0]['rating']);

        $csvResponse = $this->actingAs($user)->get(route('profile.export', ['format' => 'csv']));
        $csvResponse->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = (string) $csvResponse->getContent();
        $this->assertStringContainsString('"Mi Película Favorita";Película;2025', $csv);
        $this->assertStringNotContainsString('Película Ajena Privada', $csv);
        $this->assertStringNotContainsString('Descartada en Ráfaga', $csv);
    }
}
