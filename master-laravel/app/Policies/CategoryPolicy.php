<?php

namespace App\Policies;

use App\Enums\PortalPermission;
use App\Models\Category;
use App\Models\User;

/**
 * Super Admins pass every check through Gate::before in AppServiceProvider.
 */
class CategoryPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canAny([PortalPermission::ViewCatalog, PortalPermission::ManageCatalog]);
    }

    public function create(User $actor): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }

    public function update(User $actor, Category $category): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }

    /**
     * CategoryService refuses to delete a category that is in use.
     */
    public function delete(User $actor, Category $category): bool
    {
        return $actor->can(PortalPermission::ManageCatalog);
    }
}
