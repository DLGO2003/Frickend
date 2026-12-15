<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aplica automáticamente la zona horaria detectada en el navegador del usuario
 * (cookie `frickend_tz`) para que el Radar Semanal y las fechas coincidan con
 * su hora local sin configuración manual.
 */
final class SetUserTimezone
{
    public const string COOKIE_NAME = 'frickend_tz';

    public function handle(Request $request, Closure $next): Response
    {
        $timezone = $request->cookie(self::COOKIE_NAME);

        if (is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true)) {
            config(['app.timezone' => $timezone]);
            date_default_timezone_set($timezone);
        }

        return $next($request);
    }
}
