<?php

declare(strict_types=1);

namespace App\Livewire\Search;

use App\Data\CatalogSearchResult;
use App\Enums\MediaType;
use App\Enums\TrackingStatus;
use App\Models\MediaItem;
use App\Services\Catalog\CatalogSyncService;
use App\Services\Catalog\Tmdb\TmdbService;
use App\Services\Tracking\TrackingService;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

/**
 * Buscador Unificado (Fase 5): consulta en paralelo TMDB (películas y series)
 * e IGDB (juegos) mientras el usuario teclea, con guardado lazy y selector de
 * portadas alternativas.
 */
final class UnifiedSearch extends Component
{
    use WithPagination;

    private const int MAX_SEARCHES_PER_MINUTE = 30;

    public string $query = '';

    public string $typeFilter = 'all';

    /** @var list<array<string, mixed>> */
    public array $results = [];

    public int $perPage = 15;

    public bool $searching = false;

    // ── Selector de portadas alternativas ──

    /** @var array<string, mixed>|null */
    public ?array $pickerResult = null;

    /** @var list<string> */
    public array $pickerUrls = [];

    public string $customUrl = '';

    public function setTypeFilter(string $type): void
    {
        if (! in_array($type, ['all', ...MediaType::values()], true)) {
            return;
        }

        $this->typeFilter = $type;

        if (mb_strlen(trim($this->query)) >= 2) {
            $this->search();
        }
    }

    public function updatedQuery(): void
    {
        $this->search();
    }

    public function search(): void
    {
        $term = trim($this->query);
        $this->results = [];
        $this->resetPage();

        if (mb_strlen($term) < 2) {
            return;
        }

        $throttleKey = 'catalog-search:' . (Auth::id() ?? (request()->ip() ?? 'guest'));

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_SEARCHES_PER_MINUTE)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->dispatch('toast', message: "Has realizado demasiadas búsquedas. Espera {$seconds} s.", type: 'error');

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $this->searching = true;
        $onlyType = $this->typeFilter === 'all' ? null : MediaType::tryFrom($this->typeFilter);

        try {
            $results = app(CatalogSyncService::class)->searchUnified($term, 50, $onlyType);
        } catch (Throwable) {
            // Defensa extra: el servicio ya degrada, pero la UI jamás revienta.
            $results = [];
            $this->dispatch('toast', message: 'No se pudo consultar el catálogo externo', type: 'error');
        } finally {
            $this->searching = false;
        }

        $this->results = array_map(
            static fn (CatalogSearchResult $result): array => $result->toArray(),
            $results,
        );
    }

    /**
     * Guarda el título (lazy caching) y lo añade a la lista de deseos.
     */
    public function saveResult(array $result): void
    {
        if (! $this->ensureAuthenticated()) {
            return;
        }

        $item = $this->store($result);

        app(TrackingService::class)->startTracking(auth()->user(), $item, TrackingStatus::Planned);

        $this->dispatch('toast', message: $result['title'] . ' añadido a Lista de deseos', type: 'success');
        $this->dispatch('tracking-updated');
    }

    /**
     * Guarda el título y lo marca como "En progreso" (series) o "Jugando" (juegos).
     */
    public function trackNow(array $result): void
    {
        if (! $this->ensureAuthenticated()) {
            return;
        }

        $item = $this->store($result);

        app(TrackingService::class)->startTracking(auth()->user(), $item, TrackingStatus::InProgress);

        $label = $item->type->isGame() ? 'Jugando' : 'En progreso';

        $this->dispatch('toast', message: $result['title'] . ': ' . $label, type: 'success');
        $this->dispatch('tracking-updated');
    }

    /**
     * Guarda el título y lo marca como completado (Vista en cine/series, Jugado en juegos).
     */
    public function markCompleted(array $result): void
    {
        if (! $this->ensureAuthenticated()) {
            return;
        }

        $item = $this->store($result);

        app(TrackingService::class)->startTracking(auth()->user(), $item, TrackingStatus::Completed);

        $label = $item->type->isGame() ? 'Jugado' : 'Vista';

        $this->dispatch('toast', message: $result['title'] . ': ' . $label, type: 'success');
        $this->dispatch('tracking-updated');
    }

    /**
     * Guarda una serie y abre inmediatamente el checklist de temporadas y capítulos.
     */
    public function openSeriesChecklist(array $result): void
    {
        if (! $this->ensureAuthenticated()) {
            return;
        }

        if (($result['type'] ?? null) !== MediaType::Tv->value) {
            return;
        }

        $item = $this->store($result);

        $this->dispatch('open-series-checklist', mediaItemId: $item->id);
    }

    /**
     * Abre el selector de portadas alternativas del título.
     */
    public function openPosterPicker(array $result): void
    {
        $this->pickerResult = $result;
        $this->customUrl = '';
        $this->pickerUrls = [];

        $type = MediaType::from((string) $result['type']);
        $externalId = (int) $result['external_id'];

        $this->pickerUrls = app(TmdbService::class)->posterAlternatives($type, $externalId);
    }

    public function choosePoster(string $url): void
    {
        $this->applyCustomPoster($url);
    }

    public function chooseOriginal(): void
    {
        $this->applyCustomPoster(null);
    }

    public function saveCustomUrl(): void
    {
        $this->validate([
            'customUrl' => ['required', 'url', 'max:500'],
        ]);

        $this->applyCustomPoster($this->customUrl);
    }

    public function closePicker(): void
    {
        $this->pickerResult = null;
        $this->pickerUrls = [];
        $this->customUrl = '';
        $this->resetValidation();
    }

    public function render(): View
    {
        $page = max(1, (int) $this->getPage());
        $perPage = max(1, $this->perPage);
        $collection = collect($this->results);

        $paginatedResults = new LengthAwarePaginator(
            items: $collection->forPage($page, $perPage)->values(),
            total: $collection->count(),
            perPage: $perPage,
            currentPage: $page,
            options: ['path' => request()->url()],
        );

        return view('livewire.search.unified-search', [
            'mediaTypes' => MediaType::cases(),
            'paginatedResults' => $paginatedResults,
        ]);
    }

    private function applyCustomPoster(?string $url): void
    {
        if (! $this->ensureAuthenticated()) {
            return;
        }

        if ($this->pickerResult === null) {
            return;
        }

        $item = $this->store($this->pickerResult);

        try {
            app(TrackingService::class)->setCustomPoster(auth()->user(), $item, $url);
        } catch (InvalidArgumentException) {
            $this->dispatch('toast', message: 'La URL de portada no es válida', type: 'error');

            return;
        }

        $this->dispatch('toast', message: 'Portada actualizada', type: 'success');
        $this->dispatch('tracking-updated');
        $this->closePicker();
    }

    private function ensureAuthenticated(): bool
    {
        if (auth()->check()) {
            return true;
        }

        session()->flash('auth_notice', 'Inicia sesión o crea una cuenta para guardar títulos en tu biblioteca.');
        $this->redirectRoute('login');

        return false;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function store(array $result): MediaItem
    {
        return app(CatalogSyncService::class)
            ->storeFromSearchResult(CatalogSearchResult::fromArray($result));
    }
}
