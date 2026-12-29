<?php

namespace App\Policies;

use App\Enums\PortalPermission;
use App\Models\User;

/**
 * The log shows client websites and their IP addresses, so whoever manages the websites may see it.
 * Super Admins pass every check through Gate::before in AppServiceProvider.
 */
class ApiRequestLogPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PortalPermission::ManageClients);
    }
}
