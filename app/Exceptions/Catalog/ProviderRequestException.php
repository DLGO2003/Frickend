<?php

declare(strict_types=1);

namespace App\Exceptions\Catalog;

use RuntimeException;

/**
 * Error de comunicación o de contrato con un proveedor externo (TMDB / IGDB / Twitch).
 */
final class ProviderRequestException extends RuntimeException
{
    private function __construct(
        string $message,
        private readonly string $provider,
        private readonly int $status,
    ) {
        parent::__construct($message);
    }

    public static function httpError(string $provider, int $status, string $body): self
    {
        $excerpt = mb_substr($body, 0, 200);

        return new self(
            "El proveedor [{$provider}] respondió con estado {$status}: {$excerpt}",
            $provider,
            $status,
        );
    }

    public static function invalidPayload(string $provider, string $reason): self
    {
        return new self("Payload inválido del proveedor [{$provider}]: {$reason}", $provider, 0);
    }

    public function provider(): string
    {
        return $this->provider;
    }

    public function status(): int
    {
        return $this->status;
    }

    /**
     * Un 401 indica token caducado: el reintento con token fresco tiene sentido.
     */
    public function isUnauthorized(): bool
    {
        return $this->status === 401;
    }
}
