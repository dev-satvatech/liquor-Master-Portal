<?php

namespace Tests\Feature\Portal;

use App\Enums\PortalRole;
use App\Models\Category;
use App\Models\Department;
use App\Models\ProductFamily;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DepartmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/portal/departments')->assertRedirect('/portal/login');
        $this->post('/portal/departments', $this->data())->assertRedirect('/portal/login');
        $this->assertDatabaseCount('departments', 0);
    }

    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::Staff])]
    public function test_roles_without_catalog_permissions_have_no_access(PortalRole $role): void
    {
        $department = Department::factory()->create();
        $this->actingAs(User::factory()->portal($role)->create());
        Role::findByName($role->value)->syncPermissions([]);

        $this->get('/portal')->assertDontSee('Departments');
        $this->get('/portal/departments')->assertForbidden();
        $this->assertChangesAreForbidden($department);
    }

    public function test_staff_can_view_but_not_change(): void
    {
        $department = Department::factory()->create();
        $this->actingAs(User::factory()->portal()->create());

        $this->get('/portal')->assertSee(route('portal.departments.index'));
        $this->get('/portal/departments')->assertOk()
            ->assertSee($department->department_name)
            ->assertDontSee('Add department')
            ->assertDontSee(route('portal.departments.edit', $department));
        $this->assertChangesAreForbidden($department);
    }

    public function test_admin_can_do_every_action(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::Admin)->create());

        $this->get('/portal/departments')->assertOk()->assertSee('Add department');
        $this->get('/portal/departments/create')->assertOk();
        $this->post('/portal/departments', $this->data())->assertRedirect('/portal/departments');

        $department = Department::sole();
        $this->get("/portal/departments/{$department->department_id}/edit")->assertOk()->assertSee('Beer &amp; Cider', false);
        $this->put("/portal/departments/{$department->department_id}", $this->data())->assertRedirect('/portal/departments');
        $this->delete("/portal/departments/{$department->department_id}")->assertRedirect('/portal/departments');
        $this->assertDatabaseCount('departments', 0);
    }

    public function test_adding_a_department_makes_the_slug_and_a_fixed_key(): void
    {
        $this->actingAsSuperAdmin();
        Department::factory()->create(['department_sort_order' => 50]);
        $this->get('/portal/departments/create')->assertSee('value="60"', false);

        $this->post('/portal/departments', $this->data(['department_slug' => '', 'department_key' => 'forged']))->assertSessionHasNoErrors();

        $department = Department::firstWhere('department_name', 'Beer & Cider');
        $this->assertSame(['beer-and-cider', 'beer-and-cider', true], [$department->department_slug, $department->department_key, $department->department_is_active]);

        // Editing changes the slug but never the key. An empty slug keeps the current one.
        $url = "/portal/departments/{$department->department_id}";
        $this->put($url, $this->data(['department_slug' => 'cider', 'department_is_active' => 0, 'department_key' => 'forged']))->assertSessionHasNoErrors();
        $this->put($url, $this->data(['department_name' => 'Renamed', 'department_slug' => '', 'department_is_active' => 0]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('departments', [
            'department_id' => $department->department_id, 'department_name' => 'Renamed', 'department_slug' => 'cider',
            'department_key' => 'beer-and-cider', 'department_is_active' => 0,
        ]);

        // The old slug is free again, but its key still belongs to the first department.
        $this->post('/portal/departments', $this->data())->assertSessionHasNoErrors();
        $this->assertNull(Department::firstWhere('department_slug', 'beer-and-cider')->department_key);
    }

    public function test_department_data_is_validated(): void
    {
        $this->actingAsSuperAdmin();
        Department::factory()->create(['department_slug' => 'wine']);

        $this->post('/portal/departments', [
            'department_name' => '', 'department_slug' => 'Not a slug', 'department_short_description' => str_repeat('a', 501),
            'department_description' => str_repeat('a', 10001), 'department_sort_order' => 65536, 'department_is_active' => 'x',
        ])->assertSessionHasErrors([
            'department_name', 'department_slug', 'department_short_description', 'department_description', 'department_sort_order', 'department_is_active',
        ]);
        $this->post('/portal/departments', $this->data(['department_slug' => 'wine']))->assertSessionHasErrors('department_slug');
        $this->post('/portal/departments', $this->data(['department_name' => 'Wine', 'department_slug' => '']))->assertSessionHasErrors('department_slug');
        $this->post('/portal/departments', $this->data(['department_name' => ['x'], 'department_slug' => ['x']]))->assertSessionHasErrors(['department_name', 'department_slug']);

        $this->assertDatabaseCount('departments', 1);
    }

    public function test_a_department_in_use_cannot_be_deleted(): void
    {
        $this->actingAsSuperAdmin();
        $withCategory = Category::factory()->create()->department;
        $withFamily = ProductFamily::factory()->create()->department;

        foreach ([$withCategory, $withFamily] as $department) {
            $url = "/portal/departments/{$department->department_id}";
            $this->get("{$url}/edit")->assertSee('cannot be deleted')->assertDontSee('data-confirm', false);
            $this->delete($url)->assertRedirect("{$url}/edit")->assertSessionHas('error');
            $this->assertModelExists($department);
        }
    }

    public function test_list_is_sorted_searched_filtered_and_paginated(): void
    {
        $this->actingAsSuperAdmin();
        Department::factory()->create(['department_name' => 'Zebra', 'department_sort_order' => 1]);
        Department::factory()->inactive()->create(['department_name' => 'Apple', 'department_slug' => 'fruit', 'department_sort_order' => 2]);

        $this->get('/portal/departments')->assertSeeInOrder(['Zebra', 'Apple']);
        $this->get('/portal/departments?q=fruit')->assertSee('Apple')->assertDontSee('Zebra');
        $this->get('/portal/departments?status=active')->assertSee('Zebra')->assertDontSee('Apple');
        $this->get('/portal/departments?q=nothing')->assertSee('No departments found');

        Department::factory()->count(25)->create(['department_sort_order' => 3]);
        $this->get('/portal/departments')->assertSee('Showing 1–25 of 27');
        $this->get('/portal/departments?page=2')->assertSee('Showing 26–27 of 27');
    }

    private function actingAsSuperAdmin(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::SuperAdmin)->create());
    }

    private function assertChangesAreForbidden(Department $department): void
    {
        $url = "/portal/departments/{$department->department_id}";

        $this->get('/portal/departments/create')->assertForbidden();
        $this->post('/portal/departments', $this->data())->assertForbidden();
        $this->get("{$url}/edit")->assertForbidden();
        $this->put($url, $this->data())->assertForbidden();
        $this->delete($url)->assertForbidden();
        $this->assertDatabaseCount('departments', 1);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides = []): array
    {
        return $overrides + [
            'department_name' => 'Beer & Cider', 'department_slug' => 'beer-and-cider', 'department_short_description' => 'Short',
            'department_description' => 'Long', 'department_sort_order' => 10, 'department_is_active' => 1,
        ];
    }
}
