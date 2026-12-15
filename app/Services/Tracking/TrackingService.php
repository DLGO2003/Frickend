<?php

declare(strict_types=1);

namespace App\Services\Tracking;

use App\Actions\Tracking\PropagateCoopProgressAction;
use App\Data\CatalogSearchResult;
use App\Enums\BurstDecision;
use App\Enums\TrackingStatus;
use App\Models\Episode;
use App\Models\MediaItem;
use App\Models\Season;
use App\Models\User;
use App\Models\UserEpisodeWatch;
use App\Models\UserMediaTracking;
use App\Services\Catalog\CatalogSyncService;
use App\Services\Stats\StatsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Servicio central de seguimiento (Fase 3).
 *
 * Toda mutación de progreso ocurre dentro de una transacción ACID con bloqueo
 * pesimista (`lockForUpdate`) sobre la fila de `user_media_tracking`, de modo
 * que dos clics simultáneos de "+1 Ep" nunca computen el mismo episodio dos
 * veces. Tras cada mutación se propaga el progreso a participantes co-op.
 *
 * Semántica del puntero `current_season`/`current_episode`:
 *   = ÚLTIMO episodio visto (temporada 0 y episodio 0 = ninguno todavía),
 *   por coherencia con el DEFAULT (1, 0) del esquema de la Fase 1.
 *   El "siguiente por ver" lo derivan las vistas como puntero + 1 posición.
 */
final class TrackingService
{
    private const int MAX_CONTEXT_NOTE_LENGTH = 500;

    private const int MIN_RATING = 1;

    private const int MAX_RATING = 10;

    public function __construct(
        private readonly PropagateCoopProgressAction $propagateCoopProgress,
        private readonly CatalogSyncService $catalog,
    ) {
    }

    /**
     * Comienza a seguir un título (botón "Guardar" / "Viendo" / "Jugando").
     */
    public function startTracking(
        User $user,
        MediaItem $item,
        TrackingStatus $initial = TrackingStatus::Planned,
        ?string $platformUsed = null,
    ): UserMediaTracking {
        $item = $this->ensureRuntimeDataForCompletion($item, $initial);

        return DB::transaction(function () use ($user, $item, $initial, $platformUsed): UserMediaTracking {
            $tracking = $this->lockedTracking($user, $item);

            $tracking->status = $initial;

            if ($platformUsed !== null) {
                $tracking->platform_used = mb_substr(trim($platformUsed), 0, 50);
            }

            $this->applyStatusRules($tracking, $item, $initial);
            $tracking->last_interacted_at = now();
            $tracking->save();

            $this->propagateCoopProgress->execute($user, $item, $tracking);
            $this->invalidateUserStats($user->id);

            return $tracking->refresh();
        });
    }

    /**
     * Cambio de estado general (planificado, en curso, pausado, completado...).
     */
    public function changeStatus(
        User $user,
        MediaItem $item,
        TrackingStatus $status,
        ?string $platformUsed = null,
    ): UserMediaTracking {
        $item = $this->ensureRuntimeDataForCompletion($item, $status);

        return DB::transaction(function () use ($user, $item, $status, $platformUsed): UserMediaTracking {
            $tracking = $this->lockedTracking($user, $item);

            $tracking->status = $status;

            if ($platformUsed !== null) {
                $tracking->platform_used = mb_substr(trim($platformUsed), 0, 50);
            }

            $this->applyStatusRules($tracking, $item, $status);
            $tracking->last_interacted_at = now();
            $tracking->save();

            $this->propagateCoopProgress->execute($user, $item, $tracking);
            $this->invalidateUserStats($user->id);

            return $tracking->refresh();
        });
    }

    /**
     * Botón rápido "+1 Ep": registra el siguiente episodio emitido pendiente
     * como visto, avanza el puntero, recalcula progreso y minutos consumidos,
     * y resuelve el estado (up_to_date / completed / in_progress).
     */
    public function advanceEpisode(User $user, MediaItem $series): UserMediaTracking
    {
        if (! $series->type->isTv()) {
            throw new InvalidArgumentException('El botón +1 Ep solo aplica a series.');
        }

        $next = $series->episodes()
            ->where('season_number', '>', 0)
            ->where(function (Builder $query): void {
                $query->whereNull('air_date')
                    ->orWhereDate('air_date', '<=', now());
            })
            ->whereNotIn('id', UserEpisodeWatch::query()
                ->where('user_id', $user->id)
                ->select('episode_id'))
            ->orderBy('season_number')
            ->orderBy('episode_number')
            ->first();

        if ($next === null) {
            throw new InvalidArgumentException('No quedan episodios emitidos por ver en esta serie.');
        }

        return $this->registerWatch($user, $series, $next);
    }

    /**
     * Marca un episodio concreto como visto (selección manual en el detalle).
     * Los especiales (temporada 0) se registran como consumo pero nunca
     * avanzan el puntero ni computan progreso.
     */
    public function markEpisodeWatched(User $user, MediaItem $series, Episode $episode): UserMediaTracking
    {
        if (! $series->type->isTv()) {
            throw new InvalidArgumentException('Solo las series tienen episodios.');
        }

        if ($episode->media_item_id !== $series->id) {
            throw new InvalidArgumentException('El episodio no pertenece a esta serie.');
        }

        return $this->registerWatch($user, $series, $episode);
    }

    /**
     * Alterna el estado visto/no visto de un episodio individual (checklist).
     */
    public function toggleEpisodeWatched(User $user, MediaItem $series, Episode $episode): UserMediaTracking
    {
        if (! $series->type->isTv()) {
            throw new InvalidArgumentException('Solo las series tienen episodios.');
        }

        if ($episode->media_item_id !== $series->id) {
            throw new InvalidArgumentException('El episodio no pertenece a esta serie.');
        }

        return DB::transaction(function () use ($user, $series, $episode): UserMediaTracking {
            $tracking = $this->lockedTracking($user, $series);

            $existing = UserEpisodeWatch::query()
                ->where('user_id', $user->id)
                ->where('episode_id', $episode->id)
                ->first();

            if ($existing !== null) {
                $existing->delete();
            } else {
                UserEpisodeWatch::query()->create([
                    'user_id' => $user->id,
                    'media_item_id' => $series->id,
                    'episode_id' => $episode->id,
                    'watched_at' => now(),
                ]);
            }

            $this->recomputePointer($tracking, $series);
            $this->recomputeProgress($tracking, $series);

            if ($existing === null) {
                $tracking->started_at = $tracking->started_at ?? now();
            }

            $tracking->last_interacted_at = now();
            $tracking->save();

            $this->propagateCoopProgress->execute($user, $series, $tracking);
            $this->invalidateUserStats($user->id);

            return $tracking->refresh();
        });
    }

    /**
     * Marca o desmarca todos los episodios emitidos de una temporada completa.
     */
    public function setSeasonWatched(User $user, MediaItem $series, Season $season, bool $watched): UserMediaTracking
    {
        if (! $series->type->isTv()) {
            throw new InvalidArgumentException('Solo las series tienen temporadas.');
        }

        if ($season->media_item_id !== $series->id) {
            throw new InvalidArgumentException('La temporada no pertenece a esta serie.');
        }

        return DB::transaction(function () use ($user, $series, $season, $watched): UserMediaTracking {
            $tracking = $this->lockedTracking($user, $series);

            if ($watched) {
                $episodeIds = $season->episodes()
                    ->where(function (Builder $query): void {
                        $query->whereNull('air_date')
                            ->orWhereDate('air_date', '<=', now());
                    })
                    ->pluck('id');

                $now = now();

                if ($episodeIds->isNotEmpty()) {
                    $rows = $episodeIds->map(static fn (int $episodeId): array => [
                        'user_id' => $user->id,
                        'media_item_id' => $series->id,
                        'episode_id' => $episodeId,
                        'watched_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all();

                    foreach (array_chunk($rows, 500) as $chunk) {
                        UserEpisodeWatch::insertOrIgnore($chunk);
                    }
                }

                $tracking->started_at = $tracking->started_at ?? $now;
            } else {
                $episodeIds = $season->episodes()->select('id');

                UserEpisodeWatch::query()
                    ->where('user_id', $user->id)
                    ->whereIn('episode_id', $episodeIds)
                    ->delete();
            }

            $this->recomputePointer($tracking, $series);
            $this->recomputeProgress($tracking, $series);

            $tracking->last_interacted_at = now();
            $tracking->save();

            $this->propagateCoopProgress->execute($user, $series, $tracking);
            $this->invalidateUserStats($user->id);

            return $tracking->refresh();
        });
    }

    /**
     * Elimina un título de la biblioteca del usuario junto con su historial de episodios.
     */
    public function removeTracking(User $user, MediaItem $item): void
    {
        DB::transaction(function () use ($user, $item): void {
            UserEpisodeWatch::query()
                ->where('user_id', $user->id)
                ->where('media_item_id', $item->id)
                ->delete();

            UserMediaTracking::query()
                ->where('user_id', $user->id)
                ->where('media_item_id', $item->id)
                ->delete();
        });

        $this->invalidateUserStats($user->id);
    }

    /**
     * Recalcula progreso y estado de todos los usuarios que siguen una serie
     * tras sincronizar nuevas temporadas o episodios desde TMDB.
     *
     * Si aparecieron episodios nuevos ya emitidos sin ver, una serie que estaba
     * en `completed` o `up_to_date` vuelve automáticamente a `in_progress`.
     *
     * @return int Número de seguimientos actualizados.
     */
    public function recalculateSeriesTrackings(MediaItem $series): int
    {
        if (! $series->type->isTv()) {
            return 0;
        }

        $trackingIds = UserMediaTracking::query()
            ->where('media_item_id', $series->id)
            ->whereIn('status', [
                TrackingStatus::InProgress->value,
                TrackingStatus::UpToDate->value,
                TrackingStatus::Completed->value,
            ])
            ->pluck('id');

        $updated = 0;

        foreach ($trackingIds as $trackingId) {
            DB::transaction(function () use ($trackingId, $series, &$updated): void {
                $tracking = UserMediaTracking::query()
                    ->whereKey($trackingId)
                    ->lockForUpdate()
                    ->first();

                if ($tracking === null) {
                    return;
                }

                $previousStatus = $tracking->status;
                $previousPercent = (float) $tracking->progress_percent;

                $this->recomputeProgress($tracking, $series);

                // Si volvió a `in_progress` por episodios nuevos, sube en "Continuar viendo".
                if ($previousStatus !== TrackingStatus::InProgress && $tracking->status === TrackingStatus::InProgress) {
                    $tracking->last_interacted_at = now();
                }

                if ($tracking->status !== $previousStatus
                    || abs((float) $tracking->progress_percent - $previousPercent) >= 0.01
                    || $tracking->isDirty()
                ) {
                    $tracking->save();
                    $this->invalidateUserStats((int) $tracking->user_id);
                    $updated++;
                }
            });
        }

        return $updated;
    }

    /**
     * Recalcula `minutes_consumed` en seguimientos completados de una película
     * tras sincronizar su duración real (`total_runtime_min`) desde TMDB.
     */
    public function recalculateMovieTrackings(MediaItem $movie): int
    {
        if (! $movie->type->isMovie() || $movie->total_runtime_min === null) {
            return 0;
        }

        $trackingIds = UserMediaTracking::query()
            ->where('media_item_id', $movie->id)
            ->whereIn('status', [
                TrackingStatus::Completed->value,
                TrackingStatus::Completed100->value,
            ])
            ->pluck('id');

        $updated = 0;

        foreach ($trackingIds as $trackingId) {
            DB::transaction(function () use ($trackingId, $movie, &$updated): void {
                $tracking = UserMediaTracking::query()
                    ->whereKey($trackingId)
                    ->lockForUpdate()
                    ->first();

                if ($tracking === null) {
                    return;
                }

                $expected = $movie->total_runtime_min * (1 + $tracking->rewatch_count);

                if ($tracking->minutes_consumed < $expected) {
                    $tracking->minutes_consumed = $expected;
                    $tracking->save();
                    $this->invalidateUserStats((int) $tracking->user_id);
                    $updated++;
                }
            });
        }

        return $updated;
    }

    /**
     * Si se marca una película o serie como completada y aún no tiene duración/episodios
     * descargados en local, intenta sincronizarlos al vuelo antes de abrir la transacción.
     */
    private function ensureRuntimeDataForCompletion(MediaItem $item, TrackingStatus $status): MediaItem
    {
        if (! $status->isFinished() || ! $this->catalog->isProviderConfigured($item->type)) {
            return $item;
        }

        try {
            if ($item->type->isMovie() && $item->total_runtime_min === null) {
                return $this->catalog->syncMediaItem($item)->refresh();
            }

            if ($item->type->isTv() && ! $item->episodes()->exists()) {
                $this->catalog->syncTvSeasons($item);

                return $item->refresh();
            }
        } catch (\Throwable $exception) {
            Log::warning('Error sincronizando duración/episodios al vuelo antes de completar título', [
                'media_item_id' => $item->id,
                'type' => $item->type->value,
                'error' => $exception->getMessage(),
            ]);
        }

        return $item;
    }

    /**
     * Actualiza horas jugadas y/o porcentaje manual de un videojuego.
     * `minutes_consumed` se deriva siempre de `hours_played` (horas × 60).
     */
    public function updateGameProgress(
        User $user,
        MediaItem $game,
        ?float $hoursPlayed = null,
        ?float $progressPercent = null,
        ?string $platformUsed = null,
    ): UserMediaTracking {
        if (! $game->type->isGame()) {
            throw new InvalidArgumentException('El progreso manual de horas solo aplica a videojuegos.');
        }

        if ($hoursPlayed !== null && (! is_finite($hoursPlayed) || $hoursPlayed < 0)) {
            throw new InvalidArgumentException('Las horas jugadas deben ser un número positivo.');
        }

        if ($progressPercent !== null && (! is_finite($progressPercent) || $progressPercent < 0 || $progressPercent > 100)) {
            throw new InvalidArgumentException('El porcentaje de progreso debe estar entre 0 y 100.');
        }

        return DB::transaction(function () use ($user, $game, $hoursPlayed, $progressPercent, $platformUsed): UserMediaTracking {
            $tracking = $this->lockedTracking($user, $game);

            if ($hoursPlayed !== null) {
                $tracking->hours_played = round($hoursPlayed, 1);
                $tracking->minutes_consumed = ProgressCalculator::gameMinutes((float) $tracking->hours_played);
            }

            if ($progressPercent !== null) {
                $tracking->progress_percent = round($progressPercent, 2);
            }

            if ($platformUsed !== null) {
                $tracking->platform_used = mb_substr(trim($platformUsed), 0, 50);
            }

            $startedPlaying = ($hoursPlayed !== null && $hoursPlayed > 0)
                || ($progressPercent !== null && $progressPercent > 0);

            if ($startedPlaying && $tracking->status === TrackingStatus::Planned) {
                $tracking->status = TrackingStatus::InProgress;
                $tracking->started_at = $tracking->started_at ?? now();
            }

            $tracking->last_interacted_at = now();
            $tracking->save();

            $this->propagateCoopProgress->execute($user, $game, $tracking);
            $this->invalidateUserStats($user->id);

            return $tracking->refresh();
        });
    }

    /**
     * Pausa Inteligente: nota de retorno (p. ej. "Me quedé en el jefe del
     * cap 4"). Solo aplica a títulos en curso o en pausa; pasar null la borra.
     */
    public function saveContextNote(User $user, MediaItem $item, ?string $note): UserMediaTracking
    {
        $trimmed = $note === null ? null : trim($note);

        if ($trimmed === '') {
            $trimmed = null;
        }

        if ($trimmed !== null && mb_strlen($trimmed) > self::MAX_CONTEXT_NOTE_LENGTH) {
            throw new InvalidArgumentException(
                'La nota de retorno no puede exceder ' . self::MAX_CONTEXT_NOTE_LENGTH . ' caracteres.',
            );
        }

        return DB::transaction(function () use ($user, $item, $trimmed): UserMediaTracking {
            $tracking = $this->lockedTracking($user, $item);

            if ($trimmed !== null
                && ! $tracking->status->isContinueCandidate()
                && $tracking->status !== TrackingStatus::Paused
            ) {
                throw new InvalidArgumentException(
                    'Las notas de retorno solo aplican a títulos en curso, al día o en pausa.',
                );
            }

            $tracking->context_note = $trimmed;
            $tracking->last_interacted_at = now();
            $tracking->save();

            // Nota personal: nunca se propaga a los co-op.
            $this->invalidateUserStats($user->id);

            return $tracking->refresh();
        });
    }

    /**
     * Valoración personal del usuario (1-10), o null para quitarla.
     */
    public function setRating(User $user, MediaItem $item, ?int $rating): UserMediaTracking
    {
        if ($rating !== null && ($rating < self::MIN_RATING || $rating > self::MAX_RATING)) {
            throw new InvalidArgumentException(
                'La valoración debe estar entre ' . self::MIN_RATING . ' y ' . self::MAX_RATING . '.',
            );
        }

        return DB::transaction(function () use ($user, $item, $rating): UserMediaTracking {
            $tracking = $this->lockedTracking($user, $item);

            $tracking->rating = $rating;
            $tracking->last_interacted_at = now();
            $tracking->save();

            // Valoración personal: nunca se propaga a los co-op.
            $this->invalidateUserStats($user->id);

            return $tracking->refresh();
        });
    }

    /**
     * Plataforma en la que el usuario ve o juega el título (ej. PC, PS5, Netflix, Max).
     * Personal: nunca se propaga a los co-op.
     */
    public function setPlatform(User $user, MediaItem $item, ?string $platform): UserMediaTracking
    {
        $trimmed = $platform === null ? null : trim($platform);

        if ($trimmed === '') {
            $trimmed = null;
        }

        if ($trimmed !== null) {
            $trimmed = mb_substr($trimmed, 0, 50);
        }

        return DB::transaction(function () use ($user, $item, $trimmed): UserMediaTracking {
            $tracking = $this->lockedTracking($user, $item);

            $tracking->platform_used = $trimmed;
            $tracking->last_interacted_at = now();
            $tracking->save();
            $this->invalidateUserStats($user->id);

            return $tracking->refresh();
        });
    }

    /**
     * Selector de portadas alternativas: guarda una carátula personalizada
     * para el usuario (null restaura la del proveedor). Customización
     * personal: nunca se propaga a los co-op.
     */
    public function setCustomPoster(User $user, MediaItem $item, ?string $posterUrl): UserMediaTracking
    {
        $trimmed = $posterUrl === null ? null : trim($posterUrl);

        if ($trimmed === '') {
            $trimmed = null;
        }

        if ($trimmed !== null
            && (mb_strlen($trimmed) > 500 || filter_var($trimmed, FILTER_VALIDATE_URL) === false)
        ) {
            throw new InvalidArgumentException('La portada debe ser una URL válida de máximo 500 caracteres.');
        }

        return DB::transaction(function () use ($user, $item, $trimmed): UserMediaTracking {
            $tracking = $this->lockedTracking($user, $item);

            $tracking->custom_poster_path = $trimmed;
            $tracking->last_interacted_at = now();
            $tracking->save();
            $this->invalidateUserStats($user->id);

            return $tracking->refresh();
        });
    }

    /**
     * Modo Ráfaga: aplica la decisión de calibración rápida.
     */
    public function applyBurstDecision(User $user, MediaItem $item, BurstDecision $decision): UserMediaTracking
    {
        return match ($decision) {
            BurstDecision::Complete => $this->changeStatus($user, $item, TrackingStatus::Completed),
            BurstDecision::Plan => $this->changeStatus($user, $item, TrackingStatus::Planned),
            BurstDecision::Dismiss => $this->changeStatus($user, $item, TrackingStatus::Dismissed),
        };
    }

    /**
     * Modo Ráfaga: títulos populares pendientes de calibrar (excluye todo lo
     * que el usuario ya sigue, incluidos los descartados).
     *
     * Si el catálogo externo no está disponible (claves ausentes o red caída),
     * degrada ofreciendo títulos locales que el usuario aún no sigue.
     *
     * @return list<CatalogSearchResult>
     */
    public function burstCandidates(User $user, int $limit = 12, int $startPage = 1): array
    {
        $trackedKeys = UserMediaTracking::query()
            ->where('user_id', $user->id)
            ->join('media_items', 'media_items.id', '=', 'user_media_tracking.media_item_id')
            ->get(['media_items.type as type', 'media_items.external_id as external_id'])
            ->map(static fn (object $row): string => $row->type . ':' . $row->external_id)
            ->all();

        $seenKeys = [];
        $candidates = [];
        $maxPagesToScan = 4;

        for ($offset = 0; $offset < $maxPagesToScan; $offset++) {
            $page = max(1, $startPage) + $offset;
            $batch = $this->catalog->popularUnified(12, $page);

            if ($batch === []) {
                break;
            }

            foreach ($batch as $result) {
                $key = $result->type->value . ':' . $result->externalId;

                if (in_array($key, $trackedKeys, true) || isset($seenKeys[$key])) {
                    continue;
                }

                $seenKeys[$key] = true;
                $candidates[] = $result;

                if (count($candidates) >= $limit) {
                    break 2;
                }
            }
        }

        if ($candidates === []) {
            return $this->localCandidates($user, $trackedKeys, $limit);
        }

        return $candidates;
    }

    /**
     * Candidatos de degradación: títulos del catálogo local aún no seguidos.
     *
     * @param  list<string>  $trackedKeys
     * @return list<CatalogSearchResult>
     */
    private function localCandidates(User $user, array $trackedKeys, int $limit): array
    {
        return MediaItem::query()
            ->whereDoesntHave('trackings', function (Builder $query) use ($user): void {
                $query->where('user_id', $user->id);
            })
            ->orderByDesc('release_year')
            ->limit($limit)
            ->get()
            ->reject(static fn (MediaItem $item): bool => in_array(
                $item->type->value . ':' . $item->external_id,
                $trackedKeys,
                true,
            ))
            ->map(static fn (MediaItem $item): CatalogSearchResult => new CatalogSearchResult(
                type: $item->type,
                externalId: $item->external_id,
                title: $item->title,
                releaseYear: $item->release_year,
                posterUrl: $item->poster_path,
                backdropUrl: $item->backdrop_path,
                overview: $item->metadata['overview'] ?? null,
                popularity: 0.0,
                source: 'local',
                releaseDate: $item->release_date?->toDateString(),
            ))
            ->values()
            ->all();
    }

    // ──────────────────────────────────────────────────────────────
    // Internos.
    // ──────────────────────────────────────────────────────────────

    /**
     * Registro de episodio visto + recálculo completo (ACID).
     */
    private function registerWatch(User $user, MediaItem $series, Episode $episode): UserMediaTracking
    {
        return DB::transaction(function () use ($user, $series, $episode): UserMediaTracking {
            $tracking = $this->lockedTracking($user, $series);

            UserEpisodeWatch::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'episode_id' => $episode->id,
                ],
                [
                    'media_item_id' => $series->id,
                    'watched_at' => now(),
                ],
            );

            $isRegular = $episode->season_number > 0;

            $movesPointer = $isRegular && ProgressCalculator::comparePosition(
                $episode->season_number,
                $episode->episode_number,
                (int) ($tracking->current_season ?? 1),
                (int) ($tracking->current_episode ?? 0),
            ) > 0;

            if ($movesPointer) {
                $tracking->current_season = $episode->season_number;
                $tracking->current_episode = $episode->episode_number;
            }

            $this->recomputeProgress($tracking, $series);

            $tracking->started_at = $tracking->started_at ?? now();
            $tracking->last_interacted_at = now();
            $tracking->save();

            $this->propagateCoopProgress->execute($user, $series, $tracking);
            $this->invalidateUserStats($user->id);

            return $tracking->refresh();
        });
    }

    /**
     * Recalcula progreso, minutos consumidos y estado de una serie a partir
     * de sus episodios vistos (excluyendo especiales del cómputo de progreso).
     */
    private function recomputeProgress(UserMediaTracking $tracking, MediaItem $series): void
    {
        $airedTotal = $series->episodes()
            ->where('season_number', '>', 0)
            ->where(function (Builder $query): void {
                $query->whereNull('air_date')
                    ->orWhereDate('air_date', '<=', now());
            })
            ->count();

        $watchedAired = UserEpisodeWatch::query()
            ->where('user_id', $tracking->user_id)
            ->where('media_item_id', $series->id)
            ->whereHas('episode', function (Builder $query): void {
                $query->where('season_number', '>', 0)
                    ->where(function (Builder $aired): void {
                        $aired->whereNull('air_date')
                            ->orWhereDate('air_date', '<=', now());
                    });
            })
            ->count();

        $tracking->progress_percent = ProgressCalculator::progressPercent($watchedAired, $airedTotal);

        $tracking->minutes_consumed = (int) UserEpisodeWatch::query()
            ->where('user_episode_watches.user_id', $tracking->user_id)
            ->where('user_episode_watches.media_item_id', $series->id)
            ->join('episodes', 'episodes.id', '=', 'user_episode_watches.episode_id')
            ->sum('episodes.runtime_min');

        $newStatus = ProgressCalculator::resolveSeriesStatus(
            $watchedAired,
            $airedTotal,
            $series->isStillAiring(),
        );

        $tracking->status = $newStatus;
        $tracking->completed_at = $newStatus->isFinished()
            ? ($tracking->completed_at ?? now())
            : null;

        // Mantiene fresco el contador desnormalizado usado como denominador.
        if ($series->aired_episodes_count !== $airedTotal) {
            $series->aired_episodes_count = $airedTotal;
            $series->save();
        }
    }

    /**
     * Recalcula el puntero (current_season, current_episode) a partir del
     * episodio regular más avanzado que el usuario haya visto.
     */
    private function recomputePointer(UserMediaTracking $tracking, MediaItem $series): void
    {
        $latestWatched = Episode::query()
            ->where('media_item_id', $series->id)
            ->where('season_number', '>', 0)
            ->whereIn('id', UserEpisodeWatch::query()
                ->where('user_id', $tracking->user_id)
                ->where('media_item_id', $series->id)
                ->select('episode_id'))
            ->orderByDesc('season_number')
            ->orderByDesc('episode_number')
            ->first();

        if ($latestWatched !== null) {
            $tracking->current_season = $latestWatched->season_number;
            $tracking->current_episode = $latestWatched->episode_number;
        } else {
            $tracking->current_season = 1;
            $tracking->current_episode = 0;
        }
    }

    /**
     * Reglas de transición de estado según el tipo de medio.
     */
    private function applyStatusRules(UserMediaTracking $tracking, MediaItem $item, TrackingStatus $status): void
    {
        if ($status === TrackingStatus::Planned) {
            $tracking->started_at = null;
            $tracking->completed_at = null;

            if ($item->type->isMovie()) {
                $tracking->progress_percent = 0.00;
                $tracking->minutes_consumed = 0;
            }

            return;
        }

        $tracking->started_at = $tracking->started_at ?? now();

        if ($status->isFinished()) {
            $tracking->progress_percent = 100.00;
            $tracking->completed_at = $tracking->completed_at ?? now();

            if ($item->type->isMovie() && $item->total_runtime_min !== null) {
                // Estreno + re-visionados: nunca menos de lo que cuesta la película.
                $expected = $item->total_runtime_min * (1 + $tracking->rewatch_count);
                $tracking->minutes_consumed = max($tracking->minutes_consumed, $expected);
            }

            if ($item->type->isGame()) {
                $tracking->minutes_consumed = ProgressCalculator::gameMinutes($tracking->hoursPlayedValue());
            }

            if ($item->type->isTv()) {
                $airedEpisodeIds = $item->episodes()
                    ->where('season_number', '>', 0)
                    ->where(function (Builder $query): void {
                        $query->whereNull('air_date')
                            ->orWhereDate('air_date', '<=', now());
                    })
                    ->pluck('id');

                if ($airedEpisodeIds->isNotEmpty()) {
                    $now = now();
                    $rows = $airedEpisodeIds->map(static fn (int $episodeId): array => [
                        'user_id' => $tracking->user_id,
                        'media_item_id' => $item->id,
                        'episode_id' => $episodeId,
                        'watched_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all();

                    foreach (array_chunk($rows, 500) as $chunk) {
                        UserEpisodeWatch::insertOrIgnore($chunk);
                    }

                    $this->recomputePointer($tracking, $item);

                    $tracking->minutes_consumed = (int) UserEpisodeWatch::query()
                        ->where('user_episode_watches.user_id', $tracking->user_id)
                        ->where('user_episode_watches.media_item_id', $item->id)
                        ->join('episodes', 'episodes.id', '=', 'user_episode_watches.episode_id')
                        ->sum('episodes.runtime_min');
                }
            }

            return;
        }

        if ($status === TrackingStatus::Dismissed) {
            // Conserva el progreso por si el usuario se arrepiente.
            return;
        }

        // in_progress / up_to_date / paused / dropped: sin cierre.
        $tracking->completed_at = null;
    }

    /**
     * Tracking del usuario para el medio, con bloqueo pesimista y creación
     * implícita (cualquier interacción empieza a seguir el título).
     */
    private function lockedTracking(User $user, MediaItem $item): UserMediaTracking
    {
        $tracking = UserMediaTracking::query()
            ->where('user_id', $user->id)
            ->where('media_item_id', $item->id)
            ->lockForUpdate()
            ->first();

        if ($tracking !== null) {
            return $tracking;
        }

        return new UserMediaTracking([
            'user_id' => $user->id,
            'media_item_id' => $item->id,
            'status' => TrackingStatus::Planned->value,
        ]);
    }

    private function invalidateUserStats(int $userId): void
    {
        app(StatsService::class)->invalidateForUser($userId);
    }
}
