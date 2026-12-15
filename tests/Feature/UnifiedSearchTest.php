<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TrackingStatus;
use App\Livewire\Search\UnifiedSearch;
use App\Models\MediaItem;
use App\Models\User;
use App\Models\UserMediaTracking;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

final class UnifiedSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $daniel;

    protected function setUp(): void
    {
        parent::setUp();

        (new DatabaseSeeder())->run();
        Queue::fake();

        $this->daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();

        config([
            'services.tmdb.key' => 'key-fake',
            'services.igdb.client_id' => 'cid-fake',
            'services.igdb.client_secret' => 'sec-fake',
        ]);
    }

    private function fakeCatalog(): void
    {
        Http::fake(function (Request $request) {
            $url = (string) $request->url();

            return match (true) {
                str_contains($url, 'id.twitch.tv') => Http::response([
                    'access_token' => 'tok-fake',
                    'expires_in' => 3600,
                    'token_type' => 'bearer',
                ]),
                str_contains($url, '/search/movie') => Http::response(['results' => [[
                    'id' => 550,
                    'title' => 'El club de la lucha',
                    'release_date' => '1999-10-15',
                    'poster_path' => '/fightclub.jpg',
                    'popularity' => 61.4,
                ]]]),
                str_contains($url, '/search/tv') => Http::response(['results' => []]),
                str_contains($url, 'api.igdb.com/v4/games') => Http::response([[
                    'id' => 19560,
                    'name' => 'Fight Club',
                    'first_release_date' => 939427200000,
                    'total_rating' => 84.2,
                ]]),
                str_contains($url, '/movie/550/images') => Http::response(['posters' => [
                    ['file_path' => '/alt1.jpg'],
                    ['file_path' => '/alt2.jpg'],
                ]]),
                default => Http::response([], 404),
            };
        });
    }

    public function test_la_busqueda_unificada_muestra_resultados_de_ambos_catalogos(): void
    {
        $this->fakeCatalog();

        Livewire::actingAs($this->daniel)
            ->test(UnifiedSearch::class)
            ->set('query', 'fight')
            ->assertSee('El club de la lucha')
            ->assertSee('Fight Club')
            ->assertSee('Marcar vista')
            ->assertSee('Jugando')
            ->assertSee('Marcar jugado')
            ->assertSee('Lista de deseos')
            ->assertSee('Elegir portada');
    }

    public function test_guardar_un_resultado_lo_persiste_como_planeado(): void
    {
        $this->fakeCatalog();

        $result = [
            'type' => 'movie',
            'external_id' => '550',
            'title' => 'El club de la lucha',
            'release_year' => 1999,
            'poster_url' => 'https://image.tmdb.org/t/p/w500/fightclub.jpg',
            'backdrop_url' => null,
            'overview' => '...',
            'popularity' => 61.4,
            'source' => 'tmdb',
            'release_date' => '1999-10-15',
        ];

        Livewire::actingAs($this->daniel)
            ->test(UnifiedSearch::class)
            ->call('saveResult', $result)
            ->assertDispatched('toast');

        $item = MediaItem::query()->where('external_id', '550')->firstOrFail();
        $tracking = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->where('media_item_id', $item->id)
            ->firstOrFail();

        $this->assertSame(TrackingStatus::Planned, $tracking->status);
        $this->assertSame('1999-10-15', $item->release_date?->toDateString());
    }

    public function test_seguir_ahora_marca_como_en_curso(): void
    {
        $this->fakeCatalog();

        $result = [
            'type' => 'game',
            'external_id' => '19560',
            'title' => 'Fight Club',
            'release_year' => 1999,
            'poster_url' => null,
            'backdrop_url' => null,
            'overview' => null,
            'popularity' => 84.2,
            'source' => 'igdb',
            'release_date' => '1999-10-08',
        ];

        Livewire::actingAs($this->daniel)
            ->test(UnifiedSearch::class)
            ->call('trackNow', $result)
            ->assertDispatched('toast');

        $tracking = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->whereHas('mediaItem', fn ($query) => $query->where('title', 'Fight Club'))
            ->firstOrFail();

        $this->assertSame(TrackingStatus::InProgress, $tracking->status);
    }

    public function test_marcar_completado_guarda_pelicula_como_vista(): void
    {
        $this->fakeCatalog();

        $result = [
            'type' => 'movie',
            'external_id' => '550',
            'title' => 'El club de la lucha',
            'release_year' => 1999,
            'poster_url' => null,
            'backdrop_url' => null,
            'overview' => null,
            'popularity' => 61.4,
            'source' => 'tmdb',
            'release_date' => '1999-10-15',
        ];

        Livewire::actingAs($this->daniel)
            ->test(UnifiedSearch::class)
            ->call('markCompleted', $result)
            ->assertDispatched('toast');

        $tracking = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->whereHas('mediaItem', fn ($query) => $query->where('external_id', '550'))
            ->firstOrFail();

        $this->assertSame(TrackingStatus::Completed, $tracking->status);
        $this->assertSame(100.0, $tracking->progressValue());
    }

    public function test_marcar_pelicula_vista_desde_busqueda_sincroniza_duracion_y_suma_minutos(): void
    {
        Http::fake(function (Request $request) {
            $url = (string) $request->url();

            return match (true) {
                str_contains($url, '/movie/550/watch/providers') => Http::response(['results' => []]),
                str_contains($url, '/movie/550') => Http::response([
                    'id' => 550,
                    'title' => 'El club de la lucha',
                    'release_date' => '1999-10-15',
                    'runtime' => 139,
                    'genres' => [['id' => 18, 'name' => 'Drama']],
                ]),
                default => Http::response([], 404),
            };
        });

        $result = [
            'type' => 'movie',
            'external_id' => '550',
            'title' => 'El club de la lucha',
            'release_year' => 1999,
            'poster_url' => null,
            'backdrop_url' => null,
            'overview' => null,
            'popularity' => 61.4,
            'source' => 'tmdb',
            'release_date' => '1999-10-15',
        ];

        Livewire::actingAs($this->daniel)
            ->test(UnifiedSearch::class)
            ->call('markCompleted', $result);

        $tracking = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->whereHas('mediaItem', fn ($query) => $query->where('external_id', '550'))
            ->firstOrFail();

        $this->assertSame(139, $tracking->minutes_consumed);
    }

    public function test_el_selector_de_portadas_carga_alternativas_y_guarda_custom_poster(): void
    {
        $this->fakeCatalog();

        $result = [
            'type' => 'movie',
            'external_id' => '550',
            'title' => 'El club de la lucha',
            'release_year' => 1999,
            'poster_url' => 'https://image.tmdb.org/t/p/w500/fightclub.jpg',
            'backdrop_url' => null,
            'overview' => null,
            'popularity' => 61.4,
            'source' => 'tmdb',
            'release_date' => '1999-10-15',
        ];

        $component = Livewire::actingAs($this->daniel)
            ->test(UnifiedSearch::class)
            ->call('openPosterPicker', $result)
            ->assertSee('Portadas de El club de la lucha')
            ->assertSee('/alt1.jpg');

        $component->call('choosePoster', 'https://image.tmdb.org/t/p/w500/alt2.jpg');

        $tracking = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->whereHas('mediaItem', fn ($query) => $query->where('external_id', '550'))
            ->firstOrFail();

        $this->assertSame('https://image.tmdb.org/t/p/w500/alt2.jpg', $tracking->custom_poster_path);
    }

    public function test_la_portada_personalizada_valida_url(): void
    {
        $this->fakeCatalog();

        $result = [
            'type' => 'movie',
            'external_id' => '550',
            'title' => 'El club de la lucha',
            'release_year' => 1999,
            'poster_url' => null,
            'backdrop_url' => null,
            'overview' => null,
            'popularity' => 1.0,
            'source' => 'tmdb',
            'release_date' => null,
        ];

        Livewire::actingAs($this->daniel)
            ->test(UnifiedSearch::class)
            ->call('openPosterPicker', $result)
            ->set('customUrl', 'no-es-una-url')
            ->call('saveCustomUrl')
            ->assertHasErrors(['customUrl']);
    }

    public function test_restaurar_portada_original_vacía_el_custom_poster(): void
    {
        $this->fakeCatalog();

        $result = [
            'type' => 'movie',
            'external_id' => '550',
            'title' => 'El club de la lucha',
            'release_year' => 1999,
            'poster_url' => 'https://image.tmdb.org/t/p/w500/fightclub.jpg',
            'backdrop_url' => null,
            'overview' => null,
            'popularity' => 1.0,
            'source' => 'tmdb',
            'release_date' => null,
        ];

        $component = Livewire::actingAs($this->daniel)
            ->test(UnifiedSearch::class)
            ->call('openPosterPicker', $result)
            ->call('choosePoster', 'https://image.tmdb.org/t/p/w500/alt1.jpg');

        $component->call('openPosterPicker', $result);
        $component->call('chooseOriginal');

        $tracking = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->whereHas('mediaItem', fn ($query) => $query->where('external_id', '550'))
            ->firstOrFail();

        $this->assertNull($tracking->custom_poster_path);
    }

    public function test_sin_claves_se_muestra_el_estado_vacio(): void
    {
        config(['services.tmdb.key' => null, 'services.tmdb.read_token' => null]);
        config(['services.igdb.client_id' => null, 'services.igdb.client_secret' => null]);

        // Sin claves no se registra ningún canal y no hay red: resultados vacíos.
        Livewire::actingAs($this->daniel)
            ->test(UnifiedSearch::class)
            ->set('query', 'dune')
            ->assertSee('Sin resultados');
    }

    public function test_puede_filtrar_la_busqueda_solo_por_videojuegos_y_parsea_segundos_igdb(): void
    {
        Http::fake(function (Request $request) {
            $url = (string) $request->url();

            return match (true) {
                str_contains($url, 'id.twitch.tv') => Http::response([
                    'access_token' => 'tok-fake',
                    'expires_in' => 3600,
                    'token_type' => 'bearer',
                ]),
                str_contains($url, 'api.igdb.com/v4/games') => Http::response([[
                    'id' => 119133,
                    'name' => 'Elden Ring',
                    'first_release_date' => 1645747200, // segundos UNIX (2022-02-25)
                    'total_rating' => 95.2,
                    'total_rating_count' => 2388,
                ]]),
                default => Http::response([], 404),
            };
        });

        Livewire::actingAs($this->daniel)
            ->test(UnifiedSearch::class)
            ->call('setTypeFilter', 'game')
            ->set('query', 'elden ring')
            ->assertSee('Elden Ring')
            ->assertSee('2022')
            ->assertDontSee('1970');
    }
}
