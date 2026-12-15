<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Temporada normalizada. Las temporadas resumen (sin descargar episodios)
 * viajan con `$episodes = []`.
 */
final readonly class SeasonPayload
{
    /**
     * @param list<EpisodePayload> $episodes
     */
    public function __construct(
        public int $seasonNumber,
        public ?string $name,
        public ?int $episodeCount,
        public ?string $airDate,
        public array $episodes = [],
    ) {
    }
}
