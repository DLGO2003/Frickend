<?php

declare(strict_types=1);

namespace App\Livewire\Lists;

use App\Enums\CollaboratorRole;
use App\Models\CustomList;
use App\Models\CustomListCollaborator;
use App\Models\CustomListItem;
use App\Models\MediaItem;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Lists\CoopProgressService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Detalle de Lista / Saga Cronológica (Fase 5).
 *
 *  - Sagas: orden manual (position) con reordenación ↑↓.
 *  - Co-op: colaboradores y propagación de progreso (sync_progress).
 *  - Permisos: propietario o colaborador con rol editor pueden modificar.
 */
#[Title('Lista')]
final class ListsDetail extends Component
{
    public CustomList $list;

    public int $newItemId = 0;

    public string $collaboratorEmail = '';

    #[On('tracking-updated')]
    #[On('lists-updated')]
    public function refreshDetail(): void
    {
        $this->list->refresh();
    }

    public function mount(CustomList $list): void
    {
        abort_unless(Gate::allows('view', $list), 404);

        $this->list = $list;
    }

    public function addItem(): void
    {
        if (! $this->canEdit()) {
            $this->deny();

            return;
        }

        $this->validate([
            'newItemId' => ['required', 'integer', 'exists:media_items,id'],
        ]);

        if ($this->list->items()->where('media_item_id', $this->newItemId)->exists()) {
            $this->dispatch('toast', message: 'Ese título ya está en la lista', type: 'error');

            return;
        }

        $added = $this->list->items()->create([
            'media_item_id' => $this->newItemId,
            'position' => (int) $this->list->items()->max('position') + 10,
            'added_by' => Auth::id(),
        ]);

        if ($this->list->type->supportsProgressSync()) {
            $mediaTitle = MediaItem::query()->whereKey($this->newItemId)->value('title') ?? 'un título';
            $actorName = explode(' ', Auth::user()->name)[0];

            app(CoopProgressService::class)->notifyOtherParticipants(
                list: $this->list,
                actor: Auth::user(),
                type: UserNotification::TYPE_COOP_LIST_UPDATED,
                title: "Cambios en «{$this->list->name}»",
                body: "{$actorName} añadió «{$mediaTitle}» a la lista compartida.",
                mediaItemId: $added->media_item_id,
            );
        }

        $this->newItemId = 0;
        $this->resetValidation();

        $this->dispatch('toast', message: 'Título añadido a la lista', type: 'success');
    }

    public function removeItem(int $itemId): void
    {
        if (! $this->canEdit()) {
            $this->deny();

            return;
        }

        $item = CustomListItem::query()
            ->whereKey($itemId)
            ->where('custom_list_id', $this->list->id)
            ->with('mediaItem')
            ->first();

        if ($item === null) {
            return;
        }

        $mediaTitle = $item->mediaItem?->title ?? 'un título';
        $mediaItemId = $item->media_item_id;
        $item->delete();

        if ($this->list->type->supportsProgressSync()) {
            $actorName = explode(' ', Auth::user()->name)[0];

            app(CoopProgressService::class)->notifyOtherParticipants(
                list: $this->list,
                actor: Auth::user(),
                type: UserNotification::TYPE_COOP_LIST_UPDATED,
                title: "Cambios en «{$this->list->name}»",
                body: "{$actorName} quitó «{$mediaTitle}» de la lista compartida.",
                mediaItemId: $mediaItemId,
            );
        }

        $this->dispatch('toast', message: 'Título eliminado de la lista', type: 'success');
    }

    /**
     * Sube un puesto en el orden cronológico de la saga.
     */
    public function moveUp(int $itemId): void
    {
        $this->move($itemId, -1);
    }

    /**
     * Baja un puesto en el orden cronológico de la saga.
     */
    public function moveDown(int $itemId): void
    {
        $this->move($itemId, 1);
    }

    public function addCollaborator(): void
    {
        if (! $this->canEdit()) {
            $this->deny();

            return;
        }

        $this->validate([
            'collaboratorEmail' => ['required', 'email', 'max:255', Rule::exists('users', 'email')],
        ]);

        $user = User::query()->where('email', $this->collaboratorEmail)->firstOrFail();

        if ($user->id === $this->list->user_id
            || $this->list->collaboratorRecords()->where('user_id', $user->id)->exists()
        ) {
            $this->dispatch('toast', message: 'Ese usuario ya participa en la lista', type: 'error');

            return;
        }

        if ($this->list->type->supportsProgressSync()) {
            app(CoopProgressService::class)->inviteCollaborator(
                $this->list,
                Auth::user(),
                $user,
                CollaboratorRole::Editor,
            );
            $toast = "Invitación enviada a {$user->name}";
        } else {
            $this->list->collaboratorRecords()->create([
                'user_id' => $user->id,
                'role' => CollaboratorRole::Editor,
                'status' => CustomListCollaborator::STATUS_ACCEPTED,
                'invited_by' => Auth::id(),
                'responded_at' => now(),
            ]);
            $toast = 'Colaborador añadido';
        }

        $this->collaboratorEmail = '';
        $this->resetValidation();

        $this->dispatch('toast', message: $toast, type: 'success');
    }

    public function removeCollaborator(int $userId): void
    {
        if (! $this->canEdit()) {
            $this->deny();

            return;
        }

        $this->list->collaboratorRecords()->where('user_id', $userId)->delete();

        $this->dispatch('toast', message: 'Colaborador eliminado', type: 'success');
    }

    /**
     * Activa/desactiva la propagación de progreso (solo listas co-op).
     */
    public function toggleSync(): void
    {
        if (! $this->canEdit()) {
            $this->deny();

            return;
        }

        if (! $this->list->type->supportsProgressSync()) {
            $this->dispatch('toast', message: 'Solo las listas co-op sincronizan progreso', type: 'error');

            return;
        }

        $this->list->sync_progress = ! $this->list->sync_progress;
        $this->list->save();

        $this->dispatch('toast', message: $this->list->sync_progress
            ? 'Progreso sincronizado entre participantes'
            : 'Sincronización de progreso desactivada', type: 'success');
    }

    public function deleteList(): void
    {
        if (! Gate::allows('delete', $this->list)) {
            $this->deny();

            return;
        }

        $name = $this->list->name;
        $this->list->delete();

        $this->dispatch('toast', message: "Lista \"{$name}\" eliminada", type: 'success');
        $this->redirectRoute('lists.index');
    }

    public function render(): View
    {
        $this->list->load(['items.mediaItem', 'collaboratorRecords.user', 'owner']);

        $available = MediaItem::query()
            ->whereIn('id', Auth::user()->trackings()->select('media_item_id'))
            ->whereNotIn('id', $this->list->items()->select('media_item_id'))
            ->orderBy('title')
            ->get(['id', 'title', 'type']);

        $coopSummary = $this->list->type->supportsProgressSync()
            ? app(CoopProgressService::class)->summarizeList($this->list)
            : [];

        return view('livewire.lists.lists-detail', [
            'available' => $available,
            'canEdit' => $this->canEdit(),
            'isOwner' => $this->list->user_id === Auth::id(),
            'coopSummary' => $coopSummary,
            'isPendingActivation' => $this->list->isPendingActivation(),
        ]);
    }

    /**
     * Intercambia la posición del ítem con su vecino (orden de saga o lista compartida).
     */
    private function move(int $itemId, int $direction): void
    {
        if (! $this->canEdit()) {
            $this->deny();

            return;
        }

        $item = CustomListItem::query()
            ->whereKey($itemId)
            ->where('custom_list_id', $this->list->id)
            ->with('mediaItem')
            ->first();

        if ($item === null) {
            return;
        }

        $neighbor = CustomListItem::query()
            ->where('custom_list_id', $this->list->id)
            ->where('position', $direction < 0 ? '<' : '>', $item->position)
            ->orderBy('position', $direction < 0 ? 'desc' : 'asc')
            ->orderBy('id')
            ->first();

        if ($neighbor === null) {
            return;
        }

        DB::transaction(function () use ($item, $neighbor): void {
            $position = $item->position;
            $item->position = $neighbor->position;
            $neighbor->position = $position;
            $item->save();
            $neighbor->save();
        });

        if ($this->list->type->supportsProgressSync()) {
            $actorName = explode(' ', Auth::user()->name)[0];
            $mediaTitle = $item->mediaItem?->title ?? 'un título';

            app(CoopProgressService::class)->notifyOtherParticipants(
                list: $this->list,
                actor: Auth::user(),
                type: UserNotification::TYPE_COOP_LIST_UPDATED,
                title: "Orden actualizado en «{$this->list->name}»",
                body: "{$actorName} cambió el orden de «{$mediaTitle}» en la lista compartida.",
                mediaItemId: $item->media_item_id,
            );
        }
    }

    private function canEdit(): bool
    {
        return Gate::allows('update', $this->list);
    }

    private function deny(): void
    {
        $this->dispatch('toast', message: 'No tienes permisos para modificar esta lista', type: 'error');
    }
}
