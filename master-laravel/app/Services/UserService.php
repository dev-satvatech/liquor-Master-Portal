<?php

namespace App\Services;

use App\Enums\PortalRole;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UserService
{
    /**
     * @param  array{name: string, email: string, password: string, is_active?: bool}  $attributes
     */
    public function create(array $attributes, PortalRole $role): User
    {
        return DB::transaction(function () use ($attributes, $role): User {
            $user = User::create($attributes);
            $user->syncRoles($role);

            return $user;
        });
    }

    /**
     * An empty password keeps the current one.
     *
     * @param  array{name: string, email: string, password?: string|null, is_active: bool}  $attributes
     */
    public function update(User $user, array $attributes, PortalRole $role): User
    {
        if (blank($attributes['password'] ?? null)) {
            $attributes = Arr::except($attributes, 'password');
        }

        return DB::transaction(function () use ($user, $attributes, $role): User {
            $user->update($attributes);
            $user->syncRoles($role);

            return $user;
        });
    }
}
