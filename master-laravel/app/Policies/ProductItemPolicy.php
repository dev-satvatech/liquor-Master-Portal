<?php

namespace App\Policies;

use App\Enums\PortalPermission;
use App\Models\ProductItem;
use App\Models\User;

/**
 * Super Admins pass every check through Gate::before in AppServiceProvider.
 */
class ProductItemPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canAny([PortalPermission::ViewCatalog, PortalPermission::ManageCatalog]);
    }

    public function create(User $actor): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }

    public function update(User $actor, ProductItem $item): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }

    public function delete(User $actor, ProductItem $item): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }
}
