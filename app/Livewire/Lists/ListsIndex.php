<?php

declare(strict_types=1);

namespace App\Livewire\Lists;

use App\Enums\CustomListType;
use App\Models\CustomList;
use App\Models\CustomListCollaborator;
use App\Models\User;
use App\Services\Lists\CoopProgressService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Índice de Listas: listas estándar, sagas cronológicas y listas compartidas (Co-op)
 * con confirmación por invitación en la campana de notificaciones.
 */
final class ListsIndex extends Component
{
    use WithPagination;

    public int $perPage = 9;

    public string $name = '';

    public string $type = 'standard';

    public string $collaboratorEmail = '';

    #[On('lists-updated')]
    public function refreshLists(): void
    {
        // Re-renderiza al aceptar o rechazar invitaciones desde la campana.
    }

    public function create(): void
    {
        $isCoop = $this->type === CustomListType::Coop->value;

        $rules = [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('custom_lists', 'name')->where('user_id', Auth::id()),
            ],
            'type' => ['required', Rule::enum(CustomListType::class)],
        ];

        if ($isCoop) {
            $rules['collaboratorEmail'] = [
                'required',
                'email',
                'max:255',
                Rule::exists('users', 'email'),
            ];
        }

        $this->validate($rules, [
            'collaboratorEmail.required' => 'Indica el correo del colaborador para crear una lista compartida.',
            'collaboratorEmail.exists' => 'No existe ninguna cuenta registrada con ese correo.',
        ]);

        if ($isCoop) {
            $email = mb_strtolower(trim($this->collaboratorEmail));
            $invitee = User::query()->where('email', $email)->first();

            if ($invitee === null || $invitee->id === Auth::id()) {
                $this->addError('collaboratorEmail', 'Debes invitar a otro usuario diferente a tu propia cuenta.');

                return;
            }

            DB::transaction(function () use ($invitee): void {
                $list = CustomList::query()->create([
                    'user_id' => Auth::id(),
                    'name' => trim($this->name),
                    'type' => CustomListType::Coop,
                    'sync_progress' => true,
                ]);

                app(CoopProgressService::class)->inviteCollaborator($list, Auth::user(), $invitee);
            });

            $this->reset('name', 'type', 'collaboratorEmail');
            $this->resetValidation();

            $this->dispatch(
                'toast',
                message: "Invitación enviada a {$invitee->name}. La lista compartida se activará cuando acepte.",
                type: 'success',
            );

            return;
        }

        CustomList::query()->create([
            'user_id' => Auth::id(),
            'name' => trim($this->name),
            'type' => CustomListType::from($this->type),
            'sync_progress' => false,
        ]);

        $this->reset('name', 'type', 'collaboratorEmail');
        $this->resetValidation();

        $this->dispatch('toast', message: 'Lista creada', type: 'success');
    }

    public function delete(int $listId): void
    {
        $list = CustomList::query()
            ->whereKey($listId)
            ->where('user_id', Auth::id())
            ->first();

        if ($list === null) {
            return;
        }

        $list->delete();

        $this->dispatch('toast', message: 'Lista eliminada', type: 'success');
    }

    public function render(): View
    {
        $lists = CustomList::query()
            ->visibleTo(Auth::user())
            ->with(['owner', 'collaboratorRecords'])
            ->withCount('items')
            ->orderBy('name')
            ->paginate($this->perPage);

        return view('livewire.lists.lists-index', [
            'lists' => $lists,
            'types' => CustomListType::cases(),
            'acceptedStatus' => CustomListCollaborator::STATUS_ACCEPTED,
        ]);
    }
}
