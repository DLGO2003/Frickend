<?php

use App\Http\Middleware\SetUserTimezone;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Confía en cabeceras X-Forwarded-* de proxies inversos / Cloudflare / Nginx
        // para que HTTPS, cookies seguras, RateLimiter por IP y firmas de /livewire/update funcionen.
        $middleware->trustProxies(at: '*');

        $middleware->encryptCookies(except: [SetUserTimezone::COOKIE_NAME]);
        $middleware->web(append: [SetUserTimezone::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
