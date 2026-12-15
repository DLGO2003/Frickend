<?php

declare(strict_types=1);

namespace App\Services\Catalog\Concerns;

use App\Exceptions\Catalog\ProviderRequestException;
use Illuminate\Http\Client\Response;

/**
 * Validación común de respuestas HTTP de proveedores de catálogo.
 */
trait InteractsWithCatalogResponses
{
    /**
     * Devuelve el JSON de la respuesta o lanza la excepción de proveedor correspondiente.
     *
     * @return array<string, mixed>
     */
    protected function expectJson(Response $response, string $provider): array
    {
        if ($response->failed()) {
            throw ProviderRequestException::httpError($provider, $response->status(), (string) $response->body());
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw ProviderRequestException::invalidPayload($provider, 'la respuesta no es un JSON válido.');
        }

        return $json;
    }

    /**
     * Garantiza que una lista del payload es realmente un array.
     *
     * @param  array<string, mixed>  $json
     * @return list<mixed>
     */
    protected function expectList(array $json, string $key, string $provider): array
    {
        $value = $json[$key] ?? [];

        if (! is_array($value)) {
            throw ProviderRequestException::invalidPayload($provider, "el campo [{$key}] no es una lista.");
        }

        return array_values($value);
    }

    /**
     * Convierte una fecha ISO (Y-m-d) en año entero, o null si es desconocida.
     */
    protected function yearFromDate(?string $date): ?int
    {
        if ($date === null || $date === '' || strlen($date) < 4) {
            return null;
        }

        $year = (int) substr($date, 0, 4);

        return $year > 0 ? $year : null;
    }
}
