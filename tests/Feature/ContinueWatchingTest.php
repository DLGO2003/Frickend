<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Dashboard\ContinueWatching;
use App\Models\MediaItem;
use App\Models\User;
use App\Models\UserEpisodeWatch;
use App\Models\UserMediaTracking;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class ContinueWatchingTest extends TestCase
{
    use RefreshDatabase;

    private User $daniel;

    protected function setUp(): void
    {
        parent::setUp();

        (new DatabaseSeeder())->run();

        $this->daniel = User::query()->where('email', 'daniel@frickend.test')->firstOrFail();
    }

    public function test_la_fila_lista_los_titulos_en_curso(): void
    {
        Livewire::actingAs($this->daniel)
            ->test(ContinueWatching::class)
            ->assertSee('The Last of Us')
            ->assertSee('Shōgun')
            ->assertSee('Elden Ring')
            ->assertSee('Siguiente: S02E03');
    }

    public function test_mas_un_episodio_avanza_progreso_puntero_y_estado(): void
    {
        $tracking = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->whereHas('mediaItem', fn ($query) => $query->where('title', 'The Last of Us'))
            ->firstOrFail();

        Livewire::actingAs($this->daniel)
            ->test(ContinueWatching::class)
            ->call('advanceEpisode', $tracking->id)
            ->assertDispatched('toast')
            ->assertDispatched('tracking-updated');

        $tracking->refresh();

        $this->assertSame(2, $tracking->current_season);
        $this->assertSame(3, $tracking->current_episode);
        $this->assertSame('up_to_date', $tracking->status->value);
        $this->assertSame(100.0, $tracking->progressValue());
        $this->assertSame(690, $tracking->minutes_consumed);

        $watchCount = UserEpisodeWatch::query()
            ->where('user_id', $this->daniel->id)
            ->where('media_item_id', $tracking->media_item_id)
            ->count();

        $this->assertSame(12, $watchCount);
    }

    public function test_mas_un_episodio_sin_emitidos_pendientes_falla_con_toast(): void
    {
        $shogun = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->whereHas('mediaItem', fn ($query) => $query->where('title', 'Shōgun'))
            ->firstOrFail();

        Livewire::actingAs($this->daniel)
            ->test(ContinueWatching::class)
            ->call('advanceEpisode', $shogun->id)
            ->assertDispatched('toast');

        $shogun->refresh();
        $this->assertSame('up_to_date', $shogun->status->value);
    }

    public function test_el_control_de_juegos_actualiza_porcentaje(): void
    {
        $eldenRing = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->whereHas('mediaItem', fn ($query) => $query->where('title', 'Elden Ring'))
            ->firstOrFail();

        Livewire::actingAs($this->daniel)
            ->test(ContinueWatching::class)
            ->call('bumpGameProgress', $eldenRing->id, 10.0)
            ->assertDispatched('toast');

        $eldenRing->refresh();
        $this->assertSame(72.0, $eldenRing->progressValue());

        Livewire::actingAs($this->daniel)
            ->test(ContinueWatching::class)
            ->call('setGameProgress', $eldenRing->id, 35.0);

        $eldenRing->refresh();
        $this->assertSame(35.0, $eldenRing->progressValue());
    }

    public function test_marcar_vista_completa_una_pelicula(): void
    {
        $spiderVerse = UserMediaTracking::query()
            ->where('user_id', $this->daniel->id)
            ->whereHas('mediaItem', fn ($query) => $query->where('title', 'Spider-Man: Across the Spider-Verse'))
            ->firstOrFail();

        Livewire::actingAs($this->daniel)
            ->test(ContinueWatching::class)
            ->call('complete', $spiderVerse->id)
            ->assertDispatched('toast');

        $spiderVerse->refresh();

        $this->assertSame('completed', $spiderVerse->status->value);
        $this->assertSame(100.0, $spiderVerse->progressValue());
        $this->assertSame(140, $spiderVerse->minutes_consumed);
    }

    public function test_no_se_puede_acceder_a_trackings_ajenos(): void
    {
        $ana = User::query()->where('email', 'ana@frickend.test')->firstOrFail();

        $anaTracking = UserMediaTracking::query()
            ->where('user_id', $ana->id)
            ->firstOrFail();

        $before = $anaTracking->progress_percent;

        Livewire::actingAs($this->daniel)
            ->test(ContinueWatching::class)
            ->call('bumpGameProgress', $anaTracking->id, 50.0);

        $anaTracking->refresh();
        $this->assertSame($before, $anaTracking->progress_percent);
    }

    public function test_la_fila_no_muestra_titulos_descartados(): void
    {
        $marvels = MediaItem::query()->where('title', 'The Marvels')->firstOrFail();

        Livewire::actingAs($this->daniel)
            ->test(ContinueWatching::class)
            ->assertDontSee($marvels->title);
    }
}
