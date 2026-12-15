<?php

declare(strict_types=1);

namespace App\Livewire\Burst;

use App\Data\CatalogSearchResult;
use App\Enums\BurstDecision;
use App\Models\MediaItem;
use App\Services\Catalog\CatalogSyncService;
use App\Services\Tracking\TrackingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Modo Ráfaga (Fase 5): calibración rápida de títulos populares.
 *
 * Atajos de teclado (Alpine @keydown.window):
 *   ArrowRight => completed · ArrowUp => planned · ArrowLeft => dismissed
 */
final class BurstMode extends Component
{
    private const int MAX_RELOADS_PER_MINUTE = 15;

    private const int MAX_DECISIONS_PER_MINUTE = 60;

    /** @var list<array<string, mixed>> */
    public array $candidates = [];

    public int $index = 0;

    public int $page = 1;

    public function mount(): void
    {
        $this->loadCandidates();
    }

    /**
     * Carga un mazo nuevo de candidatos (populares del catálogo externo o,
     * en degradación, títulos locales aún no seguidos).
     */
    public function loadCandidates(bool $advancePage = false): void
    {
        if ($advancePage) {
            $reloadKey = 'burst-reload:' . (Auth::id() ?? (request()->ip() ?? 'guest'));

            if (RateLimiter::tooManyAttempts($reloadKey, self::MAX_RELOADS_PER_MINUTE)) {
                $seconds = RateLimiter::availableIn($reloadKey);
                $this->dispatch('toast', message: "Demasiadas recargas del mazo. Espera {$seconds} s.", type: 'error');

                return;
            }

            RateLimiter::hit($reloadKey, 60);
            $this->page++;
        }

        $this->index = 0;
        $candidates = app(TrackingService::class)->burstCandidates(Auth::user(), 20, $this->page);

        // Si en la página avanzada no hubo resultados, reinicia desde página 1.
        if ($candidates === [] && $this->page > 1) {
            $this->page = 1;
            $candidates = app(TrackingService::class)->burstCandidates(Auth::user(), 20, 1);
        }

        $this->candidates = array_map(
            static fn (CatalogSearchResult $result): array => $result->toArray(),
            $candidates,
        );
    }

    /**
     * Aplica la decisión de calibración sobre el candidato actual.
     */
    public function decide(string $decision): void
    {
        $decideKey = 'burst-decide:' . (Auth::id() ?? (request()->ip() ?? 'guest'));

        if (RateLimiter::tooManyAttempts($decideKey, self::MAX_DECISIONS_PER_MINUTE)) {
            $seconds = RateLimiter::availableIn($decideKey);
            $this->dispatch('toast', message: "Demasiadas acciones rápidas. Espera {$seconds} s.", type: 'error');

            return;
        }

        RateLimiter::hit($decideKey, 60);

        $candidate = $this->candidates[$this->index] ?? null;

        if ($candidate === null) {
            return;
        }

        $burstDecision = BurstDecision::tryFrom($decision);

        if ($burstDecision === null) {
            return;
        }

        $item = $this->storeCandidate($candidate);
        app(TrackingService::class)->applyBurstDecision(Auth::user(), $item, $burstDecision);

        $this->index++;

        $this->dispatch('toast', message: $candidate['title'] . ': ' . $burstDecision->label(), type: 'success');
    }

    public function render(): View
    {
        return view('livewire.burst.burst-mode', [
            'current' => $this->candidates[$this->index] ?? null,
            'total' => count($this->candidates),
            'remaining' => max(0, count($this->candidates) - $this->index),
            'decisions' => BurstDecision::cases(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $candidate
     */
    private function storeCandidate(array $candidate): MediaItem
    {
        return app(CatalogSyncService::class)
            ->storeFromSearchResult(CatalogSearchResult::fromArray($candidate));
    }
}
