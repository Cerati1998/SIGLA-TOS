<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Certification;
use App\Models\User;

class CertificationPolicy
{
    /**
     * Determine whether the user can see the certification: all of them with the permission to see those of every
     * inspector, or else only the ones the user started (H24, criterion 6).
     */
    public function view(User $user, Certification $certification): bool
    {
        if ($user->can(Permission::CertificationsViewAll->value)) {
            return true;
        }

        return $user->can(Permission::CertificationsView->value) && $certification->certified_by === $user->id;
    }

    /**
     * Determine whether the user can see the photos of the certification: who can see it, and who inspects, because the
     * inspection shows the photos it takes (H24, criterion 12).
     */
    public function viewPhotos(User $user, Certification $certification): bool
    {
        return $user->can(Permission::CertificationsInspect->value) || $this->view($user, $certification);
    }
}
