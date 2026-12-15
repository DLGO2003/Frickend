<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TrackingStatus;
use App\Livewire\Series\SeriesChecklistModal;
use App\Models\Episode;
use App\Models\MediaItem;
use App\Models\Season;
use App\Models\User;
use App\Models\UserEpisodeWatch;
use App\Models\UserMediaTracking;
use App\Services\Tracking\TrackingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class SeriesChecklistTest extends TestCase
{
    use RefreshDatabase;

    private User $daniel;

    protected function setUp(): void
    {
        parent::setUp();

        (new DatabaseSeeder())->run();

        $this->daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();
    }

    public function test_abre_checklist_y_alterna_un_episodio_individual(): void
    {
        $tlou = MediaItem::query()->where('title', 'The Last of Us')->firstOrFail();

        // En el seeder, Daniel lleva hasta S02E02; S02E03 ("The Path") está emitido y sin ver.
        $s2e3 = Episode::query()
            ->where('media_item_id', $tlou->id)
            ->where('season_number', 2)
            ->where('episode_number', 3)
            ->firstOrFail();

        $component = Livewire::actingAs($this->daniel)
            ->test(SeriesChecklistModal::class)
            ->call('open', $tlou->id)
            ->assertSee('The Last of Us')
            ->assertSee('Temporada 1')
            ->assertSee('Temporada 2')
            ->assertSee('The Path')
            ->assertSee($s2e3->air_date->format('d/m/Y'));

        // Marcar S02E03 como visto -> llega al 100% de lo emitido (up_to_date).
        $component->call('toggleEpisode', $s2e3->id)
            ->assertDispatched('tracking-updated');

        $tracking = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->where('media_item_id', $tlou->id)
            ->firstOrFail();

        $this->assertSame(TrackingStatus::UpToDate, $tracking->status);
        $this->assertSame(100.0, $tracking->progressValue());
        $this->assertSame(2, $tracking->current_season);
        $this->assertSame(3, $tracking->current_episode);

        // Desmarcar S02E03 -> vuelve a in_progress y puntero a S02E02.
        $component->call('toggleEpisode', $s2e3->id)
            ->assertDispatched('tracking-updated');

        $tracking->refresh();

        $this->assertSame(TrackingStatus::InProgress, $tracking->status);
        $this->assertSame(2, $tracking->current_season);
        $this->assertSame(2, $tracking->current_episode);
    }

    public function test_marca_y_desmarca_una_temporada_completa(): void
    {
        $tlou = MediaItem::query()->where('title', 'The Last of Us')->firstOrFail();

        $season2 = Season::query()
            ->where('media_item_id', $tlou->id)
            ->where('season_number', 2)
            ->firstOrFail();

        $component = Livewire::actingAs($this->daniel)
            ->test(SeriesChecklistModal::class)
            ->call('open', $tlou->id);

        // Marcar Temporada 2 completa: solo debe marcar los 3 emitidos (no los 2 futuros).
        $component->call('setSeasonWatched', $season2->id, true)
            ->assertDispatched('toast')
            ->assertDispatched('tracking-updated');

        $watchedS2 = UserEpisodeWatch::query()
            ->where('user_id', $this->daniel->id)
            ->where('media_item_id', $tlou->id)
            ->whereHas('episode', fn ($q) => $q->where('season_number', 2))
            ->count();

        $this->assertSame(3, $watchedS2);

        $tracking = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->where('media_item_id', $tlou->id)
            ->firstOrFail();

        $this->assertSame(TrackingStatus::UpToDate, $tracking->status);

        // Desmarcar Temporada 2 completa -> puntero retrocede a S01E09.
        $component->call('setSeasonWatched', $season2->id, false)
            ->assertDispatched('toast')
            ->assertDispatched('tracking-updated');

        $watchedS2After = UserEpisodeWatch::query()
            ->where('user_id', $this->daniel->id)
            ->where('media_item_id', $tlou->id)
            ->whereHas('episode', fn ($q) => $q->where('season_number', 2))
            ->count();

        $this->assertSame(0, $watchedS2After);

        $tracking->refresh();
        $this->assertSame(1, $tracking->current_season);
        $this->assertSame(9, $tracking->current_episode);
        $this->assertSame(TrackingStatus::InProgress, $tracking->status);
    }

    public function test_marcar_serie_como_completada_marca_sus_episodios_emitidos(): void
    {
        $tlou = MediaItem::query()->where('title', 'The Last of Us')->firstOrFail();

        app(TrackingService::class)->changeStatus($this->daniel, $tlou, TrackingStatus::Completed);

        $watchedCount = UserEpisodeWatch::query()
            ->where('user_id', $this->daniel->id)
            ->where('media_item_id', $tlou->id)
            ->count();

        // 9 de T1 + 3 emitidos de T2 = 12 episodios regulares emitidos.
        $this->assertSame(12, $watchedCount);
    }

    public function test_al_salir_nueva_temporada_una_serie_vista_vuelve_a_en_progreso(): void
    {
        $tlou = MediaItem::query()->where('title', 'The Last of Us')->firstOrFail();
        $service = app(TrackingService::class);

        $service->changeStatus($this->daniel, $tlou, TrackingStatus::Completed);

        // Se estrena un nuevo episodio de la Temporada 3.
        $season3 = Season::query()->create([
            'media_item_id' => $tlou->id,
            'season_number' => 3,
            'name' => 'Temporada 3',
            'episode_count' => 1,
            'air_date' => now()->subDay()->toDateString(),
        ]);

        Episode::query()->create([
            'media_item_id' => $tlou->id,
            'season_id' => $season3->id,
            'season_number' => 3,
            'episode_number' => 1,
            'title' => 'Nuevo comienzo',
            'air_date' => now()->subDay()->toDateString(),
            'runtime_min' => 55,
        ]);

        $updated = $service->recalculateSeriesTrackings($tlou);

        $this->assertSame(1, $updated);

        $tracking = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->where('media_item_id', $tlou->id)
            ->firstOrFail();

        $this->assertSame(TrackingStatus::InProgress, $tracking->status);
        $this->assertNull($tracking->completed_at);
        $this->assertLessThan(100.0, $tracking->progressValue());
    }
}
