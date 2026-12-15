<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TrackingStatus;
use App\Models\MediaItem;
use App\Models\User;
use App\Services\Tracking\TrackingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DashboardPageTest extends TestCase
{
    use RefreshDatabase;

    private User $daniel;

    protected function setUp(): void
    {
        parent::setUp();

        (new DatabaseSeeder())->run();

        $this->daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();
    }

    public function test_sin_sesion_muestra_informacion_plana_y_botones_de_acceso(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Tu universo de entretenimiento');
        $response->assertSee('Iniciar sesión');
        $response->assertSee('Registrarse');
        $response->assertDontSee('Continuar viendo / jugando');
    }

    public function test_el_dashboard_renderiza_con_datos_demo(): void
    {
        $response = $this->actingAs($this->daniel)->get('/');

        $response->assertOk();
        $response->assertSee('Continuar viendo / jugando');
        $response->assertSee('Radar Semanal');
        $response->assertDontSee('Notas de Retorno');
    }

    public function test_el_dashboard_muestra_titulos_demo_y_acciones_rapidas(): void
    {
        $response = $this->actingAs($this->daniel)->get('/');

        $response->assertSee('The Last of Us');
        $response->assertSee('Elden Ring');
        $response->assertSee('Grand Theft Auto VI');
        $response->assertSee('+1 Ep');
    }

    public function test_las_peliculas_en_curso_ofrecen_accion_marcar_vista(): void
    {
        $spiderVerse = MediaItem::query()
            ->where('title', 'Spider-Man: Across the Spider-Verse')
            ->firstOrFail();

        app(TrackingService::class)->changeStatus($this->daniel, $spiderVerse, TrackingStatus::InProgress);

        $this->actingAs($this->daniel)->get('/')->assertSee('Marcar vista');
    }

    public function test_las_tarjetas_de_poster_incluyen_ambient_glow_y_canvas(): void
    {
        $response = $this->actingAs($this->daniel)->get('/');

        // Extracción de color en el navegador (Alpine + canvas 1x1).
        $response->assertSee('posterGlow', false);
        $response->assertSee('width="1" height="1"', false);
        $response->assertSee('@load', false);
        // Color del servidor ya pintado (sin JS).
        $response->assertSee('background-color', false);
    }
}
