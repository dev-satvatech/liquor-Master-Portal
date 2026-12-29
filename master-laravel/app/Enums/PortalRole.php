<?php

namespace App\Enums;

use App\Models\User;

enum PortalRole: string
{
    case SuperAdmin = 'Super Admin';
    case Admin = 'Admin';
    case Staff = 'Staff';

    /**
     * Roles the given user may hand out. Only a Super Admin can create another one.
     *
     * @return array<string, string>
     */
    public static function assignableBy(User $user): array
    {
        $roles = array_column(self::cases(), 'value', 'value');

        if (! $user->hasRole(self::SuperAdmin)) {
            unset($roles[self::SuperAdmin->value]);
        }

        return $roles;
    }
}
