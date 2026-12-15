<?php

declare(strict_types=1);

namespace App\Actions\Tracking;

use App\Enums\CustomListType;
use App\Enums\TrackingStatus;
use App\Models\CustomList;
use App\Models\CustomListCollaborator;
use App\Models\MediaItem;
use App\Models\User;
use App\Models\UserMediaTracking;
use App\Models\UserNotification;
use App\Services\Lists\CoopProgressService;
use Illuminate\Database\Eloquent\Builder;

/**
 * Notificador de progreso Co-op:
 *
 * En listas compartidas, cada participante conserva su propio seguimiento y
 * calificación independiente (no se sobrescribe el progreso ajeno). Cuando un
 * integrante actualiza un título perteneciente a una lista compartida activa,
 * se envía una notificación a la campana del resto de participantes.
 */
final class PropagateCoopProgressAction
{
    public function __construct(
        private readonly CoopProgressService $coopProgress,
    ) {
    }

    /**
     * @return int Número de notificaciones enviadas a otros participantes.
     */
    public function execute(User $sourceUser, MediaItem $mediaItem, UserMediaTracking $sourceTracking): int
    {
        $lists = CustomList::query()
            ->where('type', CustomListType::Coop)
            ->whereHas('acceptedCollaboratorRecords')
            ->whereHas('items', function (Builder $query) use ($mediaItem): void {
                $query->where('media_item_id', $mediaItem->id);
            })
            ->where(function (Builder $query) use ($sourceUser): void {
                $query->where('user_id', $sourceUser->id)
                    ->orWhereHas('collaboratorRecords', function (Builder $collaborator) use ($sourceUser): void {
                        $collaborator->where('user_id', $sourceUser->id)
                            ->where('status', CustomListCollaborator::STATUS_ACCEPTED);
                    });
            })
            ->with(['owner', 'acceptedCollaboratorRecords.user'])
            ->get();

        if ($lists->isEmpty()) {
            return 0;
        }

        $actorName = explode(' ', $sourceUser->name)[0];
        $actionText = $this->describeUpdate($mediaItem, $sourceTracking);
        $sent = 0;

        foreach ($lists as $list) {
            $sent += $this->coopProgress->notifyOtherParticipants(
                list: $list,
                actor: $sourceUser,
                type: UserNotification::TYPE_COOP_PROGRESS,
                title: "Actualización en «{$list->name}»",
                body: "{$actorName} {$actionText} «{$mediaItem->title}».",
                mediaItemId: $mediaItem->id,
            );
        }

        return $sent;
    }

    private function describeUpdate(MediaItem $mediaItem, UserMediaTracking $tracking): string
    {
        if ($mediaItem->type->isTv() && $tracking->current_episode > 0) {
            $code = sprintf('S%02dE%02d', $tracking->current_season, $tracking->current_episode);

            return $tracking->status->isFinished()
                ? "completó ({$code})"
                : "avanzó hasta {$code} en";
        }

        return match ($tracking->status) {
            TrackingStatus::Completed, TrackingStatus::Completed100 => $mediaItem->type->isGame() ? 'marcó como jugado' : 'marcó como vista',
            TrackingStatus::InProgress => $mediaItem->type->isGame() ? 'está jugando' : 'empezó a ver',
            TrackingStatus::UpToDate => 'se puso al día con',
            TrackingStatus::Planned => 'añadió a pendientes',
            TrackingStatus::Paused => 'pausó',
            default => 'actualizó',
        };
    }
}
