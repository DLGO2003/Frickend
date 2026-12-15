<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\MediaType;

/**
 * Ficha completa normalizada de un título (película, serie o videojuego).
 */
final readonly class MediaDetailPayload
{
    /**
     * @param list<string> $genres
     * @param array<string, mixed> $metadata
     * @param list<SeasonPayload> $seasons
     */
    public function __construct(
        public MediaType $type,
        public string $externalId,
        public string $title,
        public ?int $releaseYear,
        public ?string $posterUrl,
        public ?string $backdropUrl,
        public ?int $totalRuntimeMin,
        public int $airedEpisodesCount,
        public ?string $overview,
        public ?string $tagline,
        public array $genres = [],
        public array $metadata = [],
        public array $seasons = [],
        public ?string $releaseDate = null,
        public ?string $seriesStatus = null,
    ) {
    }
}
