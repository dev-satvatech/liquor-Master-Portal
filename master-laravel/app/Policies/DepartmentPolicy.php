<?php

namespace App\Policies;

use App\Enums\PortalPermission;
use App\Models\Department;
use App\Models\User;

/**
 * Super Admins pass every check through Gate::before in AppServiceProvider.
 */
class DepartmentPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canAny([PortalPermission::ViewCatalog, PortalPermission::ManageCatalog]);
    }

    public function create(User $actor): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }

    public function update(User $actor, Department $department): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }

    /**
     * DepartmentService refuses to delete a department that is in use.
     */
    public function delete(User $actor, Department $department): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }
}
