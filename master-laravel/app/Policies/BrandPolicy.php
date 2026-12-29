<?php

namespace App\Policies;

use App\Enums\PortalPermission;
use App\Models\Brand;
use App\Models\User;

/**
 * Super Admins pass every check through Gate::before in AppServiceProvider.
 */
class BrandPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canAny([PortalPermission::ViewCatalog, PortalPermission::ManageCatalog]);
    }

    public function create(User $actor): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }

    public function update(User $actor, Brand $brand): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }

    /**
     * BrandService refuses to delete a brand that is in use.
     */
    public function delete(User $actor, Brand $brand): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }
}
