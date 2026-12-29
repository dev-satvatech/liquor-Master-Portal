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

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private Department $spirits;

    protected function setUp(): void
    {
        parent::setUp();

        $this->spirits = Department::factory()->create(['department_name' => 'Spirits', 'department_sort_order' => 1]);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/portal/categories')->assertRedirect('/portal/login');
        $this->post('/portal/categories', $this->data())->assertRedirect('/portal/login');
        $this->assertDatabaseCount('categories', 0);
    }

    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::Staff])]
    public function test_roles_without_catalog_permissions_have_no_access(PortalRole $role): void
    {
        $category = $this->category('Whiskey');
        $this->actingAs(User::factory()->portal($role)->create());
        Role::findByName($role->value)->syncPermissions([]);

        $this->get('/portal')->assertDontSee('Categories');
        $this->get('/portal/categories')->assertForbidden();
        $this->assertChangesAreForbidden($category);
    }

    public function test_staff_can_view_but_not_change(): void
    {
        $category = $this->category('Whiskey');
        $this->actingAs(User::factory()->portal()->create());

        $this->get('/portal')->assertSee(route('portal.categories.index'));
        $this->get('/portal/categories')->assertOk()
            ->assertSee('Whiskey')
            ->assertDontSee('Add category')
            ->assertDontSee(route('portal.categories.edit', $category));
        $this->assertChangesAreForbidden($category);
    }

    public function test_admin_can_do_every_action(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::Admin)->create());

        $this->get('/portal/categories')->assertOk()->assertSee('Add category');
        $this->get('/portal/categories/create')->assertOk();
        $this->post('/portal/categories', $this->data())->assertRedirect('/portal/categories');

        $category = Category::sole();
        $this->get($this->url($category).'/edit')->assertOk()->assertSee('Rye &amp; Bourbon', false);
        $this->put($this->url($category), $this->data())->assertRedirect('/portal/categories');
        $this->delete($this->url($category))->assertRedirect('/portal/categories');
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_adding_a_category_makes_the_slug_path_key_and_sort_order(): void
    {
        $this->actingAsSuperAdmin();
        $whiskey = $this->category('Whiskey', attributes: ['category_sort_order' => 90]);
        $this->category('Scotch', $whiskey, ['category_sort_order' => 50]);

        $this->post('/portal/categories', $this->data([
            'parent_category_id' => $whiskey->category_id, 'category_slug' => '', 'category_sort_order' => '',
            'category_key' => 'forged', 'category_path' => 'forged',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'category_name' => 'Rye & Bourbon', 'department_id' => $this->spirits->department_id, 'parent_category_id' => $whiskey->category_id,
            'category_slug' => 'rye-and-bourbon', 'category_path' => 'whiskey/rye-and-bourbon', 'category_key' => 'whiskey/rye-and-bourbon',
            'category_sort_order' => 60, 'category_is_active' => 1,
        ]);
    }

    public function test_a_new_slug_or_parent_updates_every_path_below(): void
    {
        $this->actingAsSuperAdmin();
        $whiskey = $this->category('Whiskey');
        $scotch = $this->category('Scotch', $whiskey);
        $islay = $this->category('Islay', $scotch);
        $similar = $this->category('Whiskey Sour');
        $otherDepartment = Category::factory()->create(['category_slug' => 'x', 'category_path' => 'whiskey/x']);

        $this->put($this->url($whiskey), $this->data(['category_name' => 'Whisky', 'category_slug' => 'whisky']))->assertSessionHasNoErrors();
        $this->assertSame('whisky', $whiskey->refresh()->category_path);
        $this->assertSame('whisky/scotch', $scotch->refresh()->category_path);
        $this->assertSame('whisky/scotch/islay', $islay->refresh()->category_path);
        $this->assertSame('whiskey-sour', $similar->refresh()->category_path);
        $this->assertSame('whiskey/x', $otherDepartment->refresh()->category_path);

        // An empty slug keeps the current one, and an empty parent moves the category to the top level.
        $this->put($this->url($scotch), $this->data(['category_name' => 'Renamed', 'category_slug' => '']))->assertSessionHasNoErrors();
        $this->assertNull($scotch->refresh()->parent_category_id);
        $this->assertSame('scotch', $scotch->category_path);
        $this->assertSame('scotch/islay', $islay->refresh()->category_path);
    }

    public function test_a_category_cannot_be_placed_under_itself_or_its_subcategories(): void
    {
        $this->actingAsSuperAdmin();
        $whiskey = $this->category('Whiskey');
        $scotch = $this->category('Scotch', $whiskey);
        $islay = $this->category('Islay', $scotch);

        $this->get($this->url($scotch).'/edit')
            ->assertSee("<option value=\"{$whiskey->category_id}\" selected", false)
            ->assertDontSee("<option value=\"{$scotch->category_id}\"", false)
            ->assertDontSee("<option value=\"{$islay->category_id}\"", false);

        foreach ([$whiskey, $scotch, $islay] as $parent) {
            $this->put($this->url($whiskey), $this->data(['category_slug' => 'whiskey', 'parent_category_id' => $parent->category_id]))
                ->assertSessionHasErrors('parent_category_id');
        }

        $this->assertNull($whiskey->refresh()->parent_category_id);
    }

    public function test_the_parent_must_be_in_the_same_department(): void
    {
        $this->actingAsSuperAdmin();
        $other = Category::factory()->create();

        $this->post('/portal/categories', $this->data(['parent_category_id' => $other->category_id]))->assertSessionHasErrors('parent_category_id');
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_the_department_can_only_change_while_the_category_is_not_in_use(): void
    {
        $this->actingAsSuperAdmin();
        $beer = Department::factory()->create();
        $whiskey = $this->category('Whiskey');
        $scotch = $this->category('Scotch', $whiskey);
        $gin = $this->category('Gin');
        ProductFamily::factory()->create(['department_id' => $this->spirits->department_id, 'category_id' => $gin->category_id]);

        foreach ([$whiskey, $gin] as $category) {
            $this->put($this->url($category), $this->data(['department_id' => $beer->department_id]))->assertSessionHasErrors('department_id');
            $this->assertSame($this->spirits->department_id, $category->refresh()->department_id);
        }

        $this->put($this->url($scotch), $this->data(['department_id' => $beer->department_id, 'category_slug' => 'scotch']))->assertSessionHasNoErrors();
        $this->assertSame([$beer->department_id, null, 'scotch'], [$scotch->refresh()->department_id, $scotch->parent_category_id, $scotch->category_path]);
    }

    public function test_a_slug_is_unique_under_the_same_parent(): void
    {
        $this->actingAsSuperAdmin();
        $whiskey = $this->category('Whiskey');
        $gin = $this->category('Gin');

        $this->post('/portal/categories', $this->data(['category_slug' => 'gin']))->assertSessionHasErrors('category_slug');
        $this->put($this->url($whiskey), $this->data(['category_slug' => 'gin']))->assertSessionHasErrors('category_slug');

        $this->post('/portal/categories', $this->data(['category_slug' => 'gin', 'parent_category_id' => $whiskey->category_id]))->assertSessionHasNoErrors();
        $this->post('/portal/categories', $this->data(['category_slug' => 'gin', 'department_id' => Department::factory()->create()->department_id]))->assertSessionHasNoErrors();
        $this->put($this->url($gin), $this->data(['category_slug' => 'gin']))->assertSessionHasNoErrors();
    }

    public function test_paths_that_do_not_fit_in_the_database_are_refused(): void
    {
        $this->actingAsSuperAdmin();
        $top = $this->category('Top');
        $child = $this->category(str_repeat('a', 200), $top);

        $this->post('/portal/categories', $this->data(['category_slug' => str_repeat('b', 60), 'parent_category_id' => $child->category_id]))->assertSessionHasErrors('category_slug');
        // "top" would fit, but not together with its subcategory.
        $this->put($this->url($top), $this->data(['category_slug' => str_repeat('c', 55)]))->assertSessionHasErrors('category_slug');
        $this->put($this->url($top), $this->data(['category_slug' => str_repeat('c', 54)]))->assertSessionHasNoErrors();
        $this->assertSame(255, strlen($child->refresh()->category_path));
    }

    public function test_category_data_is_validated(): void
    {
        $this->actingAsSuperAdmin();

        $this->post('/portal/categories', [
            'department_id' => 999999, 'parent_category_id' => 999999, 'category_name' => '', 'category_slug' => 'Not a slug',
            'category_short_description' => str_repeat('a', 501), 'category_description' => str_repeat('a', 10001),
            'category_sort_order' => 65536, 'category_is_active' => 'x',
        ])->assertSessionHasErrors([
            'department_id', 'parent_category_id', 'category_name', 'category_slug', 'category_short_description',
            'category_description', 'category_sort_order', 'category_is_active',
        ]);
        $this->post('/portal/categories', $this->data(['category_name' => ['x'], 'category_slug' => ['x'], 'department_id' => ['x'], 'parent_category_id' => ['x']]))
            ->assertSessionHasErrors(['category_name', 'category_slug', 'department_id', 'parent_category_id']);

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_a_category_in_use_cannot_be_deleted(): void
    {
        $this->actingAsSuperAdmin();
        $withChild = $this->category('Whiskey');
        $this->category('Scotch', $withChild);
        $withFamily = $this->category('Gin');
        ProductFamily::factory()->create(['department_id' => $this->spirits->department_id, 'category_id' => $withFamily->category_id]);

        foreach ([$withChild, $withFamily] as $category) {
            $this->get($this->url($category).'/edit')->assertSee('cannot be deleted')->assertDontSee('data-confirm', false);
            $this->delete($this->url($category))->assertRedirect($this->url($category).'/edit')->assertSessionHas('error');
            $this->assertModelExists($category);
        }
    }

    public function test_list_shows_subcategories_after_their_parent(): void
    {
        $this->actingAsSuperAdmin();
        $first = Department::factory()->create(['department_sort_order' => 0]);
        Category::factory()->for($first)->create(['category_name' => 'Lager', 'category_sort_order' => 99]);
        $whiskey = $this->category('Whiskey', attributes: ['category_sort_order' => 10]);
        $this->category('Gin', attributes: ['category_sort_order' => 20]);
        $scotch = $this->category('Scotch', $whiskey, ['category_sort_order' => 30]);
        $this->category('Islay', $scotch);

        $this->get('/portal/categories')->assertSeeInOrder(array_map(
            fn (string $name): string => "<span class=\"cell-strong\">{$name}</span>",
            ['Lager', 'Whiskey', 'Scotch', 'Islay', 'Gin'],
        ), false)->assertSee('Whiskey › Scotch');
    }

    public function test_list_is_searched_filtered_and_paginated(): void
    {
        $this->actingAsSuperAdmin();
        $whiskey = $this->category('Whiskey');
        $this->category('Scotch', $whiskey, ['category_is_active' => false]);
        $other = Category::factory()->for(Department::factory()->state(['department_sort_order' => 2]))->create(['category_name' => 'Lager', 'category_slug' => 'pale-beer', 'category_path' => 'pale-beer']);

        $this->assertListed(['Whiskey', 'Scotch', 'Lager'], '');
        $this->assertListed(['Lager'], '?q=pale');
        $this->assertListed(['Lager'], "?department={$other->department_id}");
        $this->assertListed(['Scotch'], "?parent={$whiskey->category_id}");
        $this->assertListed(['Whiskey', 'Lager'], '?parent=none');
        $this->assertListed(['Scotch'], '?status=inactive');
        $this->assertListed([], "?department={$other->department_id}&parent={$whiskey->category_id}");
        $this->get('/portal/categories?q=nothing')->assertSee('No categories found');

        Category::factory()->count(25)->for($this->spirits)->create();
        $this->get('/portal/categories')->assertSee('Showing 1–25 of 28');
        $this->get("/portal/categories?page=2&department={$this->spirits->department_id}")->assertSee('Showing 26–27 of 27')
            ->assertSee("department={$this->spirits->department_id}&amp;page=1", false);
    }

    /**
     * @param  list<string>  $names
     */
    private function assertListed(array $names, string $query): void
    {
        $this->assertSame($names, $this->get("/portal/categories{$query}")->assertOk()->viewData('categories')->pluck('category_name')->all());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function category(string $name, ?Category $parent = null, array $attributes = []): Category
    {
        $slug = str($name)->slug()->toString();
        $factory = Category::factory()->state($attributes + ['category_name' => $name, 'category_slug' => $slug, 'category_path' => $slug]);

        return $parent ? $factory->childOf($parent)->create() : $factory->for($this->spirits)->create();
    }

    private function url(Category $category): string
    {
        return "/portal/categories/{$category->category_id}";
    }

    private function actingAsSuperAdmin(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::SuperAdmin)->create());
    }

    private function assertChangesAreForbidden(Category $category): void
    {
        $this->get('/portal/categories/create')->assertForbidden();
        $this->post('/portal/categories', $this->data())->assertForbidden();
        $this->get($this->url($category).'/edit')->assertForbidden();
        $this->put($this->url($category), $this->data())->assertForbidden();
        $this->delete($this->url($category))->assertForbidden();
        $this->assertDatabaseCount('categories', 1);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides = []): array
    {
        return $overrides + [
            'department_id' => $this->spirits->department_id, 'parent_category_id' => '', 'category_name' => 'Rye & Bourbon',
            'category_slug' => 'rye-and-bourbon', 'category_short_description' => 'Short', 'category_description' => 'Long',
            'category_sort_order' => 10, 'category_is_active' => 1,
        ];
    }
}
