<?php

namespace App\Policies;

use App\Enums\PortalPermission;
use App\Enums\PortalRole;
use App\Models\User;

/**
 * Super Admins pass every check through Gate::before in AppServiceProvider.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PortalPermission::ManageUsers);
    }

    public function create(User $actor): bool
    {
        return $actor->can(PortalPermission::ManageUsers);
    }

    /**
     * Someone who manages users but is not a Super Admin must not take over a Super Admin account.
     */
    public function update(User $actor, User $user): bool
    {
        return $actor->can(PortalPermission::ManageUsers) && ! $user->hasRole(PortalRole::SuperAdmin);
    }
}
