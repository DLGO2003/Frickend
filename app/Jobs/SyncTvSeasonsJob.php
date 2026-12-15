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
 * Descarga en segundo plano temporadas y episodios de una serie,
 * y recalcula `aired_episodes_count`.
 */
final class SyncTvSeasonsJob implements ShouldBeUnique, ShouldQueue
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
        return [10, 60, 180];
    }

    public function __construct(
        public readonly int $mediaItemId,
    ) {
    }

    public function handle(CatalogSyncService $catalog): void
    {
        $item = MediaItem::query()->find($this->mediaItemId);

        if ($item === null || ! $item->type->isTv()) {
            return;
        }

        $catalog->syncTvSeasons($item);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('SyncTvSeasonsJob agotó reintentos', [
            'media_item_id' => $this->mediaItemId,
            'error' => $exception->getMessage(),
        ]);
    }
}
