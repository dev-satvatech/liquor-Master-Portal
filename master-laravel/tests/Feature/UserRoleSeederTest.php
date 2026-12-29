<?php

namespace Tests\Feature;

use App\Enums\PortalPermission;
use App\Enums\PortalRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserRoleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_a_user_for_each_role_with_the_approved_permissions(): void
    {
        $this->seed(UserRoleSeeder::class);

        $allowed = [
            'superadmin@example.com' => PortalPermission::cases(),
            'admin@example.com' => [PortalPermission::ManageCatalog, PortalPermission::ManageClients, PortalPermission::ManageSettings],
            'staff@example.com' => [PortalPermission::ViewCatalog],
        ];

        $this->assertDatabaseCount('users', 4);

        foreach ($allowed as $email => $permissions) {
            $user = User::firstWhere('email', $email);
            $this->assertTrue($user->canAccessPortal(), $email);
            $this->assertCount(1, $user->roles);

            foreach (PortalPermission::cases() as $permission) {
                $this->assertSame(in_array($permission, $permissions, true), $user->can($permission), "{$email}: {$permission->value}");
            }
        }

        $this->assertFalse(User::firstWhere('email', 'inactive@example.com')->canAccessPortal());
    }

    public function test_the_shown_password_signs_in_and_changes_with_each_database(): void
    {
        $password = $this->shownPassword();

        $this->post('/portal/login', ['email' => 'admin@example.com', 'password' => $password])->assertRedirect('/portal');
        $this->assertAuthenticatedAs(User::firstWhere('email', 'admin@example.com'));

        User::query()->delete();
        $this->assertNotSame($password, $this->shownPassword());
    }

    public function test_running_it_again_adds_no_duplicates_and_keeps_changes(): void
    {
        $this->seed(UserRoleSeeder::class);
        $staff = User::firstWhere('email', 'staff@example.com');
        $staff->update(['name' => 'Dana', 'password' => 'my-own-password', 'is_active' => false]);
        $staff->syncRoles(PortalRole::Admin);
        User::firstWhere('email', 'admin@example.com')->delete();
        $before = $staff->fresh()->getAttributes();
        $tables = ['roles', 'permissions', 'role_has_permissions', 'model_has_roles'];
        $counts = fn (): array => array_map(fn (string $table): int => DB::table($table)->count(), $tables);

        $this->seed(UserRoleSeeder::class);
        $afterSecond = $counts();
        $this->artisan('db:seed', ['--class' => 'UserRoleSeeder'])
            ->expectsOutputToContain('Nothing was changed.')
            ->assertSuccessful();

        $this->assertSame([3, count(PortalPermission::cases()), 4, 4], $afterSecond);
        $this->assertSame($afterSecond, $counts());
        $this->assertDatabaseCount('users', 4);
        $this->assertSame($before, $staff->fresh()->getAttributes());
        $this->assertSame(PortalRole::Admin->value, $staff->fresh()->roleName());
    }

    public function test_sample_users_are_not_part_of_the_normal_seeding(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_it_adds_nothing_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--class' => 'UserRoleSeeder', '--force' => true])
            ->expectsOutputToContain('Sample users are not added in production.')
            ->assertSuccessful();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('roles', 0);
    }

    private function shownPassword(): string
    {
        Artisan::call('db:seed', ['--class' => 'UserRoleSeeder']);
        $this->assertSame(1, preg_match('/shown only now: (\S{16})\s/', Artisan::output(), $match));

        return $match[1];
    }
}
