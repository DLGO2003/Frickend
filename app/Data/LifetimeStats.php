<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\MediaType;

/**
 * Estadísticas de tiempo de vida (basadas en minutes_consumed).
 */
final readonly class LifetimeStats
{
    public function __construct(
        public int $totalMinutes,
        public int $movieMinutes,
        public int $seriesMinutes,
        public int $gameMinutes,
        public int $trackedCount,
        public int $completedCount,
        public int $inProgressCount,
        public int $upToDateCount,
        public int $plannedCount,
        public int $pausedCount,
        public int $droppedCount,
        public int $dismissedCount,
    ) {
    }

    public function totalHours(): float
    {
        return round($this->totalMinutes / 60, 1);
    }

    public function minutesOf(MediaType $type): int
    {
        return match ($type) {
            MediaType::Movie => $this->movieMinutes,
            MediaType::Tv => $this->seriesMinutes,
            MediaType::Game => $this->gameMinutes,
        };
    }

    public function hoursOf(MediaType $type): float
    {
        return round($this->minutesOf($type) / 60, 1);
    }
}
