<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\MediaItem;
use Illuminate\Console\Command;

/**
 * Elimina registros huérfanos en `media_items` que no tienen ningún seguimiento
 * ni están referenciados en listas tras 180 días (cumplimiento de retención).
 */
final class PruneOrphanMediaCommand extends Command
{
    protected $signature = 'media:prune-orphans
        {--days=180 : Días mínimos de inactividad antes de eliminar un medio huérfano}';

    protected $description = 'Elimina registros huérfanos de media_items sin seguimiento asociado tras 180 días.';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $deleted = MediaItem::query()
            ->where('updated_at', '<', $cutoff)
            ->whereDoesntHave('trackings')
            ->whereDoesntHave('episodeWatches')
            ->whereNotExists(static function ($query): void {
                $query->selectRaw('1')
                    ->from('custom_list_items')
                    ->whereColumn('custom_list_items.media_item_id', 'media_items.id');
            })
            ->delete();

        $this->info("Registros huérfanos eliminados: {$deleted}.");

        return self::SUCCESS;
    }
}
