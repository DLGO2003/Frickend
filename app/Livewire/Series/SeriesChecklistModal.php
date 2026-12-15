<?php

declare(strict_types=1);

namespace App\Livewire\Series;

use App\Models\Episode;
use App\Models\MediaItem;
use App\Models\Season;
use App\Models\UserEpisodeWatch;
use App\Models\UserMediaTracking;
use App\Services\Catalog\CatalogSyncService;
use App\Services\Catalog\Tmdb\TmdbService;
use App\Services\Tracking\TrackingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/**
 * Modal interactivo de checklist de series:
 * permite marcar/desmarcar temporadas completas y capítulos individuales.
 */
final class SeriesChecklistModal extends Component
{
    public ?int $mediaItemId = null;

    public ?int $expandedSeasonId = null;

    public bool $needsAutoSync = false;

    #[On('open-series-checklist')]
    public function open(int $mediaItemId): void
    {
        $series = MediaItem::query()
            ->whereKey($mediaItemId)
            ->with(['seasons' => fn ($q) => $q->orderBy('season_number')])
            ->first();

        if ($series === null || ! $series->type->isTv()) {
            $this->dispatch('series-checklist-ready');

            return;
        }

        $this->mediaItemId = $series->id;
        $this->needsAutoSync = $series->seasons->isEmpty() && app(TmdbService::class)->isConfigured();

        $this->selectInitialSeason($series);
        $this->dispatch('series-checklist-ready');
    }

    /**
     * Descarga automáticamente temporadas/episodios después de que el modal ya está visible
     * para no bloquear la apertura inicial.
     */
    public function autoSyncIfNeeded(): void
    {
        if (! $this->needsAutoSync) {
            return;
        }

        $this->needsAutoSync = false;
        $series = $this->currentSeries();

        if ($series === null || ! app(TmdbService::class)->isConfigured()) {
            return;
        }

        try {
            app(CatalogSyncService::class)->syncTvSeasons($series);
            $series->load(['seasons' => fn ($q) => $q->orderBy('season_number')]);
            $this->selectInitialSeason($series);
            $this->dispatch('tracking-updated');
        } catch (Throwable $exception) {
            Log::warning('Error descargando temporadas automáticamente en SeriesChecklistModal', [
                'media_item_id' => $series->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function close(): void
    {
        $this->mediaItemId = null;
        $this->expandedSeasonId = null;
        $this->needsAutoSync = false;
    }

    public function toggleExpand(int $seasonId): void
    {
        $this->expandedSeasonId = $this->expandedSeasonId === $seasonId ? null : $seasonId;
    }

    /**
     * Marca o desmarca un capítulo individual.
     */
    public function toggleEpisode(int $episodeId): void
    {
        $series = $this->currentSeries();

        if ($series === null) {
            return;
        }

        $episode = Episode::query()
            ->whereKey($episodeId)
            ->where('media_item_id', $series->id)
            ->first();

        if ($episode === null) {
            return;
        }

        try {
            app(TrackingService::class)->toggleEpisodeWatched(auth()->user(), $series, $episode);
        } catch (InvalidArgumentException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->dispatch('tracking-updated');
    }

    /**
     * Marca o desmarca todos los episodios emitidos de una temporada completa.
     */
    public function setSeasonWatched(int $seasonId, bool $watched): void
    {
        $series = $this->currentSeries();

        if ($series === null) {
            return;
        }

        $season = Season::query()
            ->whereKey($seasonId)
            ->where('media_item_id', $series->id)
            ->first();

        if ($season === null) {
            return;
        }

        try {
            app(TrackingService::class)->setSeasonWatched(auth()->user(), $series, $season, $watched);
        } catch (InvalidArgumentException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $label = $season->name ?: ('Temporada ' . $season->season_number);
        $message = $watched
            ? "{$label} marcada como vista"
            : "{$label} desmarcada";

        $this->dispatch('toast', message: $message, type: 'success');
        $this->dispatch('tracking-updated');
    }

    /**
     * Sincroniza temporadas y episodios desde TMDB bajo demanda si aún no existen en local.
     */
    public function syncEpisodes(): void
    {
        $series = $this->currentSeries();

        if ($series === null) {
            return;
        }

        if (! app(TmdbService::class)->isConfigured()) {
            $this->dispatch('toast', message: 'Configura TMDB_API_KEY en .env para descargar episodios', type: 'error');

            return;
        }

        try {
            app(CatalogSyncService::class)->syncTvSeasons($series);
        } catch (Throwable $exception) {
            Log::warning('Error sincronizando temporadas manualmente en SeriesChecklistModal', [
                'media_item_id' => $series->id,
                'error' => $exception->getMessage(),
            ]);

            $this->dispatch('toast', message: 'No se pudieron descargar los episodios desde TMDB', type: 'error');

            return;
        }

        $this->needsAutoSync = false;
        $this->open($series->id);
        $this->dispatch('toast', message: 'Temporadas y episodios sincronizados', type: 'success');
        $this->dispatch('tracking-updated');
    }

    public function render(): View
    {
        $series = $this->currentSeries();

        if ($series === null) {
            return view('livewire.series.series-checklist-modal', [
                'series' => null,
                'tracking' => null,
                'seasons' => collect(),
                'seasonStats' => [],
                'expandedEpisodes' => collect(),
                'watchedIds' => [],
                'tmdbConfigured' => false,
            ]);
        }

        // Cargamos solo las temporadas (sin hidratar los cientos de episodios de temporadas colapsadas).
        $seasons = Season::query()
            ->where('media_item_id', $series->id)
            ->orderByRaw('CASE WHEN season_number = 0 THEN 1 ELSE 0 END')
            ->orderBy('season_number')
            ->get();

        $tracking = UserMediaTracking::query()
            ->forUser(auth()->user())
            ->where('media_item_id', $series->id)
            ->first();

        // Contadores de todas las temporadas en 1 sola consulta SQL agregada.
        $today = now()->toDateString();
        $seasonStats = DB::table('episodes as e')
            ->leftJoin('user_episode_watches as w', function ($join): void {
                $join->on('w.episode_id', '=', 'e.id')
                    ->where('w.user_id', '=', auth()->id());
            })
            ->where('e.media_item_id', $series->id)
            ->groupBy('e.season_id')
            ->selectRaw(
                'e.season_id, '
                . 'COUNT(e.id) AS total_count, '
                . 'SUM(CASE WHEN e.air_date IS NULL OR DATE(e.air_date) <= ? THEN 1 ELSE 0 END) AS aired_count, '
                . 'COUNT(w.id) AS watched_count, '
                . 'SUM(CASE WHEN w.id IS NOT NULL AND (e.air_date IS NULL OR DATE(e.air_date) <= ?) THEN 1 ELSE 0 END) AS watched_aired_count',
                [$today, $today],
            )
            ->get()
            ->mapWithKeys(static fn (object $row): array => [
                (int) $row->season_id => [
                    'total' => (int) $row->total_count,
                    'aired' => (int) $row->aired_count,
                    'watched' => (int) $row->watched_count,
                    'watched_aired' => (int) $row->watched_aired_count,
                ],
            ])
            ->all();

        // Hidratamos únicamente los episodios de la temporada actualmente expandida.
        $expandedEpisodes = $this->expandedSeasonId !== null
            ? Episode::query()
                ->where('media_item_id', $series->id)
                ->where('season_id', $this->expandedSeasonId)
                ->orderBy('episode_number')
                ->get()
            : collect();

        /** @var array<int, true> $watchedIds */
        $watchedIds = $expandedEpisodes->isNotEmpty()
            ? UserEpisodeWatch::query()
                ->where('user_id', auth()->id())
                ->whereIn('episode_id', $expandedEpisodes->pluck('id'))
                ->pluck('episode_id')
                ->mapWithKeys(static fn (int|string $id): array => [(int) $id => true])
                ->all()
            : [];

        return view('livewire.series.series-checklist-modal', [
            'series' => $series,
            'tracking' => $tracking,
            'seasons' => $seasons,
            'seasonStats' => $seasonStats,
            'expandedEpisodes' => $expandedEpisodes,
            'watchedIds' => $watchedIds,
            'tmdbConfigured' => app(TmdbService::class)->isConfigured(),
        ]);
    }

    private function selectInitialSeason(MediaItem $series): void
    {
        $tracking = UserMediaTracking::query()
            ->forUser(auth()->user())
            ->where('media_item_id', $series->id)
            ->first();

        $preferredSeason = $tracking !== null && $tracking->current_season > 0
            ? $series->seasons->firstWhere('season_number', $tracking->current_season)
            : null;

        $firstRegular = $series->seasons->first(static fn (Season $season): bool => ! $season->isSpecial());

        $this->expandedSeasonId = ($preferredSeason ?? $firstRegular ?? $series->seasons->first())?->id;
    }

    private function currentSeries(): ?MediaItem
    {
        if ($this->mediaItemId === null) {
            return null;
        }

        return MediaItem::query()->whereKey($this->mediaItemId)->first();
    }
}
