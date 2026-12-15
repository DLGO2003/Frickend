<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\MediaItem;
use App\Services\Catalog\CatalogSyncService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Refresca un registro de `media_items` cuya caché local superó el umbral de
 * frescura (< 6 meses exigidos por TMDB/IGDB), actualizando metadatos, estado
 * de serie, temporadas/episodios y `last_synced_at`.
 */
final class RefreshMediaItemJob implements ShouldBeUnique, ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $uniqueFor = 300;

    public function uniqueId(): string
    {
        return (string) $this->mediaItemId;
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [15, 60, 180];
    }

    public function __construct(
        public readonly int $mediaItemId,
    ) {
    }

    public function handle(CatalogSyncService $catalog): void
    {
        $item = MediaItem::query()->find($this->mediaItemId);

        if ($item === null || ! $catalog->isProviderConfigured($item->type)) {
            return;
        }

        $synced = $catalog->syncMediaItem($item, extractColor: true, dispatchSeasonsJob: false);

        if ($synced->type->isTv()) {
            $catalog->syncTvSeasons($synced);
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('RefreshMediaItemJob agotó reintentos', [
            'media_item_id' => $this->mediaItemId,
            'error' => $exception->getMessage(),
        ]);
    }
}
