<?php

declare(strict_types=1);

namespace App\Livewire\Library;

use App\Enums\MediaType;
use App\Enums\TrackingStatus;
use App\Models\UserMediaTracking;
use App\Services\Tracking\TrackingService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Biblioteca personal organizada por los 3 pilares:
 * Películas, Series y Videojuegos, con filtro por estado/género, ordenamiento y paginación.
 */
final class LibraryIndex extends Component
{
    use WithPagination;

    #[Url(as: 'tipo')]
    public string $pillar = 'movie';

    #[Url(as: 'estado')]
    public string $statusFilter = 'all';

    #[Url(as: 'genero')]
    public string $genreFilter = '';

    #[Url(as: 'orden')]
    public string $sortBy = 'recent';

    public string $filterQuery = '';

    public int $perPage = 15;

    public function setPillar(string $pillar): void
    {
        if (! in_array($pillar, MediaType::values(), true)) {
            return;
        }

        $this->pillar = $pillar;
        $this->statusFilter = 'all';
        $this->genreFilter = '';
        $this->resetPage();
    }

    public function setStatusFilter(string $filter): void
    {
        if (! in_array($filter, ['all', 'in_progress', 'completed', 'planned'], true)) {
            return;
        }

        $this->statusFilter = $filter;
        $this->resetPage();
    }

    public function updatedGenreFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSortBy(): void
    {
        $this->resetPage();
    }

    public function updatedFilterQuery(): void
    {
        $this->resetPage();
    }

    /**
     * Cambia el estado de un título de la biblioteca.
     */
    public function markStatus(int $trackingId, string $status): void
    {
        $tracking = $this->ownedTracking($trackingId);
        $targetStatus = TrackingStatus::tryFrom($status);

        if ($tracking === null || $targetStatus === null) {
            return;
        }

        $this->trackingService()->changeStatus($tracking->user, $tracking->mediaItem, $targetStatus);

        $label = $this->statusToastLabel($tracking->mediaItem->type, $targetStatus);

        $this->dispatch('toast', message: "{$tracking->mediaItem->title}: {$label}", type: 'success');
        $this->dispatch('tracking-updated');
    }

    /**
     * "+1 Ep" rápido para una serie desde la biblioteca.
     */
    public function advanceEpisode(int $trackingId): void
    {
        $tracking = $this->ownedTracking($trackingId);

        if ($tracking === null) {
            return;
        }

        try {
            $this->trackingService()->advanceEpisode($tracking->user, $tracking->mediaItem);
        } catch (InvalidArgumentException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->dispatch('toast', message: 'Episodio marcado como visto', type: 'success');
        $this->dispatch('tracking-updated');
    }

    /**
     * Abre el modal del checklist de temporadas y episodios para una serie.
     */
    public function openSeriesChecklist(int $trackingId): void
    {
        $tracking = $this->ownedTracking($trackingId);

        if ($tracking === null || ! $tracking->mediaItem->type->isTv()) {
            return;
        }

        $this->dispatch('open-series-checklist', mediaItemId: $tracking->media_item_id);
    }

    /**
     * Elimina el título de la biblioteca del usuario.
     */
    public function removeFromLibrary(int $trackingId): void
    {
        $tracking = $this->ownedTracking($trackingId);

        if ($tracking === null) {
            return;
        }

        $title = $tracking->mediaItem->title;
        $this->trackingService()->removeTracking($tracking->user, $tracking->mediaItem);

        $this->dispatch('toast', message: "{$title} eliminado de tu biblioteca", type: 'success');
        $this->dispatch('tracking-updated');
    }

    #[On('tracking-updated')]
    public function refreshLibrary(): void
    {
        // Re-renderiza con el estado actualizado desde la base de datos.
    }

    public function render(): View
    {
        $user = auth()->user();
        $activeType = MediaType::tryFrom($this->pillar) ?? MediaType::Movie;

        // Contadores globales por pilar (excluyendo descartados).
        $pillarCounts = DB::table('user_media_tracking')
            ->join('media_items', 'media_items.id', '=', 'user_media_tracking.media_item_id')
            ->where('user_media_tracking.user_id', $user->id)
            ->where('user_media_tracking.status', '!=', TrackingStatus::Dismissed->value)
            ->groupBy('media_items.type')
            ->selectRaw('media_items.type as type, COUNT(*) as total')
            ->pluck('total', 'type');

        // Contadores por estado dentro del pilar activo (agregación directa en SQL).
        $rawStatusCounts = DB::table('user_media_tracking')
            ->join('media_items', 'media_items.id', '=', 'user_media_tracking.media_item_id')
            ->where('user_media_tracking.user_id', $user->id)
            ->where('user_media_tracking.status', '!=', TrackingStatus::Dismissed->value)
            ->where('media_items.type', $activeType->value)
            ->groupBy('user_media_tracking.status')
            ->selectRaw('user_media_tracking.status as status, COUNT(*) as total')
            ->pluck('total', 'status');

        $statusCounts = [
            'all' => (int) $rawStatusCounts->sum(),
            'in_progress' => (int) ($rawStatusCounts[TrackingStatus::InProgress->value] ?? 0)
                + (int) ($rawStatusCounts[TrackingStatus::UpToDate->value] ?? 0),
            'completed' => (int) ($rawStatusCounts[TrackingStatus::Completed->value] ?? 0)
                + (int) ($rawStatusCounts[TrackingStatus::Completed100->value] ?? 0),
            'planned' => (int) ($rawStatusCounts[TrackingStatus::Planned->value] ?? 0),
        ];

        // Géneros disponibles en el pilar actual mediante tablas normalizadas (SQL con índice).
        $availableGenres = DB::table('genres')
            ->join('genre_media_item', 'genre_media_item.genre_id', '=', 'genres.id')
            ->join('media_items', 'media_items.id', '=', 'genre_media_item.media_item_id')
            ->join('user_media_tracking', 'user_media_tracking.media_item_id', '=', 'media_items.id')
            ->where('user_media_tracking.user_id', $user->id)
            ->where('user_media_tracking.status', '!=', TrackingStatus::Dismissed->value)
            ->where('media_items.type', $activeType->value)
            ->distinct()
            ->orderBy('genres.name')
            ->pluck('genres.name')
            ->all();

        $query = UserMediaTracking::query()
            ->select('user_media_tracking.*')
            ->join('media_items', 'media_items.id', '=', 'user_media_tracking.media_item_id')
            ->where('user_media_tracking.user_id', $user->id)
            ->where('user_media_tracking.status', '!=', TrackingStatus::Dismissed->value)
            ->where('media_items.type', $activeType->value)
            ->with(['mediaItem']);

        if ($this->statusFilter === 'in_progress') {
            $query->whereIn('user_media_tracking.status', [
                TrackingStatus::InProgress->value,
                TrackingStatus::UpToDate->value,
            ]);
        } elseif ($this->statusFilter === 'completed') {
            $query->whereIn('user_media_tracking.status', [
                TrackingStatus::Completed->value,
                TrackingStatus::Completed100->value,
            ]);
        } elseif ($this->statusFilter === 'planned') {
            $query->where('user_media_tracking.status', TrackingStatus::Planned->value);
        }

        if ($this->genreFilter !== '') {
            $genreName = $this->genreFilter;
            $query->whereHas('mediaItem.genres', static function (Builder $genreQuery) use ($genreName): void {
                $genreQuery->where('genres.name', $genreName);
            });
        }

        $term = trim($this->filterQuery);

        if ($term !== '') {
            $escaped = addcslashes($term, '%_\\');
            $query->where('media_items.title', 'like', "%{$escaped}%");
        }

        match ($this->sortBy) {
            'rating' => $query
                ->orderByRaw('CASE WHEN user_media_tracking.rating IS NULL THEN 1 ELSE 0 END ASC')
                ->orderByDesc('user_media_tracking.rating')
                ->orderByDesc('user_media_tracking.last_interacted_at'),
            'year_desc' => $query
                ->orderByRaw('CASE WHEN media_items.release_year IS NULL THEN 1 ELSE 0 END ASC')
                ->orderByDesc('media_items.release_year')
                ->orderBy('media_items.title'),
            'progress' => $query
                ->orderByDesc('user_media_tracking.progress_percent')
                ->orderByDesc('user_media_tracking.last_interacted_at'),
            'title' => $query->orderByRaw('LOWER(media_items.title) ASC'),
            default => $query->orderByDesc('user_media_tracking.last_interacted_at'),
        };

        $paginated = $query->paginate(max(1, $this->perPage));

        return view('livewire.library.library-index', [
            'activeType' => $activeType,
            'trackings' => $paginated,
            'availableGenres' => $availableGenres,
            'pillarCounts' => [
                MediaType::Movie->value => (int) ($pillarCounts[MediaType::Movie->value] ?? 0),
                MediaType::Tv->value => (int) ($pillarCounts[MediaType::Tv->value] ?? 0),
                MediaType::Game->value => (int) ($pillarCounts[MediaType::Game->value] ?? 0),
            ],
            'statusCounts' => $statusCounts,
        ]);
    }

    private function trackingService(): TrackingService
    {
        return app(TrackingService::class);
    }

    private function ownedTracking(int $trackingId): ?UserMediaTracking
    {
        $tracking = UserMediaTracking::query()
            ->whereKey($trackingId)
            ->where('user_id', Auth::id())
            ->with(['user', 'mediaItem'])
            ->first();

        if ($tracking === null || ! Gate::allows('update', $tracking)) {
            return null;
        }

        return $tracking;
    }

    private function statusToastLabel(MediaType $type, TrackingStatus $status): string
    {
        return match ($status) {
            TrackingStatus::Planned => 'en Lista de deseos',
            TrackingStatus::InProgress => $type->isGame() ? 'Jugando' : 'En progreso',
            TrackingStatus::Completed, TrackingStatus::Completed100 => $type->isGame() ? 'Jugado' : 'Vista',
            default => $status->label(),
        };
    }
}
