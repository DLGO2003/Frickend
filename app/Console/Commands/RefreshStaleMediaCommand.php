<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\TrackingStatus;
use App\Jobs\RefreshMediaItemJob;
use App\Models\MediaItem;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Refresca registros de `media_items` cuya `last_synced_at` sea NULL o supere
 * los 90 días (cumpliendo el límite < 6 meses de TMDB e IGDB), priorizando
 * títulos con usuarios activos y escalonando el despacho de jobs en cola.
 */
final class RefreshStaleMediaCommand extends Command
{
    protected $signature = 'media:refresh-stale
        {--limit=50 : Máximo de títulos a refrescar en esta ejecución}
        {--days=90 : Antigüedad máxima en días antes de considerar obsoleto el caché}';

    protected $description = 'Refresca en cola los títulos de media_items sin sincronizar o con más de 90 días de antigüedad.';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $activeStatuses = [
            TrackingStatus::InProgress->value,
            TrackingStatus::UpToDate->value,
            TrackingStatus::Planned->value,
        ];

        $placeholders = implode(', ', array_fill(0, count($activeStatuses), '?'));

        $staleItems = MediaItem::query()
            ->where(function (Builder $query) use ($cutoff): void {
                $query->whereNull('last_synced_at')
                    ->orWhere('last_synced_at', '<', $cutoff);
            })
            ->orderByRaw(
                "CASE WHEN EXISTS (
                    SELECT 1 FROM user_media_tracking
                    WHERE user_media_tracking.media_item_id = media_items.id
                    AND user_media_tracking.status IN ({$placeholders})
                ) THEN 0 ELSE 1 END ASC",
                $activeStatuses,
            )
            ->orderByRaw('CASE WHEN last_synced_at IS NULL THEN 0 ELSE 1 END ASC')
            ->orderBy('last_synced_at')
            ->limit($limit)
            ->get(['id', 'title', 'type']);

        if ($staleItems->isEmpty()) {
            $this->info('No hay títulos obsoletos pendientes de refresco.');

            return self::SUCCESS;
        }

        foreach ($staleItems as $index => $item) {
            // Retraso escalonado (2 s entre cada job) para respetar las cuotas de TMDB e IGDB.
            RefreshMediaItemJob::dispatch($item->id)
                ->delay(now()->addSeconds($index * 2));
        }

        $this->info("Se programaron {$staleItems->count()} jobs de refresco escalonado en cola.");

        return self::SUCCESS;
    }
}
