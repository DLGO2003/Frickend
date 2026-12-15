<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Data\RadarEpisodeEntry;
use App\Data\RadarReleaseEntry;
use App\Data\RadarSnapshot;
use App\Services\Stats\StatsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Widget del Radar Semanal: 3 cartas (Series, Películas y Videojuegos),
 * máximo 3 alertas visibles por carta y modal con el listado completo.
 */
final class WeeklyRadar extends Component
{
    public const int CARD_LIMIT = 3;

    public ?string $activeModal = null;

    #[On('tracking-updated')]
    public function refreshRadar(): void
    {
        // El simple re-renderizado del componente relee las consultas.
    }

    public function openModal(string $pillar): void
    {
        if (! in_array($pillar, ['series', 'movies', 'games'], true)) {
            return;
        }

        $this->activeModal = $pillar;
    }

    public function closeModal(): void
    {
        $this->activeModal = null;
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.weekly-radar-placeholder');
    }

    public function render(): View
    {
        $user = auth()->user();

        /** @var RadarSnapshot $radar */
        $radar = app(StatsService::class)->weeklyRadar($user);

        $seriesItems = $this->buildSeriesItems($radar);
        $movieItems = $this->buildReleaseItems($radar->movieReleases(), 'movie');
        $gameItems = $this->buildReleaseItems($radar->gameReleases(), 'game');

        $modalConfig = match ($this->activeModal) {
            'series' => [
                'title' => 'Series · capítulos y temporadas',
                'accent' => 'sky',
                'empty' => 'Sin capítulos ni temporadas próximas por estrenar.',
                'items' => $seriesItems,
            ],
            'movies' => [
                'title' => 'Películas · próximos estrenos',
                'accent' => 'violet',
                'empty' => 'Sin estrenos de películas planificados.',
                'items' => $movieItems,
            ],
            'games' => [
                'title' => 'Videojuegos · próximos estrenos',
                'accent' => 'emerald',
                'empty' => 'Sin estrenos de videojuegos planificados.',
                'items' => $gameItems,
            ],
            default => null,
        };

        return view('livewire.dashboard.weekly-radar', [
            'seriesItems' => $seriesItems,
            'movieItems' => $movieItems,
            'gameItems' => $gameItems,
            'cardLimit' => self::CARD_LIMIT,
            'modalConfig' => $modalConfig,
        ]);
    }

    /**
     * Combina próximos episodios, próximas temporadas y estrenos de series planificadas,
     * ordenados cronológicamente por fecha.
     *
     * @return list<array<string, mixed>>
     */
    private function buildSeriesItems(RadarSnapshot $radar): array
    {
        $items = [];
        $coveredSeriesIds = [];

        foreach ($radar->episodes as $entry) {
            $coveredSeriesIds[] = $entry->series->id;
            $code = sprintf('S%02dE%02d', $entry->episode->season_number, $entry->episode->episode_number);

            $items[] = [
                'media_item_id' => $entry->series->id,
                'title' => $entry->series->title,
                'subtitle' => $code . ' · ' . ($entry->episode->title ?? 'Episodio ' . $entry->episode->episode_number),
                'poster' => $entry->series->poster_path,
                'days_until' => $entry->daysUntil,
                'countdown' => $this->formatCountdown($entry->daysUntil, $entry->episode->air_date),
                'date_label' => $entry->episode->air_date->format('d/m/Y'),
                'sort_date' => $entry->episode->air_date->getTimestamp(),
            ];
        }

        foreach ($radar->upcomingSeasons as $seasonEntry) {
            $season = $seasonEntry['season'];
            $series = $season->mediaItem;
            $coveredSeriesIds[] = $series->id;

            $items[] = [
                'media_item_id' => $series->id,
                'title' => $series->title,
                'subtitle' => $season->name ?: ('Temporada ' . $season->season_number),
                'poster' => $series->poster_path,
                'days_until' => $seasonEntry['daysUntil'],
                'countdown' => $this->formatCountdown($seasonEntry['daysUntil'], $season->air_date),
                'date_label' => $season->air_date->format('d/m/Y'),
                'sort_date' => $season->air_date->getTimestamp(),
            ];
        }

        foreach ($radar->tvReleases() as $entry) {
            if (in_array($entry->mediaItem->id, $coveredSeriesIds, true)) {
                continue;
            }

            $items[] = [
                'media_item_id' => $entry->mediaItem->id,
                'title' => $entry->mediaItem->title,
                'subtitle' => 'Estreno de serie',
                'poster' => $entry->mediaItem->poster_path,
                'days_until' => $entry->daysUntil,
                'countdown' => $this->formatCountdown($entry->daysUntil, $entry->mediaItem->release_date),
                'date_label' => $entry->mediaItem->release_date->format('d/m/Y'),
                'sort_date' => $entry->mediaItem->release_date->getTimestamp(),
            ];
        }

        usort($items, static fn (array $a, array $b): int => $a['sort_date'] <=> $b['sort_date']);

        return $items;
    }

    /**
     * @param  list<RadarReleaseEntry>  $releases
     * @return list<array<string, mixed>>
     */
    private function buildReleaseItems(array $releases, string $kind): array
    {
        return array_map(function (RadarReleaseEntry $entry) use ($kind): array {
            $subtitle = $kind === 'movie'
                ? (implode(' · ', array_slice((array) ($entry->mediaItem->metadata['genres'] ?? []), 0, 2)) ?: 'Película')
                : ($entry->mediaItem->metadata['platforms'][0] ?? 'Videojuego');

            return [
                'media_item_id' => $entry->mediaItem->id,
                'title' => $entry->mediaItem->title,
                'subtitle' => $subtitle,
                'poster' => $entry->mediaItem->poster_path,
                'days_until' => $entry->daysUntil,
                'countdown' => $this->formatCountdown($entry->daysUntil, $entry->mediaItem->release_date),
                'date_label' => $entry->mediaItem->release_date->format('d/m/Y'),
                'sort_date' => $entry->mediaItem->release_date->getTimestamp(),
            ];
        }, $releases);
    }

    private function formatCountdown(int $daysUntil, Carbon $date): string
    {
        if ($daysUntil <= 0) {
            return 'Hoy';
        }

        if ($daysUntil <= 60) {
            return 'En ' . $daysUntil . ' d';
        }

        if ($daysUntil <= 365) {
            $months = max(2, (int) round($daysUntil / 30));

            return 'En ' . $months . ' meses';
        }

        return 'En ' . $date->year;
    }
}
