<?php

declare(strict_types=1);

namespace App\Services\Stats;

use App\Data\LifetimeStats;
use App\Data\RadarEpisodeEntry;
use App\Data\RadarReleaseEntry;
use App\Data\RadarSnapshot;
use App\Enums\MediaType;
use App\Enums\TrackingStatus;
use App\Models\Episode;
use App\Models\MediaItem;
use App\Models\Season;
use App\Models\User;
use App\Models\UserMediaTracking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Estadísticas de Tiempo de Vida y Radar Semanal (Fase 3).
 *
 * Todas las consultas leen la columna precalculada `minutes_consumed`
 * (SUM en MySQL), por lo que responder es cuestión de milisegundos.
 */
final class StatsService
{
    private const int LIFETIME_CACHE_TTL = 600;

    private const int RADAR_CACHE_TTL = 300;

    /**
     * Invalida la caché de estadísticas y radar para un usuario concreto
     * cuando cambia cualquiera de sus seguimientos.
     */
    public function invalidateForUser(int $userId): void
    {
        $key = $this->userVersionKey($userId);
        $next = ((int) Cache::get($key, 0)) + 1;

        Cache::forever($key, $next);
    }

    /**
     * Invalida las cachés de radar de todos los usuarios cuando se sincronizan
     * nuevas temporadas, episodios o fechas de estreno en el catálogo.
     */
    public function bumpCatalogVersion(): void
    {
        $key = 'stats.catalog.version';
        $next = ((int) Cache::get($key, 0)) + 1;

        Cache::forever($key, $next);
    }

    /**
     * Radar Semanal:
     *  - Episodios que se estrenan en los próximos `$episodeWindowDays` días
     *    de series en curso o al día.
     *  - Películas y videojuegos planificados con estreno en los próximos
     *    `$releaseWindowDays` días.
     */
    public function weeklyRadar(
        User $user,
        int $episodeWindowDays = 7,
        ?int $releaseWindowDays = null,
    ): RadarSnapshot {
        $now = Carbon::now();
        $cacheKey = sprintf(
            'stats.radar.u%d.uv%d.cv%d.%s.%s.%d.%s',
            $user->id,
            $this->userVersion($user->id),
            $this->catalogVersion(),
            $now->toDateString(),
            md5($now->timezoneName),
            $episodeWindowDays,
            $releaseWindowDays === null ? 'all' : (string) $releaseWindowDays,
        );

        return Cache::remember($cacheKey, self::RADAR_CACHE_TTL, function () use ($user, $episodeWindowDays, $releaseWindowDays, $now): RadarSnapshot {
            return $this->computeWeeklyRadar($user, $episodeWindowDays, $releaseWindowDays, $now);
        });
    }

    private function computeWeeklyRadar(
        User $user,
        int $episodeWindowDays,
        ?int $releaseWindowDays,
        Carbon $now,
    ): RadarSnapshot {

        $seriesTrackingsFilter = function (Builder $mediaQuery) use ($user): void {
            $mediaQuery->whereHas('trackings', function (Builder $query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->whereIn('status', [
                        TrackingStatus::InProgress->value,
                        TrackingStatus::UpToDate->value,
                        TrackingStatus::Planned->value,
                        TrackingStatus::Completed->value,
                    ]);
            })->where(function (Builder $statusQuery) use ($user): void {
                $statusQuery->whereHas('trackings', function (Builder $active) use ($user): void {
                    $active->where('user_id', $user->id)
                        ->whereIn('status', [
                            TrackingStatus::InProgress->value,
                            TrackingStatus::UpToDate->value,
                            TrackingStatus::Planned->value,
                        ]);
                })->orWhere(function (Builder $returning): void {
                    $returning->whereNull('series_status')
                        ->orWhereNotIn('series_status', ['Ended', 'Canceled']);
                });
            });
        };

        $weekEnd = $now->copy()->addDays($episodeWindowDays)->toDateString();

        // 1) Todos los episodios que se estrenan en los próximos 7 días.
        $weekEpisodes = Episode::query()
            ->where('season_number', '>', 0)
            ->whereBetween('air_date', [$now->toDateString(), $weekEnd])
            ->whereHas('mediaItem', $seriesTrackingsFilter)
            ->with([
                'mediaItem.trackings' => fn (HasMany $query) => $query->where('user_id', $user->id),
            ])
            ->orderBy('air_date')
            ->orderBy('season_number')
            ->orderBy('episode_number')
            ->get();

        $seriesWithWeekEpisodes = $weekEpisodes->pluck('media_item_id')->unique()->all();

        // 2) Para series sin episodio esta semana, su próximo capítulo futuro (1 por serie).
        $laterEpisodes = Episode::query()
            ->where('season_number', '>', 0)
            ->whereDate('air_date', '>', $weekEnd)
            ->when($seriesWithWeekEpisodes !== [], static function (Builder $query) use ($seriesWithWeekEpisodes): void {
                $query->whereNotIn('media_item_id', $seriesWithWeekEpisodes);
            })
            ->whereHas('mediaItem', $seriesTrackingsFilter)
            ->with([
                'mediaItem.trackings' => fn (HasMany $query) => $query->where('user_id', $user->id),
            ])
            ->orderBy('air_date')
            ->orderBy('season_number')
            ->orderBy('episode_number')
            ->get()
            ->unique('media_item_id')
            ->values();

        $episodes = $weekEpisodes->concat($laterEpisodes);

        $episodeEntries = $episodes->map(function (Episode $episode) use ($user, $now): RadarEpisodeEntry {
            /** @var UserMediaTracking $tracking */
            $tracking = $episode->mediaItem->trackings->firstWhere('user_id', $user->id);

            return new RadarEpisodeEntry(
                episode: $episode,
                series: $episode->mediaItem,
                tracking: $tracking,
                daysUntil: (int) round($now->copy()->startOfDay()->diffInDays(Carbon::parse($episode->air_date), false)),
            );
        })->all();

        $releasesQuery = MediaItem::query()
            ->whereIn('type', [MediaType::Movie->value, MediaType::Game->value, MediaType::Tv->value])
            ->whereNotNull('release_date')
            ->whereDate('release_date', '>=', $now->toDateString())
            ->whereHas('trackings', function (Builder $query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->where('status', TrackingStatus::Planned->value);
            })
            ->with([
                'trackings' => fn (HasMany $query) => $query->where('user_id', $user->id),
            ])
            ->orderBy('release_date');

        if ($releaseWindowDays !== null) {
            $releasesQuery->whereDate('release_date', '<=', $now->copy()->addDays($releaseWindowDays)->toDateString());
        }

        $releases = $releasesQuery->get();

        $releaseEntries = $releases->map(function (MediaItem $item) use ($user, $now): RadarReleaseEntry {
            /** @var UserMediaTracking $tracking */
            $tracking = $item->trackings->firstWhere('user_id', $user->id);

            return new RadarReleaseEntry(
                mediaItem: $item,
                tracking: $tracking,
                daysUntil: (int) round($now->copy()->startOfDay()->diffInDays(Carbon::parse($item->release_date), false)),
            );
        })->all();

        $episodeSeasonKeys = array_map(
            static fn (RadarEpisodeEntry $entry): string => $entry->series->id . ':' . $entry->episode->season_number,
            $episodeEntries,
        );

        $upcomingSeasonsQuery = Season::query()
            ->where('season_number', '>', 0)
            ->whereNotNull('air_date')
            ->whereDate('air_date', '>=', $now->toDateString())
            ->whereHas('mediaItem', function (Builder $mediaQuery) use ($user): void {
                $mediaQuery->whereHas('trackings', function (Builder $query) use ($user): void {
                    $query->where('user_id', $user->id)
                        ->whereIn('status', [
                            TrackingStatus::InProgress->value,
                            TrackingStatus::UpToDate->value,
                            TrackingStatus::Planned->value,
                            TrackingStatus::Completed->value,
                        ]);
                })->where(function (Builder $statusQuery) use ($user): void {
                    $statusQuery->whereHas('trackings', function (Builder $active) use ($user): void {
                        $active->where('user_id', $user->id)
                            ->whereIn('status', [
                                TrackingStatus::InProgress->value,
                                TrackingStatus::UpToDate->value,
                                TrackingStatus::Planned->value,
                            ]);
                    })->orWhere(function (Builder $returning): void {
                        $returning->whereNull('series_status')
                            ->orWhereNotIn('series_status', ['Ended', 'Canceled']);
                    });
                });
            })
            ->with('mediaItem')
            ->orderBy('air_date');

        if ($releaseWindowDays !== null) {
            $upcomingSeasonsQuery->whereDate('air_date', '<=', $now->copy()->addDays($releaseWindowDays)->toDateString());
        }

        $upcomingSeasons = $upcomingSeasonsQuery->get()
            ->reject(static fn (Season $season): bool => in_array(
                $season->media_item_id . ':' . $season->season_number,
                $episodeSeasonKeys,
                true,
            ))
            ->map(static fn (Season $season): array => [
                'season' => $season,
                'daysUntil' => (int) round($now->copy()->startOfDay()->diffInDays(Carbon::parse($season->air_date), false)),
            ])
            ->values()
            ->all();

        return new RadarSnapshot(
            episodes: $episodeEntries,
            releases: $releaseEntries,
            generatedAt: $now,
            upcomingSeasons: $upcomingSeasons,
        );
    }

    /**
     * Estadísticas de Tiempo de Vida: minutos consumidos por tipo de medio
     * y distribución de estados, calculadas en tiempo real sobre MySQL.
     */
    public function lifetimeStats(User $user): LifetimeStats
    {
        $cacheKey = sprintf('stats.lifetime.u%d.uv%d', $user->id, $this->userVersion($user->id));

        return Cache::remember($cacheKey, self::LIFETIME_CACHE_TTL, function () use ($user): LifetimeStats {
            $minutesByType = DB::table('user_media_tracking')
                ->join('media_items', 'media_items.id', '=', 'user_media_tracking.media_item_id')
                ->where('user_media_tracking.user_id', $user->id)
                ->groupBy('media_items.type')
                ->selectRaw('media_items.type AS type, COALESCE(SUM(user_media_tracking.minutes_consumed), 0) AS minutes')
                ->pluck('minutes', 'type');

            $statusCounts = DB::table('user_media_tracking')
                ->where('user_id', $user->id)
                ->groupBy('status')
                ->selectRaw('status, COUNT(*) AS total')
                ->pluck('total', 'status');

            $movieMinutes = (int) ($minutesByType[MediaType::Movie->value] ?? 0);
            $seriesMinutes = (int) ($minutesByType[MediaType::Tv->value] ?? 0);
            $gameMinutes = (int) ($minutesByType[MediaType::Game->value] ?? 0);

            $completed = (int) ($statusCounts[TrackingStatus::Completed->value] ?? 0)
                + (int) ($statusCounts[TrackingStatus::Completed100->value] ?? 0);

            return new LifetimeStats(
                totalMinutes: $movieMinutes + $seriesMinutes + $gameMinutes,
                movieMinutes: $movieMinutes,
                seriesMinutes: $seriesMinutes,
                gameMinutes: $gameMinutes,
                trackedCount: (int) $statusCounts->sum(),
                completedCount: $completed,
                inProgressCount: (int) ($statusCounts[TrackingStatus::InProgress->value] ?? 0),
                upToDateCount: (int) ($statusCounts[TrackingStatus::UpToDate->value] ?? 0),
                plannedCount: (int) ($statusCounts[TrackingStatus::Planned->value] ?? 0),
                pausedCount: (int) ($statusCounts[TrackingStatus::Paused->value] ?? 0),
                droppedCount: (int) ($statusCounts[TrackingStatus::Dropped->value] ?? 0),
                dismissedCount: (int) ($statusCounts[TrackingStatus::Dismissed->value] ?? 0),
            );
        });
    }

    private function userVersionKey(int $userId): string
    {
        return 'stats.user.version.' . $userId;
    }

    private function userVersion(int $userId): int
    {
        return (int) Cache::get($this->userVersionKey($userId), 0);
    }

    private function catalogVersion(): int
    {
        return (int) Cache::get('stats.catalog.version', 0);
    }

    /**
     * Formato legible: "405 h 12 min" / "45 min" / "0 min".
     */
    public function formatMinutes(int $minutes): string
    {
        $minutes = max(0, $minutes);
        $hours = intdiv($minutes, 60);
        $remainder = $minutes % 60;

        if ($hours === 0) {
            return $remainder . ' min';
        }

        return $hours . ' h ' . $remainder . ' min';
    }
}
