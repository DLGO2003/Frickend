<?php

declare(strict_types=1);

namespace App\Services\Catalog\Igdb;

use App\Exceptions\Catalog\ProviderRequestException;
use App\Services\Catalog\Concerns\InteractsWithCatalogResponses;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Gestión del token OAuth 2.0 (client_credentials) de Twitch, requisito
 * para autenticarse contra la API de IGDB.
 *
 * El token se almacena en caché con margen de expiración y se renueva
 * automáticamente cuando caduca o cuando IGDB responde 401.
 */
final class TwitchTokenService
{
    use InteractsWithCatalogResponses;

    public const string PROVIDER = 'twitch';

    public const string DEFAULT_AUTH_URL = 'https://id.twitch.tv/oauth2/token';

    private const string CACHE_KEY = 'catalog.igdb.access_token';

    private const int EXPIRY_MARGIN_SECONDS = 300;

    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $authUrl = self::DEFAULT_AUTH_URL,
    ) {
    }

    public function clientId(): string
    {
        return $this->clientId;
    }

    public function hasCredentials(): bool
    {
        return $this->clientId !== '' && $this->clientSecret !== '';
    }

    /**
     * Token vigente (caché o renovado al vuelo).
     */
    public function token(): string
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached)
            && isset($cached['token'], $cached['expires_at'])
            && is_string($cached['token'])
            && $cached['expires_at'] instanceof Carbon
            && Carbon::now()->lt($cached['expires_at'])
        ) {
            return $cached['token'];
        }

        return $this->refresh();
    }

    /**
     * Fuerza una nueva petición de token (p. ej. tras un 401 de IGDB).
     */
    public function refresh(): string
    {
        if (! $this->hasCredentials()) {
            throw ProviderRequestException::invalidPayload(
                self::PROVIDER,
                'faltan IGDB_CLIENT_ID / IGDB_CLIENT_SECRET en la configuración.',
            );
        }

        $response = Http::asForm()
            ->timeout(15)
            ->retry(4, 300, static fn (\Throwable $e): bool => $e instanceof ConnectionException, throw: false)
            ->post($this->authUrl, [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'grant_type' => 'client_credentials',
        ]);

        if ($response->failed()) {
            throw ProviderRequestException::httpError(self::PROVIDER, $response->status(), (string) $response->body());
        }

        $token = $response->json('access_token');
        $expiresIn = (int) ($response->json('expires_in') ?? 3600);

        if (! is_string($token) || $token === '') {
            throw ProviderRequestException::invalidPayload(self::PROVIDER, 'la respuesta no contiene access_token.');
        }

        $ttlSeconds = max(60, $expiresIn - self::EXPIRY_MARGIN_SECONDS);
        $expiresAt = Carbon::now()->addSeconds($ttlSeconds);

        Cache::put(self::CACHE_KEY, [
            'token' => $token,
            'expires_at' => $expiresAt,
        ], $expiresAt);

        return $token;
    }

    /**
     * Invalida la caché local del token.
     */
    public function invalidate(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
