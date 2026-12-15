<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Enums\TrackingStatus;
use App\Models\User;
use App\Models\UserMediaTracking;
use App\Services\Tracking\TrackingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Fila "Continuar viendo / jugando" del Dashboard.
 *
 * Acciones rápidas de 1 clic sin recargar (+1 Ep en series, ±% en juegos)
 * con Optimistic UI: Alpine pinta el avance al instante y Livewire reconcilia
 * con el estado real devuelto por el servidor.
 */
final class ContinueWatching extends Component
{
    private const int MAX_ITEMS = 24;

    /**
     * Livewire instancia los componentes fuera del contenedor: los servicios
     * se resuelven de forma perezosa con app().
     */
    private function trackingService(): TrackingService
    {
        return app(TrackingService::class);
    }

    /**
     * Relee el progreso real cuando cualquier otro componente lo cambia.
     */
    #[On('tracking-updated')]
    public function refreshList(): void
    {
        // Livewire re-renderiza la fila con el estado devuelto por el servidor.
    }

    /**
     * "+1 Ep": siguiente episodio emitido pendiente.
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
     * Abre el checklist de temporadas y episodios para una serie.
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
     * Ajuste rápido de progreso de un juego (+/- porcentaje).
     */
    public function bumpGameProgress(int $trackingId, float $delta): void
    {
        $tracking = $this->ownedTracking($trackingId);

        if ($tracking === null) {
            return;
        }

        $current = $tracking->progressValue();
        $target = max(0.0, min(100.0, $current + $delta));

        try {
            $this->trackingService()->updateGameProgress(
                $tracking->user,
                $tracking->mediaItem,
                progressPercent: $target,
            );
        } catch (InvalidArgumentException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $message = $target >= 100.0
            ? '¡Completado! Progreso al 100%'
            : 'Progreso actualizado al ' . number_format($target, 0, ',', '.') . '%';

        $this->dispatch('toast', message: $message, type: 'success');
        $this->dispatch('tracking-updated');
    }

    /**
     * Fijar el porcentaje de un juego desde el control deslizante.
     */
    public function setGameProgress(int $trackingId, float $percent): void
    {
        $tracking = $this->ownedTracking($trackingId);

        if ($tracking === null) {
            return;
        }

        try {
            $this->trackingService()->updateGameProgress(
                $tracking->user,
                $tracking->mediaItem,
                progressPercent: max(0.0, min(100.0, $percent)),
            );
        } catch (InvalidArgumentException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->dispatch('toast', message: 'Progreso actualizado', type: 'success');
        $this->dispatch('tracking-updated');
    }

    /**
     * Marca una película como vista desde la fila "Continuar".
     */
    public function complete(int $trackingId): void
    {
        $tracking = $this->ownedTracking($trackingId);

        if ($tracking === null) {
            return;
        }

        $this->trackingService()->changeStatus($tracking->user, $tracking->mediaItem, TrackingStatus::Completed);

        $this->dispatch('toast', message: 'Marcada como vista', type: 'success');
        $this->dispatch('tracking-updated');
    }

    public function render(): View
    {
        $user = auth()->user();

        $trackings = UserMediaTracking::query()
            ->forUser($user)
            ->continueWatching()
            ->with(['mediaItem'])
            ->limit(self::MAX_ITEMS)
            ->get();

        return view('livewire.dashboard.continue-watching', [
            'trackings' => $trackings,
            'nextEpisodes' => $this->nextEpisodeLabels($user, $trackings),
        ]);
    }

    /**
     * Etiqueta del siguiente episodio por ver para cada serie de la fila
     * resuelta en una sola consulta SQL (sin N+1).
     *
     * @param  Collection<int, UserMediaTracking>  $trackings
     * @return array<int, string>
     */
    private function nextEpisodeLabels(User $user, Collection $trackings): array
    {
        $tvTrackings = $trackings->filter(
            static fn (UserMediaTracking $tracking): bool => $tracking->mediaItem->type->isTv()
        );

        if ($tvTrackings->isEmpty()) {
            return [];
        }

        $mediaIds = $tvTrackings->pluck('media_item_id')->unique()->values()->all();

        $ranked = DB::table('episodes as e')
            ->leftJoin('user_episode_watches as w', function ($join) use ($user): void {
                $join->on('w.episode_id', '=', 'e.id')
                    ->where('w.user_id', '=', $user->id);
            })
            ->whereIn('e.media_item_id', $mediaIds)
            ->where('e.season_number', '>', 0)
            ->whereNull('w.id')
            ->select([
                'e.media_item_id',
                'e.season_number',
                'e.episode_number',
                'e.title',
                DB::raw('ROW_NUMBER() OVER (PARTITION BY e.media_item_id ORDER BY e.season_number ASC, e.episode_number ASC) AS rn'),
            ]);

        $nextByMedia = DB::query()
            ->fromSub($ranked, 'ranked_episodes')
            ->where('rn', 1)
            ->get()
            ->keyBy('media_item_id');

        $labels = [];

        foreach ($tvTrackings as $tracking) {
            $next = $nextByMedia->get($tracking->media_item_id);

            $labels[$tracking->id] = $next === null
                ? 'Sin episodios pendientes'
                : sprintf(
                    'Siguiente: S%02dE%02d · %s',
                    (int) $next->season_number,
                    (int) $next->episode_number,
                    $next->title ?: ('Episodio ' . (int) $next->episode_number),
                );
        }

        return $labels;
    }

    /**
     * Tracking del usuario autenticado o null si no le pertenece.
     */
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
}
