<?php

namespace Tests\Feature\Portal;

use App\Enums\LoginResult;
use App\Enums\PortalPermission;
use App\Enums\PortalRole;
use App\Models\LoginLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->portal(PortalRole::SuperAdmin)->create(['name' => 'Sam Super', 'email' => 'sam@example.com']);
    }

    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::Staff])]
    public function test_other_roles_cannot_manage_users(PortalRole $role): void
    {
        $this->actingAs(User::factory()->portal($role)->create());
        $id = $this->superAdmin->id;

        $this->get('/portal')->assertOk()->assertDontSee('Users &amp; roles', false);
        $this->get('/portal/users')->assertForbidden();
        $this->get('/portal/users/sign-ins')->assertForbidden();
        $this->get('/portal/users/create')->assertForbidden();
        $this->post('/portal/users', $this->data())->assertForbidden();
        $this->get("/portal/users/{$id}/edit")->assertForbidden();
        $this->put("/portal/users/{$id}", $this->data())->assertForbidden();
    }

    public function test_super_admin_creates_a_user_who_can_sign_in(): void
    {
        $this->actingAs($this->superAdmin);
        $this->get('/portal')->assertSee(route('portal.users.index'));
        $this->get('/portal/users/create')->assertOk()->assertSee('Super Admin');

        $this->post('/portal/users', $this->data(['email' => 'New@Example.com']))->assertRedirect('/portal/users');
        $this->assertSame('Staff', User::firstWhere('email', 'new@example.com')->roleName());

        $this->post('/portal/logout');
        $this->post('/portal/login', ['email' => 'new@example.com', 'password' => 'a long password'])->assertRedirect('/portal');
    }

    public function test_user_data_is_validated(): void
    {
        $this->actingAs($this->superAdmin)->post('/portal/users', [
            'name' => '', 'email' => 'SAM@example.com', 'role' => 'Owner', 'is_active' => 'x', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['name', 'email', 'role', 'is_active', 'password']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_super_admin_edits_a_user_and_an_empty_password_keeps_the_old_one(): void
    {
        $user = User::factory()->portal()->create();
        $this->actingAs($this->superAdmin)->get("/portal/users/{$user->id}/edit")->assertOk()->assertSee($user->email);

        $data = ['name' => 'Changed', 'email' => $user->email, 'role' => 'Admin', 'is_active' => 0, 'password' => '', 'password_confirmation' => ''];
        $this->put("/portal/users/{$user->id}", $data)->assertRedirect('/portal/users');

        $user = $user->fresh();
        $this->assertSame(['Changed', 'Admin', false], [$user->name, $user->roleName(), $user->is_active]);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_super_admin_cannot_lock_themselves_out(): void
    {
        $url = "/portal/users/{$this->superAdmin->id}";
        $data = ['name' => 'Sam', 'email' => 'sam@example.com', 'role' => 'Super Admin', 'is_active' => 1];
        $this->actingAs($this->superAdmin);

        $this->put($url, ['role' => 'Staff'] + $data)->assertSessionHasErrors('role');
        $this->put($url, ['is_active' => 0] + $data)->assertSessionHasErrors('is_active');
        $this->put($url, $data)->assertSessionHasNoErrors();
        $this->assertTrue($this->superAdmin->fresh()->hasRole(PortalRole::SuperAdmin));
    }

    public function test_managing_users_without_being_super_admin_cannot_reach_super_admin(): void
    {
        $manager = User::factory()->portal(PortalRole::Admin)->create();
        Role::findByName('Admin')->givePermissionTo(PortalPermission::ManageUsers);
        $staff = User::factory()->portal()->create();
        $this->actingAs($manager);

        $this->get('/portal/users')->assertOk();
        $this->get("/portal/users/{$staff->id}/edit")->assertOk();
        $this->get("/portal/users/{$this->superAdmin->id}/edit")->assertForbidden();
        $this->put("/portal/users/{$this->superAdmin->id}", $this->data())->assertForbidden();
        $this->post('/portal/users', $this->data(['role' => 'Super Admin']))->assertSessionHasErrors('role');
        $this->put("/portal/users/{$staff->id}", $this->data(['role' => 'Super Admin']))->assertSessionHasErrors('role');
        $this->post('/portal/users', $this->data())->assertSessionHasNoErrors();
    }

    public function test_list_filters_and_sign_in_log(): void
    {
        User::factory()->portal()->inactive()->create(['name' => 'Ina Active', 'email' => 'ina@example.com']);
        User::factory()->portal(PortalRole::Admin)->create(['name' => 'Ada Min']);
        $this->actingAs($this->superAdmin);

        $this->get('/portal/users?status=inactive')->assertSee('Ina Active')->assertDontSee('Ada Min');
        $this->get('/portal/users?role=Admin')->assertSee('Ada Min')->assertDontSee('Ina Active');
        $this->get('/portal/users?q=ada')->assertSee('Ada Min')->assertDontSee('Ina Active');
        $this->get('/portal/users?q=nothing')->assertSee('No users found');

        $this->travelTo('2026-07-01 02:00:00');
        LoginLog::create(['email' => 'one@example.com', 'result' => LoginResult::Failed]);
        LoginLog::create(['email' => 'two@example.com', 'result' => LoginResult::Success]);

        // Stored in UTC, shown in the portal timezone.
        $this->get('/portal/users/sign-ins?result=failed')->assertSee('one@example.com')->assertSee('Jun 30, 2026 9:00 PM CDT')->assertDontSee('two@example.com');
        $this->get('/portal/users/sign-ins?q=two')->assertSee('two@example.com')->assertDontSee('one@example.com');
    }

    public function test_command_creates_a_super_admin(): void
    {
        $this->artisan('portal:create-super-admin')
            ->expectsQuestion('Name', 'First Admin')
            ->expectsQuestion('Email', 'First@Example.com')
            ->expectsQuestion('Password (at least 12 characters)', 'a long password')
            ->expectsQuestion('Repeat the password', 'a long password')
            ->assertSuccessful();

        $this->assertTrue(User::firstWhere('email', 'first@example.com')->hasRole(PortalRole::SuperAdmin));

        $this->artisan('portal:create-super-admin')
            ->expectsQuestion('Name', 'Again')
            ->expectsQuestion('Email', 'first@example.com')
            ->expectsQuestion('Password (at least 12 characters)', 'short')
            ->expectsQuestion('Repeat the password', 'short')
            ->assertFailed();
        $this->assertDatabaseMissing('users', ['name' => 'Again']);
    }

    public function test_seeding_twice_adds_no_users_and_gives_only_the_approved_permissions(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('roles', 3);
        $this->assertSame(['catalog.manage', 'clients.manage', 'settings.manage'], Role::findByName('Admin')->permissions->pluck('name')->all());
        $this->assertSame(['catalog.view'], Role::findByName('Staff')->permissions->pluck('name')->all());
        $this->assertDatabaseCount('role_has_permissions', 4);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function test_the_sign_in_logs_are_in_the_menu_below_users(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::SuperAdmin)->create());
        $active = fn (string $url): array => [
            str_contains($html = $this->get($url)->assertOk()->getContent(), 'href="'.route('portal.users.index').'" class="nav-link is-active"'),
            str_contains($html, 'href="'.route('portal.users.sign-ins').'" class="nav-link is-active"'),
        ];

        $this->get('/portal')->assertSeeInOrder(['nav-link__label">Users &amp; roles<', 'nav-link__label">Sign-in logs<', 'nav-link__label">Settings<'], false);
        $this->assertSame([true, false], $active('/portal/users'));
        $this->assertSame([true, false], $active('/portal/users/create'));
        $this->assertSame([false, true], $active('/portal/users/sign-ins'));

        $this->actingAs(User::factory()->portal(PortalRole::Admin)->create());
        $this->get('/portal')->assertOk()->assertDontSee('Sign-in logs');
    }

    private function data(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'New User', 'email' => 'new@example.com', 'role' => 'Staff', 'is_active' => 1,
            'password' => 'a long password', 'password_confirmation' => 'a long password',
        ];
    }
}
