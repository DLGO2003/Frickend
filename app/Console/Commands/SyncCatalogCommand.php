<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\MediaType;
use App\Models\MediaItem;
use App\Services\Catalog\CatalogSyncService;
use App\Services\Catalog\Igdb\IgdbService;
use App\Services\Catalog\Tmdb\TmdbService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Sincroniza carátulas originales, metadatos y color dominante desde TMDB / IGDB
 * para los títulos ya existentes en la base de datos local.
 */
final class SyncCatalogCommand extends Command
{
    protected $signature = 'catalog:sync
                            {--type= : Filtrar por tipo: movie, tv o game}
                            {--with-seasons : Descargar también temporadas y episodios de las series}
                            {--returning-only : Solo series que sigan en emisión (excluye Ended y Canceled)}';

    protected $description = 'Sincroniza carátulas originales y metadatos del catálogo local desde TMDB e IGDB';

    public function handle(
        CatalogSyncService $catalog,
        TmdbService $tmdb,
        IgdbService $igdb,
    ): int {
        $typeOption = $this->option('type');
        $withSeasons = (bool) $this->option('with-seasons');
        $returningOnly = (bool) $this->option('returning-only');

        $query = MediaItem::query()->orderBy('id');

        if (is_string($typeOption) && $typeOption !== '') {
            $type = MediaType::tryFrom($typeOption);

            if ($type === null) {
                $this->error("Tipo inválido: {$typeOption}. Usa movie, tv o game.");

                return self::FAILURE;
            }

            $query->where('type', $type->value);
        }

        if ($returningOnly) {
            $query->where('type', MediaType::Tv->value)
                ->where(function ($nested): void {
                    $nested->whereNull('series_status')
                        ->orWhereNotIn('series_status', ['Ended', 'Canceled']);
                });
        }

        $items = $query->get();

        if ($items->isEmpty()) {
            $this->info('No hay títulos en media_items para sincronizar.');

            return self::SUCCESS;
        }

        $synced = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($items as $item) {
            if ($item->type->isGame() && ! $igdb->isConfigured()) {
                $this->line("  [omitido] {$item->title} (IGDB sin configurar)");
                $skipped++;

                continue;
            }

            if (! $item->type->isGame() && ! $tmdb->isConfigured()) {
                $this->line("  [omitido] {$item->title} (TMDB sin configurar)");
                $skipped++;

                continue;
            }

            try {
                $catalog->syncMediaItem($item);

                if ($withSeasons && $item->type->isTv()) {
                    $catalog->syncTvSeasons($item);
                }

                $item->refresh();
                $posterStatus = $item->poster_path !== null ? 'con carátula' : 'sin carátula';
                $this->info("  [ok] {$item->title} ({$item->type->label()} · {$posterStatus} · glow {$item->dominant_color})");
                $synced++;
            } catch (Throwable $exception) {
                $this->warn("  [error] {$item->title}: {$exception->getMessage()}");
                $failed++;
            }
        }

        $this->newLine();
        $this->info("Sincronización finalizada: {$synced} actualizados, {$skipped} omitidos, {$failed} con error.");

        return $failed > 0 && $synced === 0 ? self::FAILURE : self::SUCCESS;
    }
}
