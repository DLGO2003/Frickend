<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\CatalogSearchResult;
use App\Enums\MediaType;
use App\Enums\TrackingStatus;
use App\Jobs\SyncMediaMetadataJob;
use App\Jobs\SyncTvSeasonsJob;
use App\Livewire\Auth\LoginForm;
use App\Livewire\Media\MediaDetailModal;
use App\Models\MediaItem;
use App\Models\User;
use App\Services\Catalog\CatalogSyncService;
use App\Services\Stats\StatsService;
use App\Services\Tracking\TrackingService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

final class PerformanceAndScalabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_from_search_result_no_sobreescribe_metadata_ya_sincronizado(): void
    {
        Queue::fake();

        $existing = MediaItem::query()->create([
            'type' => MediaType::Movie,
            'external_id' => '693134',
            'title' => 'Dune: Parte Dos',
            'release_year' => 2024,
            'metadata' => [
                'genres' => ['Ciencia ficción', 'Aventura'],
                'overview' => 'Sinopsis completa ya sincronizada.',
                'providers' => ['flatrate' => ['Max']],
            ],
            'last_synced_at' => now(),
        ]);

        $result = new CatalogSearchResult(
            type: MediaType::Movie,
            externalId: '693134',
            title: 'Dune: Part Two',
            releaseYear: 2024,
            posterUrl: null,
            backdropUrl: null,
            overview: 'Resumen parcial de búsqueda',
            popularity: 100.0,
            source: 'tmdb',
        );

        $stored = app(CatalogSyncService::class)->storeFromSearchResult($result);

        $this->assertSame($existing->id, $stored->id);
        $this->assertSame(['Ciencia ficción', 'Aventura'], $stored->metadata['genres']);
        $this->assertSame(['Max'], $stored->metadata['providers']['flatrate']);
        $this->assertSame(['Aventura', 'Ciencia ficción'], $stored->genres()->pluck('name')->all());
        Queue::assertNotPushed(SyncMediaMetadataJob::class);
    }

    public function test_popular_unified_cachea_resultados_por_pagina(): void
    {
        config()->set('services.tmdb.key', 'test-key');
        config()->set('services.tmdb.read_token', null);
        config()->set('services.igdb.client_id', null);
        config()->set('services.igdb.client_secret', null);

        Http::fake([
            'api.themoviedb.org/3/movie/popular*' => Http::response([
                'results' => [[
                    'id' => 101,
                    'title' => 'Película Popular',
                    'release_date' => '2026-05-01',
                    'poster_path' => '/pop.jpg',
                    'popularity' => 88.5,
                ]],
            ], 200),
            'api.themoviedb.org/3/tv/popular*' => Http::response([
                'results' => [[
                    'id' => 202,
                    'name' => 'Serie Popular',
                    'first_air_date' => '2026-06-01',
                    'poster_path' => '/tv.jpg',
                    'popularity' => 75.0,
                ]],
            ], 200),
        ]);

        $catalog = app(CatalogSyncService::class);
        $first = $catalog->popularUnified(12, 1);
        $second = $catalog->popularUnified(12, 1);

        $this->assertCount(2, $first);
        $this->assertCount(2, $second);
        // Solo debió disparar 2 peticiones HTTP (movie + tv) en la primera llamada; la segunda vino de caché.
        Http::assertSentCount(2);
    }

    public function test_stats_se_cachean_y_se_invalidan_al_cambiar_tracking(): void
    {
        $user = User::factory()->create();
        $movie = MediaItem::query()->create([
            'type' => MediaType::Movie,
            'external_id' => '9001',
            'title' => 'Interstellar',
            'total_runtime_min' => 169,
        ]);

        $stats = app(StatsService::class);
        $before = $stats->lifetimeStats($user);
        $this->assertSame(0, $before->movieMinutes);

        app(TrackingService::class)->startTracking($user, $movie, TrackingStatus::Completed);

        $after = $stats->lifetimeStats($user);
        $this->assertSame(169, $after->movieMinutes);
        $this->assertSame(1, $after->completedCount);
    }

    public function test_login_aplica_rate_limiting_tras_cinco_intentos_fallidos(): void
    {
        User::factory()->create([
            'email' => 'seguro@frickend.test',
            'password' => 'ClaveSegura123!',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            Livewire::test(LoginForm::class)
                ->set('email', 'seguro@frickend.test')
                ->set('password', 'clave-incorrecta')
                ->call('login')
                ->assertHasErrors('email');
        }

        // El 6.º intento debe ser bloqueado por rate limiting incluso con contraseña correcta.
        Livewire::test(LoginForm::class)
            ->set('email', 'seguro@frickend.test')
            ->set('password', 'ClaveSegura123!')
            ->call('login')
            ->assertHasErrors('email')
            ->assertSee('Demasiados intentos de inicio de sesión');

        $this->assertGuest();
    }

    public function test_jobs_de_sincronizacion_son_unicos_por_media_item(): void
    {
        $metaJob = new SyncMediaMetadataJob(42);
        $seasonsJob = new SyncTvSeasonsJob(42);

        $this->assertInstanceOf(ShouldBeUnique::class, $metaJob);
        $this->assertInstanceOf(ShouldBeUnique::class, $seasonsJob);
        $this->assertSame('42', $metaJob->uniqueId());
        $this->assertSame('42', $seasonsJob->uniqueId());
    }

    public function test_media_detail_modal_cachea_vistas_previas_externas(): void
    {
        config()->set('services.tmdb.key', 'test-key');
        config()->set('services.tmdb.read_token', null);

        Http::fake([
            'api.themoviedb.org/3/movie/555*' => Http::response([
                'id' => 555,
                'title' => 'Película Cacheada',
                'release_date' => '2026-08-10',
                'overview' => 'Sinopsis desde TMDB',
                'runtime' => 118,
                'genres' => [['id' => 28, 'name' => 'Acción']],
            ], 200),
        ]);

        $preview = [
            'type' => 'movie',
            'external_id' => '555',
            'title' => 'Película Cacheada',
        ];

        Livewire::test(MediaDetailModal::class)
            ->call('openFromMediaItem', null, $preview)
            ->assertSet('open', true)
            ->assertSee('Película Cacheada')
            ->assertSee('Acción')
            ->assertDispatched('media-detail-ready')
            ->call('close')
            ->call('openFromMediaItem', null, $preview)
            ->assertSet('open', true)
            ->assertSee('Acción');

        Http::assertSentCount(1);
    }
}
