<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Checkpoint;
use App\Models\User;

class CheckpointPolicy
{
    /**
     * Determine whether the user can see the checkpoint: all of them with the permission to see those of every
     * inspector, or else only the ones the user worked on (H24, criterion 6).
     */
    public function view(User $user, Checkpoint $checkpoint): bool
    {
        if ($user->can(Permission::CheckpointsViewAll->value)) {
            return true;
        }

        return $user->can(Permission::CheckpointsView->value)
            && Checkpoint::query()->whereKey($checkpoint->id)->workedOnBy($user->id)->exists();
    }

    /**
     * Determine whether the user can see the photos of the checkpoint: who can see it, and who records checkpoints,
     * because the record shows the photos it takes (H24, criterion 12).
     */
    public function viewPhotos(User $user, Checkpoint $checkpoint): bool
    {
        return $user->can(Permission::CheckpointsRecord->value) || $this->view($user, $checkpoint);
    }
}
