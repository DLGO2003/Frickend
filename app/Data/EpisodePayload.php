<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Episodio normalizado descargado desde el proveedor de catálogo.
 */
final readonly class EpisodePayload
{
    public function __construct(
        public int $seasonNumber,
        public int $episodeNumber,
        public ?string $title,
        public ?string $airDate,
        public ?int $runtimeMin,
    ) {
    }
}
