<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Dashboard\WeeklyRadar;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class WeeklyRadarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new DatabaseSeeder())->run();
    }

    public function test_el_radar_muestra_episodios_de_la_semana(): void
    {
        $daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();

        Livewire::actingAs($daniel)
            ->test(WeeklyRadar::class)
            ->assertSee('Series · capítulos y temporadas')
            ->assertSee('The Last of Us')
            ->assertSee('Shōgun')
            ->assertSee('Day One')
            ->assertSee('En 2 d');
    }

    public function test_el_radar_muestra_estrenos_planificados(): void
    {
        $daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();

        Livewire::actingAs($daniel)
            ->test(WeeklyRadar::class)
            ->assertSee('Películas · próximos estrenos')
            ->assertSee('Videojuegos · próximos estrenos')
            ->assertSee('Grand Theft Auto VI')
            ->assertSee('Dune: Messiah')
            ->assertSee('Metroid Prime 4: Beyond')
            ->assertSee('En 9 d');
    }

    public function test_el_radar_no_muestra_series_finalizadas_ni_descartados(): void
    {
        $daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();

        Livewire::actingAs($daniel)
            ->test(WeeklyRadar::class)
            ->assertDontSee('Breaking Bad')
            ->assertDontSee('The Marvels');
    }

    public function test_cada_carta_muestra_maximo_3_y_el_modal_muestra_todas(): void
    {
        $daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();

        // En el seeder hay 4 episodios próximos: el 4.º ("Episodio 4" de Shōgun en 6 d)
        // no debe aparecer en la carta previa de 3, pero sí al abrir el modal completo.
        $component = Livewire::actingAs($daniel)
            ->test(WeeklyRadar::class)
            ->assertSee('Day One')
            ->assertSee('Episodio 3')
            ->assertSee('Feel Her Love')
            ->assertDontSee('Episodio 4')
            ->assertSee('+1 novedad más');

        $component->call('openModal', 'series')
            ->assertSet('activeModal', 'series')
            ->assertSee('Episodio 4')
            ->call('closeModal')
            ->assertSet('activeModal', null);
    }

    public function test_serie_vista_pero_en_emision_avisa_en_radar_al_anunciarse_nueva_temporada(): void
    {
        $daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();
        $tlou = \App\Models\MediaItem::query()->where('title', 'The Last of Us')->firstOrFail();

        app(\App\Services\Tracking\TrackingService::class)->changeStatus(
            $daniel,
            $tlou,
            \App\Enums\TrackingStatus::Completed,
        );

        \App\Models\Season::query()->create([
            'media_item_id' => $tlou->id,
            'season_number' => 3,
            'name' => 'Temporada 3',
            'episode_count' => 8,
            'air_date' => now()->addDays(20)->toDateString(),
        ]);

        Livewire::actingAs($daniel)
            ->test(WeeklyRadar::class)
            ->call('openModal', 'series')
            ->assertSee('Temporada 3')
            ->assertDontSee('Breaking Bad');
    }

    public function test_muestra_el_proximo_capitulo_futuro_de_series_planificadas_mas_alla_de_7_dias(): void
    {
        $daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();

        $svu = \App\Models\MediaItem::query()->create([
            'type' => \App\Enums\MediaType::Tv,
            'external_id' => '2734',
            'title' => 'Ley y orden: UVE',
            'series_status' => 'Returning Series',
        ]);

        $season28 = \App\Models\Season::query()->create([
            'media_item_id' => $svu->id,
            'season_number' => 28,
            'name' => 'Season 28',
            'episode_count' => 11,
            'air_date' => now()->subMonths(2)->toDateString(),
        ]);

        \App\Models\Episode::query()->create([
            'media_item_id' => $svu->id,
            'season_id' => $season28->id,
            'season_number' => 28,
            'episode_number' => 8,
            'title' => 'Episode 8',
            'air_date' => now()->addDays(26)->toDateString(),
        ]);

        \App\Models\Episode::query()->create([
            'media_item_id' => $svu->id,
            'season_id' => $season28->id,
            'season_number' => 28,
            'episode_number' => 9,
            'title' => 'Episode 9',
            'air_date' => now()->addDays(33)->toDateString(),
        ]);

        app(\App\Services\Tracking\TrackingService::class)->startTracking(
            $daniel,
            $svu,
            \App\Enums\TrackingStatus::Planned,
        );

        // Muestra solo el siguiente episodio (Episode 8), no satura con Episode 9.
        Livewire::actingAs($daniel)
            ->test(WeeklyRadar::class)
            ->call('openModal', 'series')
            ->assertSee('Ley y orden: UVE')
            ->assertSee('Episode 8')
            ->assertDontSee('Episode 9');
    }
}
