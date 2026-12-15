<?php

declare(strict_types=1);

namespace App\Livewire\Media;

use App\Data\CatalogSearchResult;
use App\Enums\CollaboratorRole;
use App\Enums\MediaType;
use App\Enums\TrackingStatus;
use App\Models\CustomList;
use App\Models\CustomListItem;
use App\Models\MediaItem;
use App\Models\UserMediaTracking;
use App\Services\Catalog\CatalogSyncService;
use App\Services\Catalog\Igdb\IgdbService;
use App\Services\Catalog\Tmdb\TmdbService;
use App\Services\Tracking\TrackingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/**
 * Modal global e interactivo de detalles de un título (película, serie o videojuego).
 * Muestra descripción, géneros y metadatos, y permite cambiar estado, calificar (1-10),
 * elegir plataforma y editar nota de retorno.
 */
final class MediaDetailModal extends Component
{
    public bool $open = false;

    /** @var array<string, mixed>|null */
    public ?array $detail = null;

    /** @var array<string, mixed>|null */
    public ?array $sourcePreview = null;

    public ?int $userRating = null;

    public string $userPlatform = '';

    public string $userNote = '';

    /** @var list<array{id: int, name: string, type_label: string, contains: bool}> */
    public array $userLists = [];

    #[On('open-media-detail')]
    public function openFromMediaItem(?int $mediaItemId = null, ?array $preview = null): void
    {
        $this->sourcePreview = null;
        $this->resetValidation();

        if ($mediaItemId !== null) {
            $item = MediaItem::query()->find($mediaItemId);

            if ($item === null) {
                $this->dispatch('media-detail-ready');

                return;
            }

            $this->hydrateFromLocal($item);
            $this->dispatch('media-detail-ready');

            return;
        }

        if ($preview !== null && isset($preview['type'], $preview['external_id'])) {
            $this->sourcePreview = $preview;
            $this->hydrateFromPreview($preview);
        }

        $this->dispatch('media-detail-ready');
    }

    public function close(): void
    {
        $this->open = false;
        $this->detail = null;
        $this->sourcePreview = null;
        $this->userRating = null;
        $this->userPlatform = '';
        $this->userNote = '';
        $this->userLists = [];
        $this->resetValidation();
    }

    /**
     * Guarda la serie (si venía de /buscar) y abre directamente el checklist de episodios.
     */
    public function openChecklist(): void
    {
        if (! $this->ensureAuthenticated()) {
            return;
        }

        $item = $this->resolveOrMaterializeItem();

        if ($item === null || ! $item->type->isTv()) {
            return;
        }

        $mediaItemId = $item->id;
        $this->close();

        $this->dispatch('open-series-checklist', mediaItemId: $mediaItemId);
    }

    /**
     * Cambia el estado de seguimiento del título directamente desde el modal.
     */
    public function setStatus(string $status): void
    {
        if (! $this->ensureAuthenticated()) {
            return;
        }

        $targetStatus = TrackingStatus::tryFrom($status);
        $item = $this->resolveOrMaterializeItem();

        if ($targetStatus === null || $item === null) {
            return;
        }

        app(TrackingService::class)->changeStatus(auth()->user(), $item, $targetStatus);

        $this->hydrateFromLocal($item->refresh());
        $this->dispatch('toast', message: "{$item->title}: {$this->statusToastLabel($item->type, $targetStatus)}", type: 'success');
        $this->dispatch('tracking-updated');
    }

    /**
     * Asigna o quita la calificación personal del usuario (1-10).
     */
    public function rate(?int $score): void
    {
        if (! $this->ensureAuthenticated()) {
            return;
        }

        $item = $this->resolveOrMaterializeItem();

        if ($item === null) {
            return;
        }

        // Si vuelve a pulsar la misma nota, la quita.
        $nextScore = ($score !== null && $score === $this->userRating) ? null : $score;

        try {
            app(TrackingService::class)->setRating(auth()->user(), $item, $nextScore);
        } catch (InvalidArgumentException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->hydrateFromLocal($item->refresh());
        $message = $nextScore === null
            ? 'Calificación eliminada'
            : "Calificado con {$nextScore}/10";

        $this->dispatch('toast', message: $message, type: 'success');
        $this->dispatch('tracking-updated');
    }

    /**
     * Guarda la plataforma en la que el usuario ve o juega el título.
     */
    public function savePlatform(?string $quickPlatform = null): void
    {
        if (! $this->ensureAuthenticated()) {
            return;
        }

        if ($quickPlatform !== null) {
            $this->userPlatform = $quickPlatform;
        }

        $this->validate([
            'userPlatform' => ['nullable', 'string', 'max:50'],
        ]);

        $item = $this->resolveOrMaterializeItem();

        if ($item === null) {
            return;
        }

        app(TrackingService::class)->setPlatform(auth()->user(), $item, $this->userPlatform);

        $this->hydrateFromLocal($item->refresh());
        $this->dispatch('toast', message: 'Plataforma guardada', type: 'success');
        $this->dispatch('tracking-updated');
    }

    /**
     * Guarda o borra la nota de retorno (solo para títulos en curso, al día o en pausa).
     */
    public function saveNote(): void
    {
        if (! $this->ensureAuthenticated()) {
            return;
        }

        $this->validate([
            'userNote' => ['nullable', 'string', 'max:500'],
        ]);

        $item = $this->resolveOrMaterializeItem();

        if ($item === null) {
            return;
        }

        try {
            app(TrackingService::class)->saveContextNote(
                auth()->user(),
                $item,
                trim($this->userNote) === '' ? null : $this->userNote,
            );
        } catch (InvalidArgumentException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->hydrateFromLocal($item->refresh());
        $this->dispatch('toast', message: 'Nota de retorno guardada', type: 'success');
        $this->dispatch('tracking-updated');
    }

    /**
     * Agrega o quita el título actual de una lista editable del usuario.
     */
    public function toggleList(int $listId): void
    {
        if (! $this->ensureAuthenticated()) {
            return;
        }

        $userId = (int) auth()->id();

        $list = CustomList::query()->whereKey($listId)->first();

        if ($list === null || ! Gate::allows('update', $list)) {
            return;
        }

        $item = $this->resolveOrMaterializeItem();

        if ($item === null) {
            return;
        }

        $existing = CustomListItem::query()
            ->where('custom_list_id', $list->id)
            ->where('media_item_id', $item->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $message = "{$item->title} quitado de «{$list->name}»";
            $verb = 'quitó';
        } else {
            $list->items()->create([
                'media_item_id' => $item->id,
                'position' => (int) $list->items()->max('position') + 10,
                'added_by' => $userId,
            ]);
            $message = "{$item->title} añadido a «{$list->name}»";
            $verb = 'añadió';
        }

        if ($list->type->supportsProgressSync()) {
            $actor = auth()->user();
            $actorName = explode(' ', $actor->name)[0];

            app(\App\Services\Lists\CoopProgressService::class)->notifyOtherParticipants(
                list: $list,
                actor: $actor,
                type: \App\Models\UserNotification::TYPE_COOP_LIST_UPDATED,
                title: "Cambios en «{$list->name}»",
                body: "{$actorName} {$verb} «{$item->title}» en la lista compartida.",
                mediaItemId: $item->id,
            );
        }

        $this->hydrateFromLocal($item->refresh());
        $this->dispatch('toast', message: $message, type: 'success');
    }

    public function render(): View
    {
        return view('livewire.media.media-detail-modal');
    }

    private function hydrateFromLocal(MediaItem $item): void
    {
        $genres = (array) ($item->metadata['genres'] ?? []);

        if ($genres === [] || $item->last_synced_at === null) {
            $canSync = $item->type->isGame()
                ? app(IgdbService::class)->isConfigured()
                : app(TmdbService::class)->isConfigured();

            if ($canSync) {
                try {
                    // Omitimos la extracción de color en servidor: el navegador ya lo calcula con <canvas>
                    // y evitamos una segunda petición HTTP bloqueante al abrir el modal.
                    $item = app(CatalogSyncService::class)->syncMediaItem($item, extractColor: false);
                } catch (Throwable $exception) {
                    Log::warning('Error sincronizando metadatos al abrir MediaDetailModal', [
                        'media_item_id' => $item->id,
                        'type' => $item->type->value,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
        }

        $tracking = auth()->check()
            ? UserMediaTracking::query()
                ->forUser(auth()->user())
                ->where('media_item_id', $item->id)
                ->first()
            : null;

        $metadata = $item->metadata ?? [];
        $providers = $this->extractProviders($metadata);

        $this->userRating = $tracking?->rating;
        $this->userPlatform = (string) ($tracking?->platform_used ?? '');
        $this->userNote = (string) ($tracking?->context_note ?? '');

        $canHaveNote = $tracking !== null
            && ($tracking->status->isContinueCandidate() || $tracking->status === TrackingStatus::Paused);

        $this->detail = [
            'media_item_id' => $item->id,
            'type' => $item->type->value,
            'type_label' => $item->type->label(),
            'title' => $item->title,
            'release_year' => $item->release_year,
            'release_date' => $item->release_date?->format('d/m/Y'),
            'poster_url' => $item->effectivePosterPath($tracking?->custom_poster_path),
            'backdrop_url' => $item->backdrop_path,
            'glow_color' => $item->glowColor(),
            'runtime_min' => $item->total_runtime_min,
            'series_status' => $item->series_status,
            'aired_episodes_count' => $item->aired_episodes_count,
            'genres' => array_values(array_filter(array_map('strval', (array) ($metadata['genres'] ?? [])))),
            'overview' => is_string($metadata['overview'] ?? null) && trim($metadata['overview']) !== ''
                ? trim($metadata['overview'])
                : null,
            'tagline' => is_string($metadata['tagline'] ?? null) && trim($metadata['tagline']) !== ''
                ? trim($metadata['tagline'])
                : null,
            'platforms' => array_values(array_filter(array_map('strval', (array) ($metadata['platforms'] ?? [])))),
            'developers' => array_values(array_filter(array_map('strval', (array) ($metadata['developers'] ?? [])))),
            'providers' => $providers,
            'rating' => $this->extractExternalRating($metadata),
            'tracking_status_value' => $tracking?->status->value,
            'tracking_status' => $tracking?->status->label(),
            'tracking_status_color' => $tracking?->status->color(),
            'can_have_note' => $canHaveNote,
            'platform_suggestions' => $this->platformSuggestions($item->type, $providers, (array) ($metadata['platforms'] ?? [])),
        ];

        $this->loadUserLists($item->id);
        $this->open = true;
    }

    /**
     * @param  array<string, mixed>  $preview
     */
    private function hydrateFromPreview(array $preview): void
    {
        $type = MediaType::tryFrom((string) $preview['type']);

        if ($type === null) {
            return;
        }

        $externalId = (string) $preview['external_id'];

        $existing = MediaItem::query()
            ->where('type', $type->value)
            ->where('external_id', $externalId)
            ->first();

        if ($existing !== null) {
            $this->hydrateFromLocal($existing);

            return;
        }

        $this->userRating = null;
        $this->userPlatform = '';
        $this->userNote = '';

        $cacheKey = sprintf(
            'catalog.preview_detail.%s.%s.%s',
            $type->value,
            $externalId,
            (string) config('services.tmdb.language', 'es-ES'),
        );

        $payload = Cache::get($cacheKey);

        if ($payload === null) {
            try {
                if ($type->isMovie() && app(TmdbService::class)->isConfigured()) {
                    $payload = app(TmdbService::class)->movieDetails((int) $externalId);
                } elseif ($type->isTv() && app(TmdbService::class)->isConfigured()) {
                    $payload = app(TmdbService::class)->tvDetails((int) $externalId);
                } elseif ($type->isGame() && app(IgdbService::class)->isConfigured()) {
                    $payload = app(IgdbService::class)->gameDetails((int) $externalId);
                }

                if ($payload !== null) {
                    Cache::put($cacheKey, $payload, 1800);
                }
            } catch (Throwable $exception) {
                Log::warning('Error consultando ficha externa en vista previa de MediaDetailModal', [
                    'type' => $type->value,
                    'external_id' => $externalId,
                    'error' => $exception->getMessage(),
                ]);

                $payload = null;
            }
        }

        if ($payload !== null) {
            $metadata = $payload->metadata;
            $providers = $this->extractProviders($metadata);
            $platforms = array_values(array_filter(array_map('strval', (array) ($metadata['platforms'] ?? []))));

            $this->detail = [
                'media_item_id' => null,
                'type' => $payload->type->value,
                'type_label' => $payload->type->label(),
                'title' => $payload->title !== '' ? $payload->title : (string) ($preview['title'] ?? ''),
                'release_year' => $payload->releaseYear,
                'release_date' => $payload->releaseDate,
                'poster_url' => $payload->posterUrl ?? ($preview['poster_url'] ?? null),
                'backdrop_url' => $payload->backdropUrl ?? ($preview['backdrop_url'] ?? null),
                'glow_color' => MediaItem::DEFAULT_GLOW_COLOR,
                'runtime_min' => $payload->totalRuntimeMin,
                'series_status' => $payload->seriesStatus,
                'aired_episodes_count' => $payload->airedEpisodesCount,
                'genres' => $payload->genres,
                'overview' => $payload->overview !== null && trim($payload->overview) !== '' ? trim($payload->overview) : null,
                'tagline' => $payload->tagline !== null && trim($payload->tagline) !== '' ? trim($payload->tagline) : null,
                'platforms' => $platforms,
                'developers' => array_values(array_filter(array_map('strval', (array) ($metadata['developers'] ?? [])))),
                'providers' => $providers,
                'rating' => $this->extractExternalRating($metadata),
                'tracking_status_value' => null,
                'tracking_status' => null,
                'tracking_status_color' => null,
                'can_have_note' => false,
                'platform_suggestions' => $this->platformSuggestions($payload->type, $providers, $platforms),
            ];
        } else {
            $this->detail = [
                'media_item_id' => null,
                'type' => $type->value,
                'type_label' => $type->label(),
                'title' => (string) ($preview['title'] ?? ''),
                'release_year' => isset($preview['release_year']) ? (int) $preview['release_year'] : null,
                'release_date' => isset($preview['release_date']) ? (string) $preview['release_date'] : null,
                'poster_url' => isset($preview['poster_url']) ? (string) $preview['poster_url'] : null,
                'backdrop_url' => isset($preview['backdrop_url']) ? (string) $preview['backdrop_url'] : null,
                'glow_color' => MediaItem::DEFAULT_GLOW_COLOR,
                'runtime_min' => null,
                'series_status' => null,
                'aired_episodes_count' => 0,
                'genres' => [],
                'overview' => isset($preview['overview']) && is_string($preview['overview']) && trim($preview['overview']) !== ''
                    ? trim($preview['overview'])
                    : null,
                'tagline' => null,
                'platforms' => [],
                'developers' => [],
                'providers' => [],
                'rating' => null,
                'tracking_status_value' => null,
                'tracking_status' => null,
                'tracking_status_color' => null,
                'can_have_note' => false,
                'platform_suggestions' => $this->platformSuggestions($type, [], []),
            ];
        }

        $this->loadUserLists(null);
        $this->open = true;
    }

    private function loadUserLists(?int $mediaItemId): void
    {
        if (! auth()->check()) {
            $this->userLists = [];

            return;
        }

        $userId = (int) auth()->id();

        $lists = CustomList::query()
            ->where(function ($query) use ($userId): void {
                $query->where('user_id', $userId)
                    ->orWhereHas('collaboratorRecords', function ($collaborator) use ($userId): void {
                        $collaborator->where('user_id', $userId)
                            ->where('status', \App\Models\CustomListCollaborator::STATUS_ACCEPTED)
                            ->where('role', CollaboratorRole::Editor->value);
                    });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        if ($lists->isEmpty()) {
            $this->userLists = [];

            return;
        }

        $containingListIds = $mediaItemId !== null
            ? CustomListItem::query()
                ->where('media_item_id', $mediaItemId)
                ->whereIn('custom_list_id', $lists->pluck('id'))
                ->pluck('custom_list_id')
                ->map(static fn (int|string $id): int => (int) $id)
                ->flip()
                ->all()
            : [];

        $this->userLists = $lists->map(static fn (CustomList $list): array => [
            'id' => $list->id,
            'name' => $list->name,
            'type_label' => $list->type->label(),
            'contains' => isset($containingListIds[$list->id]),
        ])->all();
    }

    private function resolveOrMaterializeItem(): ?MediaItem
    {
        if ($this->detail === null) {
            return null;
        }

        if ($this->detail['media_item_id'] !== null) {
            return MediaItem::query()->find($this->detail['media_item_id']);
        }

        if ($this->sourcePreview === null) {
            return null;
        }

        return app(CatalogSyncService::class)
            ->storeFromSearchResult(CatalogSearchResult::fromArray($this->sourcePreview));
    }

    private function ensureAuthenticated(): bool
    {
        if (auth()->check()) {
            return true;
        }

        session()->flash('auth_notice', 'Inicia sesión para calificar o guardar títulos en tu biblioteca.');
        $this->redirectRoute('login');

        return false;
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return list<string>
     */
    private function extractProviders(array $metadata): array
    {
        $providers = $metadata['providers'] ?? [];

        if (! is_array($providers)) {
            return [];
        }

        $flatrate = is_array($providers['flatrate'] ?? null) ? $providers['flatrate'] : [];

        return array_values(array_filter(array_map('strval', $flatrate)));
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function extractExternalRating(array $metadata): ?string
    {
        if (isset($metadata['vote_average']) && is_numeric($metadata['vote_average']) && (float) $metadata['vote_average'] > 0) {
            return number_format((float) $metadata['vote_average'], 1, ',', '.') . ' / 10';
        }

        if (isset($metadata['external_rating']) && is_numeric($metadata['external_rating']) && (float) $metadata['external_rating'] > 0) {
            return number_format((float) $metadata['external_rating'], 0, ',', '.') . ' / 100';
        }

        return null;
    }

    /**
     * @param  list<string>  $providers
     * @param  array<int, mixed>  $gamePlatforms
     * @return list<string>
     */
    private function platformSuggestions(MediaType $type, array $providers, array $gamePlatforms): array
    {
        if ($type->isGame()) {
            $defaults = ['PC', 'PS5', 'Switch', 'Xbox Series X|S', 'Steam Deck'];
            $merged = array_merge(array_map('strval', $gamePlatforms), $defaults);

            return array_slice(array_values(array_unique(array_filter($merged))), 0, 6);
        }

        $defaults = ['Netflix', 'Max', 'Prime Video', 'Disney+', 'Apple TV+', 'Cine'];
        $merged = array_merge($providers, $defaults);

        return array_slice(array_values(array_unique(array_filter($merged))), 0, 6);
    }

    private function statusToastLabel(MediaType $type, TrackingStatus $status): string
    {
        return match ($status) {
            TrackingStatus::Planned => 'en Lista de deseos',
            TrackingStatus::InProgress => $type->isGame() ? 'Jugando' : 'En progreso',
            TrackingStatus::Completed, TrackingStatus::Completed100 => $type->isGame() ? 'Jugado' : 'Vista',
            TrackingStatus::Paused => 'En pausa',
            default => $status->label(),
        };
    }
}
