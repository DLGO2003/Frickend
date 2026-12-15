<?php

declare(strict_types=1);

namespace App\Services\Tracking;

use App\Enums\TrackingStatus;
use App\Models\Episode;

/**
 * Aritmética pura del progreso: sin acceso a BD ni HTTP.
 *
 * Reglas del dominio (Fase 1):
 *  - El progreso de series = episodios vistos emitidos / episodios emitidos,
 *    excluyendo SIEMPRE la temporada 0 (especiales).
 *  - Si se alcanza el 100% de lo emitido y la serie sigue en emisión => up_to_date.
 *  - Si la serie ya finalizó => completed.
 */
final class ProgressCalculator
{
    private function __construct()
    {
    }

    /**
     * Porcentaje progresado, redondeado a 2 decimales y acotado a 100.
     */
    public static function progressPercent(int $watched, int $total): float
    {
        if ($total <= 0) {
            return 0.0;
        }

        return round(min(100.0, $watched / $total * 100), 2);
    }

    /**
     * Minutos consumidos a partir de los runtimes de los episodios vistos.
     *
     * @param iterable<Episode> $episodes
     */
    public static function minutesFromEpisodes(iterable $episodes): int
    {
        $total = 0;

        foreach ($episodes as $episode) {
            $total += $episode->runtime_min ?? 0;
        }

        return $total;
    }

    /**
     * Minutos consumidos por un juego según sus horas jugadas.
     */
    public static function gameMinutes(float $hoursPlayed): int
    {
        return (int) round($hoursPlayed * 60);
    }

    /**
     * Estado resultante tras recalcular el progreso de una serie.
     */
    public static function resolveSeriesStatus(int $watchedAired, int $airedTotal, bool $stillAiring): TrackingStatus
    {
        if ($airedTotal > 0 && $watchedAired >= $airedTotal) {
            return $stillAiring ? TrackingStatus::UpToDate : TrackingStatus::Completed;
        }

        return TrackingStatus::InProgress;
    }

    /**
     * Ordena dos posiciones (temporada, episodio): <0, 0 o >0.
     */
    public static function comparePosition(int $seasonA, int $episodeA, int $seasonB, int $episodeB): int
    {
        return [$seasonA, $episodeA] <=> [$seasonB, $episodeB];
    }
}
