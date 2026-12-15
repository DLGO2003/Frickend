<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Refresco diario de caché (< 90 días) priorizando títulos activos, con jobs escalonados.
Schedule::command('media:refresh-stale --limit=50')
    ->dailyAt('03:30')
    ->withoutOverlapping();

// Revisa diariamente si salieron nuevas temporadas o episodios de series en emisión
// y recalcula automáticamente el progreso de los usuarios.
Schedule::command('catalog:sync --type=tv --with-seasons --returning-only')
    ->dailyAt('04:00')
    ->withoutOverlapping();

// Limpieza diaria de registros huérfanos en `media_items` sin seguimiento tras 180 días.
Schedule::command('media:prune-orphans --days=180')
    ->dailyAt('04:30')
    ->withoutOverlapping();
