<?php

declare(strict_types=1);

namespace App\Services\Catalog\Igdb;

use App\Data\CatalogSearchResult;
use App\Data\MediaDetailPayload;
use App\Enums\MediaType;
use App\Exceptions\Catalog\ProviderRequestException;
use App\Services\Catalog\Concerns\InteractsWithCatalogResponses;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Sleep;

/**
 * Cliente de la API v4 de IGDB para videojuegos (lenguaje de consulta Apicalypse).
 */
final class IgdbService
{
    use InteractsWithCatalogResponses;

    public const string PROVIDER = 'igdb';

    public const string BASE_URL = 'https://api.igdb.com/v4';

    public const string COVER_URL_TEMPLATE = 'https://images.igdb.com/igdb/image/upload/t_cover_big/%s.jpg';

    public const string SCREENSHOT_URL_TEMPLATE = 'https://images.igdb.com/igdb/image/upload/t_screenshot_big/%s.jpg';

    private const int TIMEOUT_SECONDS = 15;

    /**
     * Límite oficial de IGDB: 4 req/s. Usamos 3 req/s con holgura de seguridad.
     */
    private const int MAX_REQUESTS_PER_SECOND = 3;

    private const string OUTBOUND_LIMITER_KEY = 'outbound:igdb:api';

    public function __construct(
        private readonly TwitchTokenService $tokens,
    ) {
    }

    // ──────────────────────────────────────────────────────────────
    // Modo pool (Http::pool): disparo de peticiones asíncronas.
    // ──────────────────────────────────────────────────────────────

    public function dispatchSearchGames(PendingRequest $request, string $query, int $limit = 10): void
    {
        $this->throttleOutbound();

        $this->configure($request)
            ->withBody($this->searchQuery($query, $limit), 'text/plain')
            ->post(self::BASE_URL . '/games');
    }

    public function dispatchPopularGames(PendingRequest $request, int $limit = 12, int $page = 1): void
    {
        $this->throttleOutbound();

        $this->configure($request)
            ->withBody($this->popularQuery($limit, $page), 'text/plain')
            ->post(self::BASE_URL . '/games');
    }

    // ──────────────────────────────────────────────────────────────
    // Parseo de respuestas.
    // ──────────────────────────────────────────────────────────────

    /**
     * Normaliza la respuesta de búsqueda de juegos.
     *
     * @return list<CatalogSearchResult>
     */
    public function parseSearch(Response $response): array
    {
        $rows = $this->expectJson($response, self::PROVIDER);
        $results = [];

        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row['id'])) {
                continue;
            }

            $rating = isset($row['total_rating']) && is_numeric($row['total_rating']) ? (float) $row['total_rating'] : 0.0;
            $ratingCount = isset($row['total_rating_count']) && is_numeric($row['total_rating_count']) ? (int) $row['total_rating_count'] : 0;
            $hypes = isset($row['hypes']) && is_numeric($row['hypes']) ? (int) $row['hypes'] : 0;
            $popularity = $rating + (($ratingCount + $hypes) > 0 ? log10($ratingCount + $hypes + 1) * 25.0 : 0.0);

            $results[] = new CatalogSearchResult(
                type: MediaType::Game,
                externalId: (string) $row['id'],
                title: (string) ($row['name'] ?? ''),
                releaseYear: $this->yearFromTimestamp($row['first_release_date'] ?? null),
                releaseDate: $this->dateFromTimestamp($row['first_release_date'] ?? null),
                posterUrl: $this->coverUrl($row['cover'] ?? null),
                backdropUrl: $this->screenshotUrl($row['screenshots'] ?? null),
                overview: isset($row['summary']) && is_string($row['summary']) ? mb_substr($row['summary'], 0, 280) : null,
                popularity: round($popularity, 2),
                source: self::PROVIDER,
            );
        }

        return $results;
    }

    /**
     * Normaliza la ficha completa de un juego.
     */
    public function parseGame(Response $response): MediaDetailPayload
    {
        $rows = $this->expectJson($response, self::PROVIDER);
        $row = $rows[0] ?? null;

        if (! is_array($row)) {
            throw ProviderRequestException::invalidPayload(self::PROVIDER, 'no se devolvió ninguna ficha de juego.');
        }

        $developers = [];
        $publishers = [];

        foreach ($this->expectList($row, 'involved_companies', self::PROVIDER) as $company) {
            if (! is_array($company) || ! isset($company['company']) || ! is_array($company['company'])) {
                continue;
            }

            $name = (string) ($company['company']['name'] ?? '');

            if ($name === '') {
                continue;
            }

            if ((bool) ($company['developer'] ?? false)) {
                $developers[] = $name;
            }

            if ((bool) ($company['publisher'] ?? false)) {
                $publishers[] = $name;
            }
        }

        $genres = [];

        foreach ($this->expectList($row, 'genres', self::PROVIDER) as $genre) {
            if (is_array($genre) && isset($genre['name'])) {
                $genres[] = (string) $genre['name'];
            }
        }

        $platforms = [];

        foreach ($this->expectList($row, 'platforms', self::PROVIDER) as $platform) {
            if (is_array($platform) && isset($platform['name'])) {
                $platforms[] = (string) $platform['name'];
            }
        }

        return new MediaDetailPayload(
            type: MediaType::Game,
            externalId: (string) ($row['id'] ?? ''),
            title: (string) ($row['name'] ?? ''),
            releaseYear: $this->yearFromTimestamp($row['first_release_date'] ?? null),
            releaseDate: $this->dateFromTimestamp($row['first_release_date'] ?? null),
            posterUrl: $this->coverUrl($row['cover'] ?? null),
            backdropUrl: $this->screenshotUrl($row['screenshots'] ?? null),
            totalRuntimeMin: null,
            airedEpisodesCount: 0,
            overview: isset($row['summary']) && is_string($row['summary']) ? $row['summary'] : null,
            tagline: isset($row['storyline']) && is_string($row['storyline']) ? $row['storyline'] : null,
            genres: $genres,
            metadata: [
                'provider' => self::PROVIDER,
                'platforms' => $platforms,
                'developers' => array_values(array_unique($developers)),
                'publishers' => array_values(array_unique($publishers)),
                'external_rating' => isset($row['total_rating']) && is_numeric($row['total_rating']) ? (float) $row['total_rating'] : null,
                'external_rating_count' => isset($row['total_rating_count']) && is_numeric($row['total_rating_count']) ? (int) $row['total_rating_count'] : null,
            ],
        );
    }

    // ──────────────────────────────────────────────────────────────
    // Modo standalone (con reintento automático ante token caducado).
    // ──────────────────────────────────────────────────────────────

    /**
     * @return list<CatalogSearchResult>
     */
    public function searchGames(string $query, int $limit = 10): array
    {
        $response = $this->sendQuery('/games', $this->searchQuery($query, $limit));

        return $this->parseSearch($response);
    }

    /**
     * @return list<CatalogSearchResult>
     */
    public function popularGames(int $limit = 12, int $page = 1): array
    {
        $response = $this->sendQuery('/games', $this->popularQuery($limit, $page));

        return $this->parseSearch($response);
    }

    public function gameDetails(int $gameId): MediaDetailPayload
    {
        $response = $this->sendQuery('/games', $this->detailsQuery($gameId));

        return $this->parseGame($response);
    }

    // ──────────────────────────────────────────────────────────────
    // Utilidades públicas.
    // ──────────────────────────────────────────────────────────────

    public function coverUrl(mixed $cover): ?string
    {
        $imageId = $this->imageId($cover);

        return $imageId === null
            ? null
            : sprintf(self::COVER_URL_TEMPLATE, $imageId);
    }

    public function screenshotUrl(mixed $screenshots): ?string
    {
        if (is_array($screenshots)) {
            $screenshots = $screenshots[0] ?? null;
        }

        $imageId = $this->imageId($screenshots);

        return $imageId === null
            ? null
            : sprintf(self::SCREENSHOT_URL_TEMPLATE, $imageId);
    }

    /**
     * Hay credenciales de IGDB (Twitch) configuradas: sin ellas el canal se
     * omite en los pools y la UI degrada sin errores.
     */
    public function isConfigured(): bool
    {
        return $this->tokens->hasCredentials();
    }

    public function invalidateToken(): void
    {
        $this->tokens->invalidate();
    }

    // ──────────────────────────────────────────────────────────────
    // Internos.
    // ──────────────────────────────────────────────────────────────

    private function configure(PendingRequest $request): PendingRequest
    {
        return $request->acceptJson()
            ->timeout(self::TIMEOUT_SECONDS)
            ->withHeaders(['Client-ID' => $this->tokens->clientId()])
            ->withToken($this->tokens->token());
    }

    private function searchQuery(string $query, int $limit): string
    {
        $term = addcslashes(trim($query), '"\\');

        // Excluye solo mods (5), packs cosméticos (13) y updates (14).
        // Incluye juegos principales, remakes, remasters, ports, bundles, expansiones y ediciones.
        return 'fields name, first_release_date, cover.image_id, screenshots.image_id, summary, total_rating, total_rating_count, hypes;'
            . ' search "' . $term . '";'
            . ' where game_type != (5,13,14);'
            . ' limit ' . max(1, min(50, $limit)) . ';';
    }

    /**
     * Juegos mejor valorados por la comunidad: candidatos del Modo Ráfaga.
     */
    private function popularQuery(int $limit, int $page = 1): string
    {
        $safeLimit = max(1, min(50, $limit));
        $offset = max(0, ($page - 1) * $safeLimit);

        return 'fields name, first_release_date, cover.image_id, screenshots.image_id, summary, total_rating, total_rating_count, hypes;'
            . ' where version_parent = null & game_type = (0,4,8,9,10) & total_rating_count > 20;'
            . ' sort total_rating_count desc;'
            . ' limit ' . $safeLimit . ';'
            . ($offset > 0 ? ' offset ' . $offset . ';' : '');
    }

    private function detailsQuery(int $gameId): string
    {
        return 'fields name, first_release_date, cover.image_id, screenshots.image_id, summary, storyline,'
            . ' genres.name, platforms.name, involved_companies.company.name, involved_companies.developer,'
            . ' involved_companies.publisher, total_rating, total_rating_count;'
            . ' where id = ' . $gameId . ';';
    }

    /**
     * Envía la consulta Apicalypse respetando el límite de 3-4 req/s de IGDB:
     *  - Si Twitch responde 401, renueva el token en caché y reintenta.
     *  - Si IGDB responde 429, espera el backoff indicado y reintenta.
     */
    private function sendQuery(string $path, string $query): Response
    {
        $response = $this->sendPost($query, $path);

        if ($response->status() === 401) {
            $this->tokens->refresh();
            $response = $this->sendPost($query, $path);
        }

        if ($response->status() === 429) {
            $retryAfter = (int) $response->header('Retry-After', '1');
            $delayMs = max(350, min(2000, $retryAfter * 1000));

            Log::warning('IGDB respondió 429 Too Many Requests; aplicando espera antes de reintentar', [
                'path' => $path,
                'delay_ms' => $delayMs,
            ]);

            Sleep::for($delayMs)->milliseconds();
            $response = $this->sendPost($query, $path);
        }

        return $response;
    }

    private function sendPost(string $query, string $path): Response
    {
        $this->throttleOutbound();

        $response = $this->configure($this->pending())
            ->withBody($query, 'text/plain')
            ->post(self::BASE_URL . $path);

        if (! $response instanceof Response) {
            throw ProviderRequestException::invalidPayload(self::PROVIDER, 'se recibió una respuesta asíncrona inesperada.');
        }

        return $response;
    }

    /**
     * Control de tasa saliente para no superar el límite de ~4 req/s de IGDB.
     */
    private function throttleOutbound(): void
    {
        $attempts = 0;

        while (RateLimiter::tooManyAttempts(self::OUTBOUND_LIMITER_KEY, self::MAX_REQUESTS_PER_SECOND) && $attempts < 5) {
            $attempts++;
            Sleep::for(350)->milliseconds();
        }

        RateLimiter::hit(self::OUTBOUND_LIMITER_KEY, 1);
    }

    private function pending(): PendingRequest
    {
        return Http::acceptJson()
            ->timeout(self::TIMEOUT_SECONDS)
            ->retry(4, 300, static function (\Throwable $e): bool {
                if ($e instanceof ConnectionException) {
                    return true;
                }

                if ($e instanceof RequestException && $e->response !== null) {
                    return $e->response->status() === 429 || $e->response->serverError();
                }

                return false;
            }, throw: false);
    }

    private function imageId(mixed $cover): ?string
    {
        if (! is_array($cover)) {
            return null;
        }

        $imageId = $cover['image_id'] ?? null;

        return is_string($imageId) && $imageId !== '' ? $imageId : null;
    }

    /**
     * Convierte un timestamp UNIX (segundos en IGDB v4, o milisegundos si supera 10^10) a fecha Y-m-d.
     */
    private function dateFromTimestamp(mixed $timestamp): ?string
    {
        $seconds = $this->normalizeTimestampSeconds($timestamp);

        return $seconds === null
            ? null
            : Carbon::createFromTimestampUTC($seconds)->toDateString();
    }

    /**
     * Convierte un timestamp UNIX (segundos en IGDB v4, o milisegundos si supera 10^10) a año.
     */
    private function yearFromTimestamp(mixed $timestamp): ?int
    {
        $seconds = $this->normalizeTimestampSeconds($timestamp);

        return $seconds === null
            ? null
            : Carbon::createFromTimestampUTC($seconds)->year;
    }

    private function normalizeTimestampSeconds(mixed $timestamp): ?int
    {
        if (! is_numeric($timestamp)) {
            return null;
        }

        $value = (int) $timestamp;

        if ($value <= 0) {
            return null;
        }

        // IGDB v4 devuelve segundos UNIX (~1.7e9); si llega en milisegundos (>1e10), se convierte.
        return $value > 10_000_000_000 ? intdiv($value, 1000) : $value;
    }
}
