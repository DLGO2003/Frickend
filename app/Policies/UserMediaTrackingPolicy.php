<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\UserMediaTracking;

/**
 * Política de aislamiento estricto para los registros de seguimiento personal.
 */
final class UserMediaTrackingPolicy
{
    public function view(User $user, UserMediaTracking $tracking): bool
    {
        return $tracking->user_id === $user->id;
    }

    public function update(User $user, UserMediaTracking $tracking): bool
    {
        return $tracking->user_id === $user->id;
    }

    public function delete(User $user, UserMediaTracking $tracking): bool
    {
        return $tracking->user_id === $user->id;
    }
}
