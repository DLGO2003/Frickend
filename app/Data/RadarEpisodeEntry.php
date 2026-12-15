<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Episode;
use App\Models\MediaItem;
use App\Models\UserMediaTracking;

/**
 * Episodio próximo a estrenarse dentro de la ventana del Radar Semanal.
 */
final readonly class RadarEpisodeEntry
{
    public function __construct(
        public Episode $episode,
        public MediaItem $series,
        public UserMediaTracking $tracking,
        public int $daysUntil,
    ) {
    }
}
