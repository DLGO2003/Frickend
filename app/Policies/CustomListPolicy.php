<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\CollaboratorRole;
use App\Models\CustomList;
use App\Models\CustomListCollaborator;
use App\Models\User;

/**
 * Política de autorización para listas personalizadas, sagas y listas Co-op.
 * Los colaboradores solo obtienen acceso una vez aceptada la invitación.
 */
final class CustomListPolicy
{
    public function view(User $user, CustomList $list): bool
    {
        if ($list->user_id === $user->id || $list->is_public) {
            return true;
        }

        return $list->collaboratorRecords()
            ->where('user_id', $user->id)
            ->where('status', CustomListCollaborator::STATUS_ACCEPTED)
            ->exists();
    }

    public function update(User $user, CustomList $list): bool
    {
        if ($list->user_id === $user->id) {
            return true;
        }

        return $list->collaboratorRecords()
            ->where('user_id', $user->id)
            ->where('status', CustomListCollaborator::STATUS_ACCEPTED)
            ->where('role', CollaboratorRole::Editor->value)
            ->exists();
    }

    public function delete(User $user, CustomList $list): bool
    {
        return $list->user_id === $user->id;
    }
}
