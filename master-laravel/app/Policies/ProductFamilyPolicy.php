<?php

namespace App\Policies;

use App\Enums\PortalPermission;
use App\Models\ProductFamily;
use App\Models\User;

/**
 * Super Admins pass every check through Gate::before in AppServiceProvider.
 */
class ProductFamilyPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canAny([PortalPermission::ViewCatalog, PortalPermission::ManageCatalog]);
    }

    public function create(User $actor): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }

    public function update(User $actor, ProductFamily $family): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }

    /**
     * ProductFamilyService refuses to delete a product family that has items.
     */
    public function delete(User $actor, ProductFamily $family): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }
}
