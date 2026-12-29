<?php

namespace Database\Seeders;

use App\Enums\PortalPermission;
use App\Enums\PortalRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Creates the portal roles and permissions. Safe to run again.
 *
 * Only permissions approved by the owner are given to Admin and Staff
 * (TODO.md 5.2). Super Admin passes every check through Gate::before in
 * AppServiceProvider.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PortalPermission::cases() as $permission) {
            Permission::findOrCreate($permission->value, 'web');
        }

        foreach (PortalRole::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }

        Role::findByName(PortalRole::Admin->value, 'web')->givePermissionTo([PortalPermission::ManageCatalog, PortalPermission::ManageClients, PortalPermission::ManageSettings]);
        Role::findByName(PortalRole::Staff->value, 'web')->givePermissionTo(PortalPermission::ViewCatalog);
    }
}
