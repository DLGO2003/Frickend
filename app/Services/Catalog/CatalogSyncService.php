<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Data\CatalogSearchResult;
use App\Data\MediaDetailPayload;
use App\Data\SeasonPayload;
use App\Enums\MediaType;
use App\Exceptions\Catalog\ProviderRequestException;
use App\Jobs\SyncMediaMetadataJob;
use App\Jobs\SyncTvSeasonsJob;
use App\Models\Episode;
use App\Models\MediaItem;
use App\Models\Season;
use App\Services\Catalog\Igdb\IgdbService;
use App\Services\Catalog\Tmdb\TmdbService;
use App\Services\Media\DominantColorService;
use App\Services\Stats\StatsService;
use App\Services\Tracking\TrackingService;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * Orquestador del catálogo externo (Lazy Caching):
 *
 *  - `searchUnified()` consulta TMDB (películas + series) e IGDB (juegos)
 *    en paralelo con `Http::pool()` sin persistir nada.
 *  - `storeFromSearchResult()` materializa `media_items` SOLO cuando el
 *    usuario interactúa con un resultado.
 *  - `syncMediaItem()` / `syncTvSeasons()` mantienen la copia local fresca,
 *    con Jobs en segundo plano para temporadas y episodios.
 */
final class CatalogSyncService
{
    public function __construct(
        private readonly TmdbService $tmdb,
        private readonly IgdbService $igdb,
        private readonly DominantColorService $dominantColors,
    ) {
    }

    /**
     * Búsqueda unificada y concurrente contra los tres canales de catálogo.
     * Un proveedor caído degrada el resultado pero no aborta la búsqueda.
     *
     * @return list<CatalogSearchResult>
     */
    public function searchUnified(string $query, int $limitPerProvider = 50, ?MediaType $onlyType = null): array
    {
        $term = trim($query);

        if ($term === '') {
            return [];
        }

        $providerFlags = ($this->tmdb->isConfigured() ? 't' : '0') . ($this->igdb->isConfigured() ? 'i' : '0');
        $cacheKey = 'catalog.search.' . md5(mb_strtolower($term) . '|' . $limitPerProvider . '|' . ($onlyType?->value ?? 'all') . '|' . $providerFlags);

        /** @var list<CatalogSearchResult>|null $cached */
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        // Búsqueda filtrada a un solo pilar: consulta directa con reintentos.
        if ($onlyType !== null) {
            try {
                $single = match ($onlyType) {
                    MediaType::Movie => $this->tmdb->isConfigured() ? $this->tmdb->searchMovies($term) : [],
                    MediaType::Tv => $this->tmdb->isConfigured() ? $this->tmdb->searchTvShows($term) : [],
                    MediaType::Game => $this->igdb->isConfigured() ? $this->igdb->searchGames($term, $limitPerProvider) : [],
                };
            } catch (Throwable $exception) {
                Log::warning('Error en búsqueda filtrada de catálogo externo', [
                    'type' => $onlyType->value,
                    'query' => $term,
                    'error' => $exception->getMessage(),
                ]);

                return [];
            }

            $ranked = $this->rankResults($single, $term);

            if ($ranked !== []) {
                Cache::put($cacheKey, $ranked, 60);
            }

            return $ranked;
        }

        $responses = $this->runPool(function (Pool $pool) use ($term, $limitPerProvider): void {
            if ($this->tmdb->isConfigured()) {
                $this->tmdb->dispatchSearchMovies($pool->as('tmdb_movies'), $term);
                $this->tmdb->dispatchSearchTv($pool->as('tmdb_tv'), $term);
            }

            if ($this->igdb->isConfigured()) {
                $this->igdb->dispatchSearchGames($pool->as('igdb_games'), $term, $limitPerProvider);
            }
        });

        // Si IGDB falló por DNS/conexión, 429 o token 401 dentro del pool, reintentamos en standalone (con retry 4x).
        $igdbResponse = $responses['igdb_games'] ?? null;
        $igdbFailedInPool = $this->igdb->isConfigured()
            && (! $igdbResponse instanceof Response || $igdbResponse->failed());

        $results = $this->mergeResponses($responses, $term);

        if ($igdbFailedInPool) {
            if ($igdbResponse instanceof Response && $igdbResponse->status() === 401) {
                $this->igdb->invalidateToken();
            }

            try {
                $games = $this->igdb->searchGames($term, $limitPerProvider);
                array_push($results, ...$games);
                $results = $this->rankResults($results, $term);
            } catch (Throwable $exception) {
                Log::warning('Falló el reintento standalone de búsqueda en IGDB', [
                    'query' => $term,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if ($results !== []) {
            Cache::put($cacheKey, $results, 60);
        }

        return $results;
    }

    /**
     * Catálogo popular concurrente: fuente de candidatos del Modo Ráfaga.
     *
     * @return list<CatalogSearchResult>
     */
    public function popularUnified(int $limitPerProvider = 12, int $page = 1): array
    {
        $safePage = max(1, $page);
        $providerFlags = ($this->tmdb->isConfigured() ? 't' : '0') . ($this->igdb->isConfigured() ? 'i' : '0');
        $cacheKey = 'catalog.popular.' . md5($limitPerProvider . '|' . $safePage . '|' . $providerFlags);

        /** @var list<CatalogSearchResult>|null $cached */
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        $responses = $this->runPool(function (Pool $pool) use ($limitPerProvider, $safePage): void {
            if ($this->tmdb->isConfigured()) {
                $this->tmdb->dispatchPopularMovies($pool->as('tmdb_movies'), $safePage);
                $this->tmdb->dispatchPopularTv($pool->as('tmdb_tv'), $safePage);
            }

            if ($this->igdb->isConfigured()) {
                $this->igdb->dispatchPopularGames($pool->as('igdb_games'), $limitPerProvider, $safePage);
            }
        });

        $igdbResponse = $responses['igdb_games'] ?? null;
        $igdbFailedInPool = $this->igdb->isConfigured()
            && (! $igdbResponse instanceof Response || $igdbResponse->failed());

        $results = $this->mergeResponses($responses);

        if ($igdbFailedInPool) {
            if ($igdbResponse instanceof Response && $igdbResponse->status() === 401) {
                $this->igdb->invalidateToken();
            }

            try {
                $games = $this->igdb->popularGames($limitPerProvider, $safePage);
                array_push($results, ...$games);
                $results = $this->rankResults($results, null);
            } catch (Throwable $exception) {
                Log::warning('Falló el reintento standalone de populares en IGDB', [
                    'page' => $safePage,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if ($results !== []) {
            Cache::put($cacheKey, $results, 1200);
        }

        return $results;
    }

    /**
     * Ejecuta un pool de peticiones tolerando canales sin configurar y fallos
     * de red: nunca lanza, devuelve lo disponible (posiblemente vacío).
     *
     * @param  callable(Pool): void  $register
     * @return array<string, mixed>
     */
    private function runPool(callable $register): array
    {
        try {
            return Http::pool(function (Pool $pool) use ($register): array {
                $register($pool);

                return $pool->getRequests();
            });
        } catch (Throwable $exception) {
            Log::warning('Error ejecutando pool concurrente de proveedores', [
                'error' => $exception->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Normaliza y fusiona las respuestas del pool. Un proveedor caído o con
     * ConnectionException degrada el resultado sin abortar el resto.
     *
     * @param  array<string, mixed>  $responses
     * @return list<CatalogSearchResult>
     */
    private function mergeResponses(array $responses, ?string $query = null): array
    {
        $results = [];

        foreach ([
            [$this->tmdb->parseSearch(...), $responses['tmdb_movies'] ?? null, MediaType::Movie],
            [$this->tmdb->parseSearch(...), $responses['tmdb_tv'] ?? null, MediaType::Tv],
            [$this->igdb->parseSearch(...), $responses['igdb_games'] ?? null, null],
        ] as [$parser, $response, $type]) {
            if (! $response instanceof Response) {
                continue;
            }

            try {
                /** @var list<CatalogSearchResult> $parsed */
                $parsed = $type === null ? $parser($response) : $parser($response, $type);
                array_push($results, ...$parsed);
            } catch (ProviderRequestException $exception) {
                Log::warning('Respuesta de proveedor descartada al combinar resultados', [
                    'error' => $exception->getMessage(),
                ]);

                continue;
            }
        }

        return $this->rankResults($results, $query);
    }

    /**
     * Ordena resultados combinando relevancia textual (cuando hay búsqueda) y popularidad normalizada.
     *
     * @param  list<CatalogSearchResult>  $results
     * @return list<CatalogSearchResult>
     */
    private function rankResults(array $results, ?string $query): array
    {
        if ($query === null || trim($query) === '') {
            usort(
                $results,
                static fn (CatalogSearchResult $a, CatalogSearchResult $b): int => $b->popularity <=> $a->popularity,
            );

            return $results;
        }

        $needle = mb_strtolower(trim($query));
        $words = array_values(array_filter(preg_split('/\s+/', $needle) ?: []));

        usort(
            $results,
            static function (CatalogSearchResult $a, CatalogSearchResult $b) use ($needle, $words): int {
                $scoreA = self::relevanceScore($a, $needle, $words);
                $scoreB = self::relevanceScore($b, $needle, $words);

                return $scoreB <=> $scoreA;
            },
        );

        return $results;
    }

    /**
     * @param  list<string>  $words
     */
    private static function relevanceScore(CatalogSearchResult $result, string $needle, array $words): float
    {
        $title = mb_strtolower(trim($result->title));
        $score = 0.0;

        if ($title === $needle) {
            $score += 1000.0;
        } elseif (str_starts_with($title, $needle)) {
            $score += $result->popularity > 0.0 ? 550.0 : 120.0;
        } elseif (str_contains($title, $needle)) {
            $score += $result->popularity > 0.0 ? 300.0 : 80.0;
        } elseif ($words !== []) {
            $matched = 0;

            foreach ($words as $word) {
                if (str_contains($title, $word)) {
                    $matched++;
                }
            }

            $score += ($matched / count($words)) * ($result->popularity > 0.0 ? 180.0 : 60.0);
        }

        // Popularidad acotada para que un blockbuster no relacionado no tape una coincidencia exacta.
        $score += min(180.0, max(0.0, $result->popularity));

        if ($result->posterUrl !== null) {
            $score += 15.0;
        }

        return $score;
    }

    /**
     * Lazy caching: persiste el registro local mínimo de un resultado de
     * búsqueda sin sobreescribir metadatos ya sincronizados, y programa el
     * enriquecimiento en segundo plano solo si aún no está sincronizado.
     */
    public function storeFromSearchResult(CatalogSearchResult $result): MediaItem
    {
        $item = MediaItem::firstOrCreate(
            [
                'type' => $result->type,
                'external_id' => $result->externalId,
            ],
            [
                'title' => $result->title,
                'release_year' => $result->releaseYear,
                'release_date' => $result->releaseDate,
                'poster_path' => $result->posterUrl,
                'backdrop_path' => $result->backdropUrl,
                'metadata' => [
                    'provider' => $result->source,
                    'overview' => $result->overview,
                ],
            ],
        );

        // Si el título ya existía pero nunca se enriqueció, completamos campos faltantes sin borrar metadata existente.
        if (! $item->wasRecentlyCreated && $item->last_synced_at === null) {
            $metadata = $item->metadata ?? [];
            $metadata['provider'] ??= $result->source;

            if (! isset($metadata['overview']) && $result->overview !== null) {
                $metadata['overview'] = $result->overview;
            }

            $item->fill([
                'title' => $item->title !== '' ? $item->title : $result->title,
                'release_year' => $item->release_year ?? $result->releaseYear,
                'release_date' => $item->release_date ?? $result->releaseDate,
                'poster_path' => $item->poster_path ?? $result->posterUrl,
                'backdrop_path' => $item->backdrop_path ?? $result->backdropUrl,
                'metadata' => $metadata,
            ]);

            if ($item->isDirty()) {
                $item->save();
            }
        }

        if ($item->wasRecentlyCreated || $item->last_synced_at === null) {
            SyncMediaMetadataJob::dispatch($item->id);
        }

        return $item;
    }

    public function isProviderConfigured(MediaType $type): bool
    {
        return $type->isGame()
            ? $this->igdb->isConfigured()
            : $this->tmdb->isConfigured();
    }

    /**
     * Descarga la ficha completa desde el proveedor, actualiza la copia local
     * y, en series, programa la descarga de temporadas/episodios.
     *
     * @param  bool  $extractColor  En aperturas interactivas de modales se puede omitir
     *                              la descarga del póster en PHP porque el navegador ya
     *                              calcula el color dominante con `<canvas>`.
     */
    public function syncMediaItem(MediaItem $item, bool $extractColor = true, bool $dispatchSeasonsJob = true): MediaItem
    {
        $payload = match ($item->type) {
            MediaType::Movie => $this->tmdb->movieDetails((int) $item->external_id),
            MediaType::Tv => $this->tmdb->tvDetails((int) $item->external_id),
            MediaType::Game => $this->igdb->gameDetails((int) $item->external_id),
        };

        $dominantColor = $extractColor
            ? $this->dominantColors->fromImageUrl($payload->posterUrl)
            : $item->glowColor();

        $item->fill([
            'title' => $payload->title !== '' ? $payload->title : $item->title,
            'release_year' => $payload->releaseYear ?? $item->release_year,
            'release_date' => $payload->releaseDate ?? $item->release_date,
            'series_status' => $payload->seriesStatus,
            'poster_path' => $payload->posterUrl,
            'backdrop_path' => $payload->backdropUrl,
            'total_runtime_min' => $payload->totalRuntimeMin,
            'aired_episodes_count' => $payload->airedEpisodesCount,
            'metadata' => array_merge($item->metadata ?? [], $payload->metadata, [
                'genres' => $payload->genres,
                'overview' => $payload->overview,
                'tagline' => $payload->tagline,
            ]),
            'dominant_color' => $dominantColor,
            'last_synced_at' => now(),
        ]);

        $item->save();

        app(StatsService::class)->bumpCatalogVersion();

        if ($item->type->isMovie() && $item->total_runtime_min !== null) {
            app(TrackingService::class)->recalculateMovieTrackings($item);
        }

        if ($item->type->isTv() && $dispatchSeasonsJob) {
            SyncTvSeasonsJob::dispatch($item->id);
        }

        return $item;
    }

    /**
     * Descarga todas las temporadas y episodios de una serie (en paralelo)
     * y recalcula el contador de episodios emitidos sin especiales.
     */
    public function syncTvSeasons(MediaItem $item): void
    {
        if (! $item->type->isTv()) {
            throw new InvalidArgumentException('syncTvSeasons() solo aplica a medios de tipo serie.');
        }

        $tvId = (int) $item->external_id;

        $detail = $this->tmdb->tvDetails($tvId);
        $seasonNumbers = array_map(
            static fn (SeasonPayload $season): int => $season->seasonNumber,
            $detail->seasons,
        );

        if ($seasonNumbers === []) {
            return;
        }

        $responses = Http::pool(function (Pool $pool) use ($tvId, $seasonNumbers): array {
            foreach ($seasonNumbers as $seasonNumber) {
                $this->tmdb->dispatchSeasonEpisodes(
                    $pool->as('season_' . $seasonNumber),
                    $tvId,
                    $seasonNumber,
                );
            }

            return $pool->getRequests();
        });

        $seasons = [];

        foreach ($seasonNumbers as $seasonNumber) {
            $response = $responses['season_' . $seasonNumber] ?? null;

            if (! $response instanceof Response) {
                continue;
            }

            try {
                $seasons[] = $this->tmdb->parseSeason($response, $seasonNumber);
            } catch (ProviderRequestException) {
                // Una temporada corrupta no debe abortar la sincronización del resto.
                continue;
            }
        }

        DB::transaction(function () use ($item, $seasons, $detail): void {
            if ($detail->seriesStatus !== null) {
                $item->series_status = $detail->seriesStatus;
            }

            $now = now();
            $episodeRows = [];

            foreach ($seasons as $seasonPayload) {
                $season = Season::updateOrCreate(
                    [
                        'media_item_id' => $item->id,
                        'season_number' => $seasonPayload->seasonNumber,
                    ],
                    [
                        'name' => $seasonPayload->name,
                        'episode_count' => $seasonPayload->episodeCount ?? count($seasonPayload->episodes),
                        'air_date' => $seasonPayload->airDate,
                    ],
                );

                foreach ($seasonPayload->episodes as $episodePayload) {
                    $episodeRows[] = [
                        'media_item_id' => $item->id,
                        'season_id' => $season->id,
                        'season_number' => $episodePayload->seasonNumber,
                        'episode_number' => $episodePayload->episodeNumber,
                        'title' => $episodePayload->title,
                        'air_date' => $episodePayload->airDate,
                        'runtime_min' => $episodePayload->runtimeMin,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($episodeRows, 500) as $chunk) {
                Episode::upsert(
                    $chunk,
                    ['season_id', 'episode_number'],
                    ['media_item_id', 'season_number', 'title', 'air_date', 'runtime_min', 'updated_at'],
                );
            }

            // Denominador del progreso: episodios regulares ya emitidos.
            // Los episodios sin fecha se consideran emitidos (TMDB no datarlos
            // es la excepción, y prefieren un denominador estable).
            $item->aired_episodes_count = Episode::query()
                ->where('media_item_id', $item->id)
                ->where('season_number', '>', 0)
                ->where(function ($query): void {
                    $query->whereNull('air_date')
                        ->orWhereDate('air_date', '<=', now());
                })
                ->count();

            $item->save();
        });

        app(StatsService::class)->bumpCatalogVersion();
        app(TrackingService::class)->recalculateSeriesTrackings($item->refresh());
    }

    /**
     * Convierte un payload de detalle en registro local (para flujos que ya
     * tienen la ficha descargada, p. ej. la Fase 3 al guardar un título).
     */
    public function storeFromDetailPayload(MediaDetailPayload $payload): MediaItem
    {
        return MediaItem::updateOrCreate(
            [
                'type' => $payload->type,
                'external_id' => $payload->externalId,
            ],
            [
                'title' => $payload->title,
                'release_year' => $payload->releaseYear,
                'release_date' => $payload->releaseDate,
                'series_status' => $payload->seriesStatus,
                'poster_path' => $payload->posterUrl,
                'backdrop_path' => $payload->backdropUrl,
                'total_runtime_min' => $payload->totalRuntimeMin,
                'aired_episodes_count' => $payload->airedEpisodesCount,
                'metadata' => array_merge($payload->metadata, [
                    'genres' => $payload->genres,
                    'overview' => $payload->overview,
                    'tagline' => $payload->tagline,
                ]),
                'last_synced_at' => now(),
            ],
        );
    }
}
