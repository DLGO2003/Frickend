<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\MediaType;
use App\Models\Season;
use Illuminate\Support\Carbon;

/**
 * Instantánea del Radar Semanal: próximos episodios/temporadas de series,
 * estrenos de películas y estrenos de videojuegos.
 */
final readonly class RadarSnapshot
{
    /**
     * @param  list<RadarEpisodeEntry>  $episodes
     * @param  list<RadarReleaseEntry>  $releases
     * @param  list<array{season: Season, daysUntil: int}>  $upcomingSeasons
     */
    public function __construct(
        public array $episodes,
        public array $releases,
        public Carbon $generatedAt,
        public array $upcomingSeasons = [],
    ) {
    }

    /**
     * @return list<RadarReleaseEntry>
     */
    public function tvReleases(): array
    {
        return array_values(array_filter(
            $this->releases,
            static fn (RadarReleaseEntry $entry): bool => $entry->mediaItem->type === MediaType::Tv,
        ));
    }

    /**
     * @return list<RadarReleaseEntry>
     */
    public function movieReleases(): array
    {
        return array_values(array_filter(
            $this->releases,
            static fn (RadarReleaseEntry $entry): bool => $entry->mediaItem->type === MediaType::Movie,
        ));
    }

    /**
     * @return list<RadarReleaseEntry>
     */
    public function gameReleases(): array
    {
        return array_values(array_filter(
            $this->releases,
            static fn (RadarReleaseEntry $entry): bool => $entry->mediaItem->type === MediaType::Game,
        ));
    }

    public function isEmpty(): bool
    {
        return $this->episodes === [] && $this->upcomingSeasons === [] && $this->releases === [];
    }

    public function totalEntries(): int
    {
        return count($this->episodes) + count($this->upcomingSeasons) + count($this->releases);
    }
}
