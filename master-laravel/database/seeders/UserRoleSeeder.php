<?php

namespace Database\Seeders;

use App\Enums\PortalRole;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The portal roles with their permissions, and sample users to try each role.
 *
 * Run it with "php artisan db:seed --class=UserRoleSeeder". It is not part of
 * DatabaseSeeder, and it does nothing in production. The new users share a random
 * password that is only shown in the terminal, so no known password is in the code.
 *
 * Safe to run again: it only adds users whose email is missing and never changes
 * the password, role or status of an existing one.
 */
class UserRoleSeeder extends Seeder
{
    /**
     * example.com is reserved for examples, so these addresses never reach a real person.
     *
     * @var array<string, array{name: string, role: PortalRole, is_active: bool}> email => details
     */
    public const USERS = [
        'superadmin@example.com' => ['name' => 'Sample Super Admin', 'role' => PortalRole::SuperAdmin, 'is_active' => true],
        'admin@example.com' => ['name' => 'Sample Admin', 'role' => PortalRole::Admin, 'is_active' => true],
        'staff@example.com' => ['name' => 'Sample Staff', 'role' => PortalRole::Staff, 'is_active' => true],
        'inactive@example.com' => ['name' => 'Sample Inactive Staff', 'role' => PortalRole::Staff, 'is_active' => false],
    ];

    public function run(UserService $users): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Sample users are not added in production.');

            return;
        }

        $this->call(RoleSeeder::class);

        $existing = User::whereIn('email', array_keys(self::USERS))->pluck('email')->all();
        $missing = array_diff_key(self::USERS, array_flip($existing));

        if ($missing === []) {
            $this->command?->info('All sample users exist already. Nothing was changed.');

            return;
        }

        // No symbols, because the console reads some of them as formatting.
        $password = Str::password(16, symbols: false);

        DB::transaction(function () use ($users, $missing, $password): void {
            foreach ($missing as $email => $user) {
                $users->create([
                    'name' => $user['name'],
                    'email' => $email,
                    'password' => $password,
                    'is_active' => $user['is_active'],
                ], $user['role']);
            }
        });

        $this->command?->table(['Email', 'Role', 'Status'], array_map(
            fn (string $email, array $user): array => [$email, $user['role']->value, $user['is_active'] ? 'Active' : 'Inactive'],
            array_keys($missing),
            $missing,
        ));
        $this->command?->info("Password for the users above, shown only now: {$password}");
    }
}
