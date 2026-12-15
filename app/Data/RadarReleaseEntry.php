<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\MediaItem;
use App\Models\UserMediaTracking;

/**
 * Estreno planificado (película o videojuego) dentro de la ventana del Radar.
 */
final readonly class RadarReleaseEntry
{
    public function __construct(
        public MediaItem $mediaItem,
        public UserMediaTracking $tracking,
        public int $daysUntil,
    ) {
    }
}
