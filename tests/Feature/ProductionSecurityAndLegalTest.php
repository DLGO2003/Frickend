<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MediaType;
use App\Enums\TrackingStatus;
use App\Jobs\RefreshMediaItemJob;
use App\Livewire\Search\UnifiedSearch;
use App\Models\CustomList;
use App\Models\MediaItem;
use App\Models\User;
use App\Models\UserMediaTracking;
use App\Services\Catalog\Igdb\IgdbService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Sleep;
use Livewire\Livewire;
use Tests\TestCase;

final class ProductionSecurityAndLegalTest extends TestCase
{
    use RefreshDatabase;

    public function test_buscador_requiere_autenticacion_y_rutas_legales_son_publicas(): void
    {
        $this->get(route('search'))->assertRedirect(route('login'));
        $this->get('/register')->assertOk()->assertSee('Crear cuenta');
        $this->get('/registro')->assertRedirect('/register');

        $this->get('/privacy-policy')
            ->assertOk()
            ->assertSee('Política de Privacidad')
            ->assertSee('TMDB')
            ->assertSee('IGDB')
            ->assertSee('JustWatch');

        $this->get('/terms')
            ->assertOk()
            ->assertSee('Términos de Uso')
            ->assertSee('This product uses the TMDB API but is not endorsed or certified by TMDB.');
    }

    public function test_el_footer_global_muestra_info_del_proyecto_contacto_y_enlaces_legales(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('danileogutierrez@gmail.com')
            ->assertSee('https://github.com/DLGO2003')
            ->assertSee('https://portfolio-daniel.homelabvps.dev/')
            ->assertSee('/credits')
            ->assertSee('/privacy-policy')
            ->assertSee('/terms');

        $this->get('/credits')
            ->assertOk()
            ->assertSee('This product uses the TMDB API but is not endorsed or certified by TMDB.')
            ->assertSee('Este producto utiliza la API de TMDB, pero no está avalado ni certificado por TMDB.')
            ->assertSee('IGDB')
            ->assertSee('JustWatch');
    }

    public function test_policies_aislan_trackings_y_listas_por_usuario(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $media = MediaItem::query()->create([
            'type' => \App\Enums\MediaType::Movie,
            'external_id' => '7777',
            'title' => 'Película de Prueba',
        ]);

        $tracking = UserMediaTracking::query()->create([
            'user_id' => $owner->id,
            'media_item_id' => $media->id,
            'status' => \App\Enums\TrackingStatus::Planned,
        ]);

        $list = CustomList::query()->create([
            'user_id' => $owner->id,
            'name' => 'Privada',
            'type' => \App\Enums\CustomListType::Standard,
            'is_public' => false,
        ]);

        $this->assertTrue(Gate::forUser($owner)->allows('update', $tracking));
        $this->assertFalse(Gate::forUser($stranger)->allows('update', $tracking));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $list));
        $this->assertFalse(Gate::forUser($stranger)->allows('view', $list));
        $this->assertFalse(Gate::forUser($stranger)->allows('update', $list));
    }

    public function test_buscador_aplica_rate_limiting_para_proteger_cuotas_api(): void
    {
        $user = User::factory()->create();
        $key = 'catalog-search:' . $user->id;
        RateLimiter::clear($key);

        for ($i = 0; $i < 30; $i++) {
            RateLimiter::hit($key, 60);
        }

        Livewire::actingAs($user)
            ->test(UnifiedSearch::class)
            ->set('query', 'Dune')
            ->assertDispatched('toast', type: 'error');
    }

    public function test_comando_refresh_stale_prioriza_activos_y_despacha_jobs_escalonados(): void
    {
        Queue::fake();

        $user = User::factory()->create();

        $fresh = MediaItem::query()->create([
            'type' => MediaType::Movie,
            'external_id' => '1001',
            'title' => 'Reciente',
            'last_synced_at' => now()->subDays(10),
        ]);

        $staleInactive = MediaItem::query()->create([
            'type' => MediaType::Movie,
            'external_id' => '1002',
            'title' => 'Vieja sin usuarios',
            'last_synced_at' => now()->subDays(120),
        ]);

        $staleActive = MediaItem::query()->create([
            'type' => MediaType::Tv,
            'external_id' => '1003',
            'title' => 'Serie activa vieja',
            'last_synced_at' => now()->subDays(100),
        ]);

        UserMediaTracking::query()->create([
            'user_id' => $user->id,
            'media_item_id' => $staleActive->id,
            'status' => TrackingStatus::InProgress,
        ]);

        $this->artisan('media:refresh-stale', ['--limit' => 1])
            ->assertSuccessful();

        // Con --limit=1 debe priorizar el título con seguimiento activo frente al inactivo.
        Queue::assertPushed(RefreshMediaItemJob::class, 1);
        Queue::assertPushed(RefreshMediaItemJob::class, static fn (RefreshMediaItemJob $job): bool => $job->mediaItemId === $staleActive->id);
        Queue::assertNotPushed(RefreshMediaItemJob::class, static fn (RefreshMediaItemJob $job): bool => $job->mediaItemId === $fresh->id);
    }

    public function test_comando_prune_orphans_elimina_solo_medios_huerfanos_antiguos(): void
    {
        $user = User::factory()->create();

        $orphanOld = MediaItem::query()->create([
            'type' => MediaType::Movie,
            'external_id' => '2001',
            'title' => 'Huérfana antigua',
        ]);
        MediaItem::query()->whereKey($orphanOld->id)->update(['updated_at' => now()->subDays(200)]);

        $trackedOld = MediaItem::query()->create([
            'type' => MediaType::Movie,
            'external_id' => '2002',
            'title' => 'Seguida antigua',
        ]);
        MediaItem::query()->whereKey($trackedOld->id)->update(['updated_at' => now()->subDays(200)]);

        UserMediaTracking::query()->create([
            'user_id' => $user->id,
            'media_item_id' => $trackedOld->id,
            'status' => TrackingStatus::Completed,
        ]);

        $this->artisan('media:prune-orphans', ['--days' => 180])
            ->assertSuccessful();

        $this->assertNull(MediaItem::query()->find($orphanOld->id));
        $this->assertNotNull(MediaItem::query()->find($trackedOld->id));
    }

    public function test_igdb_reintenta_ante_429_y_service_worker_excluye_rutas_dinamicas(): void
    {
        Sleep::fake();

        config()->set('services.igdb.client_id', 'cid-test');
        config()->set('services.igdb.client_secret', 'sec-test');

        Http::fake([
            'id.twitch.tv/oauth2/token*' => Http::response([
                'access_token' => 'token-igdb-test',
                'expires_in' => 3600,
            ], 200),
            'api.igdb.com/v4/games*' => Http::sequence()
                ->push(['message' => 'Too Many Requests'], 429, ['Retry-After' => '1'])
                ->push([[
                    'id' => 999,
                    'name' => 'Hades II',
                    'first_release_date' => 1767225600,
                ]], 200),
        ]);

        $results = app(IgdbService::class)->searchGames('Hades', 5);
        $this->assertCount(1, $results);
        $this->assertSame('Hades II', $results[0]->title);

        $sw = (string) File::get(public_path('service-worker.js'));
        $this->assertStringContainsString("request.method !== 'GET'", $sw);
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);
        $this->assertStringContainsString('/livewire', $sw);
        $this->assertStringContainsString('/login', $sw);
        $this->assertStringContainsString('/register', $sw);
    }
}
