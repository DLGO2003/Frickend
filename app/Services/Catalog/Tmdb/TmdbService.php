<?php

declare(strict_types=1);

namespace App\Services\Catalog\Tmdb;

use App\Data\CatalogSearchResult;
use App\Data\EpisodePayload;
use App\Data\MediaDetailPayload;
use App\Data\SeasonPayload;
use App\Enums\MediaType;
use App\Exceptions\Catalog\ProviderRequestException;
use App\Services\Catalog\Concerns\InteractsWithCatalogResponses;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Cliente de The Movie Database (TMDB) para películas y series.
 *
 * Soporta dos modos de trabajo:
 *  - Standalone: métodos `searchMovies()`, `movieDetails()`, etc.
 *  - Pool: métodos `dispatch*()` que lanzan la petición sobre un
 *    `PendingRequest` async proporcionado por `Http::pool()`.
 */
final class TmdbService
{
    use InteractsWithCatalogResponses;

    public const string PROVIDER = 'tmdb';

    public const string BASE_URL = 'https://api.themoviedb.org/3';

    public const string IMAGE_BASE_URL = 'https://image.tmdb.org/t/p';

    private const int TIMEOUT_SECONDS = 15;

    public function __construct(
        private readonly ?string $apiKey = null,
        private readonly ?string $readToken = null,
        private readonly string $language = 'es-ES',
        private readonly string $region = 'ES',
    ) {
    }

    // ──────────────────────────────────────────────────────────────
    // Modo pool (Http::pool): disparo de peticiones asíncronas.
    // ──────────────────────────────────────────────────────────────

    public function dispatchSearchMovies(PendingRequest $request, string $query, int $page = 1): void
    {
        $this->configure($request)->get(
            self::BASE_URL . '/search/movie',
            $this->searchParams($query, $page),
        );
    }

    public function dispatchSearchTv(PendingRequest $request, string $query, int $page = 1): void
    {
        $this->configure($request)->get(
            self::BASE_URL . '/search/tv',
            $this->searchParams($query, $page),
        );
    }

    public function dispatchSeasonEpisodes(PendingRequest $request, int $tvId, int $seasonNumber): void
    {
        $this->configure($request)->get(
            sprintf('%s/tv/%d/season/%d', self::BASE_URL, $tvId, $seasonNumber),
            $this->authParams(),
        );
    }

    public function dispatchPopularMovies(PendingRequest $request, int $page = 1): void
    {
        $this->configure($request)->get(
            self::BASE_URL . '/movie/popular',
            ['page' => $page, 'language' => $this->language, 'region' => $this->region] + $this->authParams(),
        );
    }

    public function dispatchPopularTv(PendingRequest $request, int $page = 1): void
    {
        $this->configure($request)->get(
            self::BASE_URL . '/tv/popular',
            ['page' => $page, 'language' => $this->language, 'region' => $this->region] + $this->authParams(),
        );
    }

    // ──────────────────────────────────────────────────────────────
    // Parseo de respuestas (compartido entre modo pool y standalone).
    // ──────────────────────────────────────────────────────────────

    /**
     * Normaliza la respuesta de /search/movie o /search/tv.
     *
     * @return list<CatalogSearchResult>
     */
    public function parseSearch(Response $response, MediaType $type): array
    {
        $json = $this->expectJson($response, self::PROVIDER);
        $rows = $this->expectList($json, 'results', self::PROVIDER);

        $results = [];

        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row['id'])) {
                continue;
            }

            $results[] = $this->mapSearchRow($row, $type);
        }

        return $results;
    }

    /**
     * Normaliza la respuesta de /tv/{id}/season/{n}.
     */
    public function parseSeason(Response $response, int $seasonNumber): SeasonPayload
    {
        $json = $this->expectJson($response, self::PROVIDER);
        $episodes = [];

        foreach ($this->expectList($json, 'episodes', self::PROVIDER) as $row) {
            if (! is_array($row) || ! isset($row['episode_number'])) {
                continue;
            }

            $episodes[] = new EpisodePayload(
                seasonNumber: $seasonNumber,
                episodeNumber: (int) $row['episode_number'],
                title: isset($row['name']) && is_string($row['name']) ? $row['name'] : null,
                airDate: isset($row['air_date']) && is_string($row['air_date']) ? $row['air_date'] : null,
                runtimeMin: isset($row['runtime']) && is_numeric($row['runtime']) ? (int) $row['runtime'] : null,
            );
        }

        return new SeasonPayload(
            seasonNumber: $seasonNumber,
            name: isset($json['name']) && is_string($json['name']) ? $json['name'] : null,
            episodeCount: count($episodes),
            airDate: isset($json['air_date']) && is_string($json['air_date']) ? $json['air_date'] : null,
            episodes: $episodes,
        );
    }

    // ──────────────────────────────────────────────────────────────
    // Modo standalone.
    // ──────────────────────────────────────────────────────────────

    /**
     * @return list<CatalogSearchResult>
     */
    public function searchMovies(string $query, int $page = 1): array
    {
        $response = $this->sendGet(
            $this->configure($this->pending()),
            self::BASE_URL . '/search/movie',
            $this->searchParams($query, $page),
        );

        return $this->parseSearch($response, MediaType::Movie);
    }

    /**
     * @return list<CatalogSearchResult>
     */
    public function searchTvShows(string $query, int $page = 1): array
    {
        $response = $this->sendGet(
            $this->configure($this->pending()),
            self::BASE_URL . '/search/tv',
            $this->searchParams($query, $page),
        );

        return $this->parseSearch($response, MediaType::Tv);
    }

    public function movieDetails(int $movieId): MediaDetailPayload
    {
        $response = $this->sendGet(
            $this->configure($this->pending()),
            sprintf('%s/movie/%d', self::BASE_URL, $movieId),
            ['language' => $this->language, 'append_to_response' => 'watch/providers'] + $this->authParams(),
        );

        $json = $this->expectJson($response, self::PROVIDER);
        $providers = $this->extractWatchProviders(
            is_array($json['watch/providers'] ?? null) ? $json['watch/providers'] : [],
        );

        return new MediaDetailPayload(
            type: MediaType::Movie,
            externalId: (string) $movieId,
            title: (string) ($json['title'] ?? $json['original_title'] ?? ''),
            releaseYear: $this->yearFromDate(isset($json['release_date']) && is_string($json['release_date']) ? $json['release_date'] : null),
            releaseDate: isset($json['release_date']) && is_string($json['release_date']) ? $json['release_date'] : null,
            posterUrl: $this->imageUrl(isset($json['poster_path']) && is_string($json['poster_path']) ? $json['poster_path'] : null),
            backdropUrl: $this->backdropUrl(isset($json['backdrop_path']) && is_string($json['backdrop_path']) ? $json['backdrop_path'] : null),
            totalRuntimeMin: isset($json['runtime']) && is_numeric($json['runtime']) ? (int) $json['runtime'] : null,
            airedEpisodesCount: 0,
            overview: isset($json['overview']) && is_string($json['overview']) ? $json['overview'] : null,
            tagline: isset($json['tagline']) && is_string($json['tagline']) ? $json['tagline'] : null,
            genres: $this->genreNames($json),
            metadata: [
                'provider' => self::PROVIDER,
                'original_language' => $json['original_language'] ?? null,
                'vote_average' => $json['vote_average'] ?? null,
                'runtime' => $json['runtime'] ?? null,
                'providers' => $providers,
            ],
        );
    }

    public function tvDetails(int $tvId): MediaDetailPayload
    {
        $response = $this->sendGet(
            $this->configure($this->pending()),
            sprintf('%s/tv/%d', self::BASE_URL, $tvId),
            ['language' => $this->language, 'append_to_response' => 'watch/providers'] + $this->authParams(),
        );

        $json = $this->expectJson($response, self::PROVIDER);
        $providers = $this->extractWatchProviders(
            is_array($json['watch/providers'] ?? null) ? $json['watch/providers'] : [],
        );

        $seasons = [];
        $regularEpisodeTotal = 0;

        foreach ($this->expectList($json, 'seasons', self::PROVIDER) as $row) {
            if (! is_array($row) || ! isset($row['season_number'])) {
                continue;
            }

            $seasonNumber = (int) $row['season_number'];
            $episodeCount = isset($row['episode_count']) && is_numeric($row['episode_count'])
                ? (int) $row['episode_count']
                : 0;

            if ($seasonNumber > 0) {
                $regularEpisodeTotal += $episodeCount;
            }

            $seasons[] = new SeasonPayload(
                seasonNumber: $seasonNumber,
                name: isset($row['name']) && is_string($row['name']) ? $row['name'] : null,
                episodeCount: $episodeCount,
                airDate: isset($row['air_date']) && is_string($row['air_date']) ? $row['air_date'] : null,
            );
        }

        $episodeRuntimes = is_array($json['episode_run_time'] ?? null)
            ? array_values(array_filter($json['episode_run_time'], 'is_numeric'))
            : [];

        return new MediaDetailPayload(
            type: MediaType::Tv,
            externalId: (string) $tvId,
            title: (string) ($json['name'] ?? $json['original_name'] ?? ''),
            releaseYear: $this->yearFromDate(isset($json['first_air_date']) && is_string($json['first_air_date']) ? $json['first_air_date'] : null),
            releaseDate: isset($json['first_air_date']) && is_string($json['first_air_date']) ? $json['first_air_date'] : null,
            seriesStatus: isset($json['status']) && is_string($json['status']) ? $json['status'] : null,
            posterUrl: $this->imageUrl(isset($json['poster_path']) && is_string($json['poster_path']) ? $json['poster_path'] : null),
            backdropUrl: $this->backdropUrl(isset($json['backdrop_path']) && is_string($json['backdrop_path']) ? $json['backdrop_path'] : null),
            totalRuntimeMin: $episodeRuntimes !== [] ? (int) round(array_sum($episodeRuntimes) / count($episodeRuntimes)) : null,
            airedEpisodesCount: $regularEpisodeTotal,
            overview: isset($json['overview']) && is_string($json['overview']) ? $json['overview'] : null,
            tagline: null,
            genres: $this->genreNames($json),
            metadata: [
                'provider' => self::PROVIDER,
                'original_language' => $json['original_language'] ?? null,
                'vote_average' => $json['vote_average'] ?? null,
                'external_status' => $json['status'] ?? null,
                'in_production' => (bool) ($json['in_production'] ?? false),
                'number_of_seasons' => $json['number_of_seasons'] ?? null,
                'networks' => array_map(
                    static fn (array $network): string => (string) ($network['name'] ?? ''),
                    array_filter($this->expectList($json, 'networks', self::PROVIDER), 'is_array'),
                ),
                'providers' => $providers,
            ],
            seasons: $seasons,
        );
    }

    public function seasonEpisodes(int $tvId, int $seasonNumber): SeasonPayload
    {
        $response = $this->sendGet(
            $this->configure($this->pending()),
            sprintf('%s/tv/%d/season/%d', self::BASE_URL, $tvId, $seasonNumber),
            $this->authParams(),
        );

        return $this->parseSeason($response, $seasonNumber);
    }

    // ──────────────────────────────────────────────────────────────
    // Utilidades públicas.
    // ──────────────────────────────────────────────────────────────

    public function imageUrl(?string $path, string $size = 'w500'): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return self::IMAGE_BASE_URL . '/' . $size . (str_starts_with($path, '/') ? $path : '/' . $path);
    }

    public function backdropUrl(?string $path, string $size = 'w780'): ?string
    {
        return $this->imageUrl($path, $size);
    }

    /**
     * Hay credenciales de TMDB configuradas: sin ellas el canal se omite
     * en los pools y la UI degrada sin errores.
     */
    public function isConfigured(): bool
    {
        return ($this->apiKey !== null && $this->apiKey !== '')
            || ($this->readToken !== null && $this->readToken !== '');
    }

    /**
     * Portadas alternativas de un título (selector de carátulas).
     * Los videojuegos no exponen carátulas alternativas en IGDB: se devuelve
     * lista vacía y la UI ofrece pegar una URL personalizada.
     *
     * @return list<string>
     */
    public function posterAlternatives(MediaType $type, int $externalId): array
    {
        if ($type->isGame()) {
            return [];
        }

        $path = $type->isMovie()
            ? sprintf('/movie/%d/images', $externalId)
            : sprintf('/tv/%d/images', $externalId);

        try {
            $response = $this->sendGet(
                $this->configure($this->pending()),
                self::BASE_URL . $path,
                $this->authParams(),
            );

            $json = $this->expectJson($response, self::PROVIDER);
        } catch (ProviderRequestException) {
            return [];
        }

        $urls = [];

        foreach ($this->expectList($json, 'posters', self::PROVIDER) as $poster) {
            if (! is_array($poster) || ! isset($poster['file_path'])) {
                continue;
            }

            $url = $this->imageUrl((string) $poster['file_path']);

            if ($url !== null) {
                $urls[] = $url;
            }
        }

        return array_values(array_unique($urls));
    }

    // ──────────────────────────────────────────────────────────────
    // Internos.
    // ──────────────────────────────────────────────────────────────

    private function pending(): PendingRequest
    {
        return Http::acceptJson()
            ->timeout(self::TIMEOUT_SECONDS)
            ->retry(3, 250, static fn (\Throwable $e): bool => $e instanceof ConnectionException, throw: false);
    }

    private function configure(PendingRequest $request): PendingRequest
    {
        $configured = $request->acceptJson()->timeout(self::TIMEOUT_SECONDS);

        if ($this->readToken !== null && $this->readToken !== '') {
            return $configured->withToken($this->readToken);
        }

        return $configured;
    }

    /**
     * @return array<string, string>
     */
    private function authParams(): array
    {
        if (($this->readToken !== null && $this->readToken !== '')
            || $this->apiKey === null
            || $this->apiKey === ''
        ) {
            return [];
        }

        return ['api_key' => $this->apiKey];
    }

    /**
     * @return array<string, int|bool|string>
     */
    private function searchParams(string $query, int $page): array
    {
        return [
            'query' => $query,
            'page' => $page,
            'include_adult' => false,
            'language' => $this->language,
            'region' => $this->region,
        ] + $this->authParams();
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function mapSearchRow(array $row, MediaType $type): CatalogSearchResult
    {
        $isTv = $type === MediaType::Tv;
        $dateKey = $isTv ? 'first_air_date' : 'release_date';
        $titleKey = $isTv ? 'name' : 'title';

        $date = isset($row[$dateKey]) && is_string($row[$dateKey]) ? $row[$dateKey] : null;

        return new CatalogSearchResult(
            type: $type,
            externalId: (string) $row['id'],
            title: (string) ($row[$titleKey] ?? $row['original_title'] ?? $row['original_name'] ?? ''),
            releaseYear: $this->yearFromDate($date),
            releaseDate: $date,
            posterUrl: $this->imageUrl(isset($row['poster_path']) && is_string($row['poster_path']) ? $row['poster_path'] : null),
            backdropUrl: $this->backdropUrl(isset($row['backdrop_path']) && is_string($row['backdrop_path']) ? $row['backdrop_path'] : null),
            overview: isset($row['overview']) && is_string($row['overview']) ? $row['overview'] : null,
            popularity: isset($row['popularity']) && is_numeric($row['popularity']) ? (float) $row['popularity'] : 0.0,
            source: self::PROVIDER,
        );
    }

    /**
     * Proveedores de streaming por región, extraídos del bloque `watch/providers`
     * devuelto inline vía `append_to_response` (evita una segunda petición HTTP).
     *
     * @param  array<string, mixed>  $json
     * @return array<string, list<string>>
     */
    private function extractWatchProviders(array $json): array
    {
        $results = is_array($json['results'] ?? null) ? $json['results'] : [];
        $regionData = is_array($results[$this->region] ?? null) ? $results[$this->region] : [];

        $providers = [];

        foreach (['flatrate', 'free', 'ads', 'rent', 'buy'] as $mode) {
            $entries = is_array($regionData[$mode] ?? null) ? $regionData[$mode] : [];

            $names = [];

            foreach ($entries as $entry) {
                if (is_array($entry) && isset($entry['provider_name'])) {
                    $names[] = (string) $entry['provider_name'];
                }
            }

            if ($names !== []) {
                $providers[$mode] = array_values(array_unique($names));
            }
        }

        return $providers;
    }

    /**
     * @param  array<string, mixed>  $json
     * @return list<string>
     */
    private function genreNames(array $json): array
    {
        $names = [];

        foreach ($this->expectList($json, 'genres', self::PROVIDER) as $genre) {
            if (is_array($genre) && isset($genre['name'])) {
                $names[] = (string) $genre['name'];
            }
        }

        return $names;
    }

    /**
     * @param  array<string, int|bool|string>  $query
     */
    private function sendGet(PendingRequest $request, string $url, array $query): Response
    {
        $response = $request->get($url, $query);

        if (! $response instanceof Response) {
            throw ProviderRequestException::invalidPayload(self::PROVIDER, 'se recibió una respuesta asíncrona inesperada.');
        }

        return $response;
    }
}
