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
 * Enriquece en segundo plano la copia local de un medio (metadata,
 * proveedores, color dominante) tras su primera interacción del usuario.
 */
final class SyncMediaMetadataJob implements ShouldBeUnique, ShouldQueue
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

        if ($item === null) {
            return;
        }

        $catalog->syncMediaItem($item);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('SyncMediaMetadataJob agotó reintentos', [
            'media_item_id' => $this->mediaItemId,
            'error' => $exception->getMessage(),
        ]);
    }
}
