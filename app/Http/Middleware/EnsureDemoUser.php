<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Acceso de demostración en local: si no hay sesión, autentica al usuario de
 * ejemplo para poder probar la interfaz de inmediato.
 *
 * Es un andamio temporal: cuando se implemente autenticación real (Fase 5+),
 * basta con sustituir este middleware por el correspondiente de Laravel.
 */
final class EnsureDemoUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            $demoUser = User::query()->where('email', 'daniel@frickend.test')->first();

            if ($demoUser === null) {
                abort(500, 'No hay usuarios en la base de datos: ejecuta "php artisan db:seed".');
            }

            auth()->login($demoUser);
        }

        return $next($request);
    }
}
