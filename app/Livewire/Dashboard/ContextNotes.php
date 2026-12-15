<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Enums\TrackingStatus;
use App\Models\UserMediaTracking;
use App\Services\Tracking\TrackingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Notas de Retorno (Pausa Inteligente): "Me quedé en el jefe del cap 4",
 * "Minuto 24:10"... Guardadas sobre títulos en curso, al día o en pausa.
 */
final class ContextNotes extends Component
{
    /** @var array<int, string> Borradores de nota por tracking. */
    public array $drafts = [];

    #[Validate('nullable|string|max:500')]
    public string $editingDraft = '';

    public ?int $editingId = null;

    /**
     * Livewire instancia los componentes fuera del contenedor: los servicios
     * se resuelven de forma perezosa con app().
     */
    private function trackingService(): TrackingService
    {
        return app(TrackingService::class);
    }

    /**
     * Abre el editor inline de una nota.
     */
    public function edit(int $trackingId): void
    {
        $tracking = $this->ownedTracking($trackingId);

        if ($tracking === null) {
            return;
        }

        $this->editingId = $trackingId;
        $this->editingDraft = (string) $tracking->context_note;
    }

    /**
     * Guarda la nota editada (o la elimina si queda vacía).
     */
    public function save(): void
    {
        if ($this->editingId === null) {
            return;
        }

        $this->validate();

        $tracking = $this->ownedTracking($this->editingId);

        if ($tracking === null) {
            return;
        }

        try {
            $this->trackingService()->saveContextNote(
                $tracking->user,
                $tracking->mediaItem,
                $this->editingDraft === '' ? null : $this->editingDraft,
            );
        } catch (InvalidArgumentException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->editingId = null;
        $this->editingDraft = '';

        $this->dispatch('toast', message: 'Nota de retorno guardada', type: 'success');
        $this->dispatch('tracking-updated');
    }

    /**
     * Elimina la nota sin pasar por el editor.
     */
    public function clear(int $trackingId): void
    {
        $tracking = $this->ownedTracking($trackingId);

        if ($tracking === null) {
            return;
        }

        try {
            $this->trackingService()->saveContextNote($tracking->user, $tracking->mediaItem, null);
        } catch (InvalidArgumentException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->dispatch('toast', message: 'Nota eliminada', type: 'success');
        $this->dispatch('tracking-updated');
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->editingDraft = '';
        $this->resetValidation();
    }

    /**
     * Relee las notas cuando cualquier otro componente cambia el seguimiento.
     */
    #[On('tracking-updated')]
    public function refreshNotes(): void
    {
        // Livewire re-renderiza la lista con el estado devuelto por el servidor.
    }

    public function render(): View
    {
        $user = auth()->user();

        /** @var Collection<int, UserMediaTracking> $trackings */
        $trackings = UserMediaTracking::query()
            ->forUser($user)
            ->withStatus(
                TrackingStatus::InProgress,
                TrackingStatus::UpToDate,
                TrackingStatus::Paused,
            )
            ->with('mediaItem')
            ->orderByDesc('last_interacted_at')
            ->get();

        return view('livewire.dashboard.context-notes', [
            'trackings' => $trackings,
        ]);
    }

    private function ownedTracking(int $trackingId): ?UserMediaTracking
    {
        return UserMediaTracking::query()
            ->whereKey($trackingId)
            ->where('user_id', auth()->id())
            ->with('mediaItem')
            ->first();
    }
}
