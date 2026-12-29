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
 * No permission is given to Admin or Staff until the owner approves the
 * permission matrix (TODO.md 5.2). Super Admin passes every check through
 * Gate::before in AppServiceProvider.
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
    }
}
