<?php

declare(strict_types=1);

namespace App\Livewire\Notifications;

use App\Models\CustomList;
use App\Models\CustomListCollaborator;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Campana de notificaciones en el navbar:
 *  - Invitaciones pendientes a listas compartidas (Aceptar / Rechazar).
 *  - Avisos de actividad y progreso de otros integrantes en listas Co-op.
 */
final class NotificationBell extends Component
{
    #[On('notifications-updated')]
    #[On('tracking-updated')]
    public function refreshNotifications(): void
    {
        // Livewire re-renderiza la campana con las alertas frescas.
    }

    public function acceptInvitation(int $notificationId): void
    {
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        $notification = UserNotification::query()
            ->whereKey($notificationId)
            ->where('user_id', $user->id)
            ->where('type', UserNotification::TYPE_COOP_INVITATION)
            ->with('customList')
            ->first();

        if ($notification === null || $notification->customList === null) {
            $notification?->update(['read_at' => now()]);
            $this->dispatch('toast', message: 'La invitación ya no está disponible', type: 'error');

            return;
        }

        $list = $notification->customList;

        $collaborator = CustomListCollaborator::query()
            ->where('custom_list_id', $list->id)
            ->where('user_id', $user->id)
            ->where('status', CustomListCollaborator::STATUS_PENDING)
            ->first();

        if ($collaborator === null) {
            $notification->update(['read_at' => now()]);

            return;
        }

        DB::transaction(function () use ($collaborator, $notification, $list, $user): void {
            $collaborator->status = CustomListCollaborator::STATUS_ACCEPTED;
            $collaborator->responded_at = now();
            $collaborator->save();

            $notification->read_at = now();
            $notification->action_url = route('lists.show', $list->id);
            $notification->save();

            UserNotification::query()->create([
                'user_id' => $list->user_id,
                'actor_id' => $user->id,
                'custom_list_id' => $list->id,
                'type' => UserNotification::TYPE_COOP_ACCEPTED,
                'title' => 'Invitación aceptada',
                'body' => "{$user->name} aceptó unirse a la lista compartida «{$list->name}». ¡Ya está activa!",
                'action_url' => route('lists.show', $list->id),
            ]);
        });

        $this->dispatch('toast', message: "Te uniste a la lista compartida «{$list->name}»", type: 'success');
        $this->dispatch('notifications-updated');
        $this->dispatch('lists-updated');
    }

    public function declineInvitation(int $notificationId): void
    {
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        $notification = UserNotification::query()
            ->whereKey($notificationId)
            ->where('user_id', $user->id)
            ->where('type', UserNotification::TYPE_COOP_INVITATION)
            ->with('customList')
            ->first();

        if ($notification === null) {
            return;
        }

        $list = $notification->customList;

        DB::transaction(function () use ($notification, $list, $user): void {
            if ($list !== null) {
                $listName = $list->name;
                $ownerId = (int) $list->user_id;

                CustomListCollaborator::query()
                    ->where('custom_list_id', $list->id)
                    ->where('user_id', $user->id)
                    ->where('status', CustomListCollaborator::STATUS_PENDING)
                    ->delete();

                $hasRemainingCollaborators = $list->collaboratorRecords()->exists();

                if ($list->type->supportsProgressSync() && ! $hasRemainingCollaborators) {
                    // Si no fue aceptada y no quedan otros colaboradores, la lista compartida no se crea.
                    $notification->delete();
                    $list->delete();

                    UserNotification::query()->create([
                        'user_id' => $ownerId,
                        'actor_id' => $user->id,
                        'custom_list_id' => null,
                        'type' => UserNotification::TYPE_COOP_DECLINED,
                        'title' => 'Invitación rechazada',
                        'body' => "{$user->name} rechazó la invitación a «{$listName}», por lo que la lista compartida no se creó.",
                        'action_url' => route('lists.index'),
                    ]);

                    return;
                }

                UserNotification::query()->create([
                    'user_id' => $ownerId,
                    'actor_id' => $user->id,
                    'custom_list_id' => $list->id,
                    'type' => UserNotification::TYPE_COOP_DECLINED,
                    'title' => 'Invitación rechazada',
                    'body' => "{$user->name} rechazó la invitación a «{$listName}».",
                    'action_url' => route('lists.show', $list->id),
                ]);
            }

            $notification->read_at = now();
            $notification->save();
        });

        $this->dispatch('toast', message: 'Invitación rechazada', type: 'success');
        $this->dispatch('notifications-updated');
        $this->dispatch('lists-updated');
    }

    public function markAsRead(int $notificationId): void
    {
        UserNotification::query()
            ->whereKey($notificationId)
            ->where('user_id', Auth::id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $this->dispatch('notifications-updated');
    }

    public function markAllAsRead(): void
    {
        UserNotification::query()
            ->where('user_id', Auth::id())
            ->whereNull('read_at')
            ->where('type', '!=', UserNotification::TYPE_COOP_INVITATION)
            ->update(['read_at' => now()]);

        $this->dispatch('notifications-updated');
    }

    public function render(): View
    {
        $userId = Auth::id();

        $notifications = UserNotification::query()
            ->where('user_id', $userId)
            ->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END ASC')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        $pendingListIds = CustomListCollaborator::query()
            ->where('user_id', $userId)
            ->where('status', CustomListCollaborator::STATUS_PENDING)
            ->pluck('custom_list_id')
            ->map(static fn (int|string $id): int => (int) $id)
            ->flip()
            ->all();

        $unreadCount = UserNotification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();

        return view('livewire.notifications.notification-bell', [
            'notifications' => $notifications,
            'pendingListIds' => $pendingListIds,
            'unreadCount' => $unreadCount,
        ]);
    }
}
