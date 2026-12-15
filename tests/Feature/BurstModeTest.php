<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TrackingStatus;
use App\Livewire\Burst\BurstMode;
use App\Models\MediaItem;
use App\Models\User;
use App\Models\UserMediaTracking;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

final class BurstModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new DatabaseSeeder())->run();
        Queue::fake();
    }

    public function test_muestra_candidatos_locales_cuando_no_hay_claves_de_catalogo(): void
    {
        $daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();

        Livewire::actingAs($daniel)
            ->test(BurstMode::class)
            ->assertSee('Modo Ráfaga')
            ->assertSee('Hollow Knight: Silksong')
            ->assertSee('Quedan 5 de 5');
    }

    public function test_los_atajos_de_teclado_estan_cableados(): void
    {
        $daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();

        Livewire::actingAs($daniel)
            ->test(BurstMode::class)
            ->assertSee('ArrowRight', false)
            ->assertSee('ArrowUp', false)
            ->assertSee('ArrowLeft', false)
            ->assertSee('keydown.window', false);
    }

    public function test_arrow_right_completa_el_candidato(): void
    {
        $daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();

        Livewire::actingAs($daniel)
            ->test(BurstMode::class)
            ->call('decide', 'complete')
            ->assertDispatched('toast');

        $tracking = UserMediaTracking::query()
            ->where('user_id', $daniel->id)
            ->whereHas('mediaItem', fn ($query) => $query->where('title', 'Hollow Knight: Silksong'))
            ->firstOrFail();

        $this->assertSame(TrackingStatus::Completed, $tracking->status);
        $this->assertSame(100.0, $tracking->progressValue());
    }

    public function test_arrow_up_guarda_como_planeado_y_arrow_left_descarta(): void
    {
        $daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();

        $component = Livewire::actingAs($daniel)->test(BurstMode::class);

        // Mazo ordenado por año descendente: 1º Silksong, 2º Oppenheimer.
        $component->call('decide', 'plan');

        $silksong = UserMediaTracking::query()
            ->where('user_id', $daniel->id)
            ->whereHas('mediaItem', fn ($query) => $query->where('title', 'Hollow Knight: Silksong'))
            ->firstOrFail();

        $this->assertSame(TrackingStatus::Planned, $silksong->status);

        $component->call('decide', 'dismiss');

        $oppenheimer = UserMediaTracking::query()
            ->where('user_id', $daniel->id)
            ->whereHas('mediaItem', fn ($query) => $query->where('title', 'Oppenheimer'))
            ->firstOrFail();

        $this->assertSame(TrackingStatus::Dismissed, $oppenheimer->status);
    }

    public function test_al_agotar_el_mazo_se_ofrece_recargar(): void
    {
        $daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();

        $component = Livewire::actingAs($daniel)->test(BurstMode::class);

        foreach (range(1, 5) as $ignored) {
            $component->call('decide', 'plan');
        }

        $component
            ->assertSee('¡Ráfaga completada!')
            ->assertSee('Cargar más títulos');
    }

    public function test_con_catalogo_configurado_usa_los_populares_externos(): void
    {
        config([
            'services.tmdb.key' => 'key-fake',
            'services.igdb.client_id' => 'cid-fake',
            'services.igdb.client_secret' => 'sec-fake',
        ]);

        \Illuminate\Support\Facades\Http::fake(function (\Illuminate\Http\Client\Request $request) {
            $url = (string) $request->url();

            return match (true) {
                str_contains($url, 'id.twitch.tv') => \Illuminate\Support\Facades\Http::response([
                    'access_token' => 'tok-fake',
                    'expires_in' => 3600,
                    'token_type' => 'bearer',
                ]),
                str_contains($url, '/movie/popular') => \Illuminate\Support\Facades\Http::response(['results' => [
                    ['id' => 424242, 'title' => 'Fake Blockbuster', 'release_date' => '2026-05-01', 'popularity' => 50.0],
                ]]),
                str_contains($url, '/tv/popular') => \Illuminate\Support\Facades\Http::response(['results' => []]),
                str_contains($url, 'api.igdb.com/v4/games') => \Illuminate\Support\Facades\Http::response([]),
                default => \Illuminate\Support\Facades\Http::response([], 404),
            };
        });

        $daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();

        Livewire::actingAs($daniel)
            ->test(BurstMode::class)
            ->assertSee('Fake Blockbuster');
    }

    public function test_no_se_recalibra_lo_ya_seguido(): void
    {
        $daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();

        // Elden Ring ya está seguido: nunca debe aparecer como candidato.
        Livewire::actingAs($daniel)
            ->test(BurstMode::class)
            ->assertDontSee('Elden Ring');
    }
}
