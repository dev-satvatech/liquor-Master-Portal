<?php

namespace Tests\Feature\Portal;

use App\Enums\PortalRole;
use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Support\ProductPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductFamilyManagementTest extends TestCase
{
    use RefreshDatabase;

    private Category $whiskey;

    private Brand $brand;

    protected function setUp(): void
    {
        parent::setUp();

        $this->whiskey = Category::factory()->create(['category_name' => 'Whiskey', 'category_slug' => 'whiskey', 'category_path' => 'whiskey']);
        $this->brand = Brand::factory()->create();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/portal/products')->assertRedirect('/portal/login');
        $this->post('/portal/products', $this->data())->assertRedirect('/portal/login');
        $this->assertDatabaseCount('product_families', 0);
    }

    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::Staff])]
    public function test_roles_without_catalog_permissions_have_no_access(PortalRole $role): void
    {
        $family = ProductFamily::factory()->create();
        $this->actingAs(User::factory()->portal($role)->create());
        Role::findByName($role->value)->syncPermissions([]);

        $this->get('/portal')->assertDontSee(route('portal.products.index'));
        $this->get('/portal/products')->assertForbidden();
        $this->assertChangesAreForbidden($family);
    }

    public function test_staff_can_view_but_not_change(): void
    {
        $family = ProductFamily::factory()->create();
        $this->actingAs(User::factory()->portal()->create());

        $this->get('/portal')->assertSee(route('portal.products.index'));
        $this->get('/portal/products')->assertOk()
            ->assertSee($family->product_family_name)
            ->assertDontSee('Add product family')
            ->assertDontSee(route('portal.products.edit', $family));
        $this->assertChangesAreForbidden($family);
    }

    public function test_admin_can_do_every_action(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::Admin)->create());

        $this->get('/portal/products')->assertOk()->assertSee('Add product family');
        $this->get('/portal/products/create')->assertOk()->assertSee('<option value="draft" selected>', false);
        $this->post('/portal/products', $this->data())->assertRedirect('/portal/products');
        $this->assertDatabaseHas('product_families', $this->data());

        $url = $this->url(ProductFamily::sole());
        $this->get("{$url}/edit")->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Rye &amp; Co', false);
        $changed = $this->data(['product_family_name' => 'Renamed', 'product_family_status' => 'published']);
        $this->put($url, $changed)->assertRedirect('/portal/products');
        $this->assertDatabaseHas('product_families', $changed);
        $this->delete($url)->assertRedirect('/portal/products');
        $this->assertDatabaseCount('product_families', 0);
    }

    public function test_an_empty_slug_is_made_from_the_name_or_kept(): void
    {
        $this->actingAsSuperAdmin();
        $this->post('/portal/products', $this->data(['product_family_slug' => '']))->assertSessionHasNoErrors();

        $family = ProductFamily::sole();
        $this->assertSame('rye-and-co', $family->product_family_slug);

        $this->put($this->url($family), $this->data(['product_family_name' => 'Renamed', 'product_family_slug' => '']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('product_families', ['product_family_name' => 'Renamed', 'product_family_slug' => 'rye-and-co']);
    }

    public function test_optional_fields_can_be_emptied(): void
    {
        $this->actingAsSuperAdmin();
        $family = ProductFamily::factory()->inCategory($this->whiskey)->create(['brand_id' => $this->brand->brand_id, 'product_family_description' => 'Long']);
        $empty = array_fill_keys(array_diff(array_keys($this->data()), ['department_id', 'product_family_name', 'product_family_slug', 'product_family_status']), '');

        $this->put($this->url($family), $this->data($empty))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_families', array_fill_keys(array_keys($empty), null));
    }

    public function test_the_category_must_be_in_the_department(): void
    {
        $this->actingAsSuperAdmin();
        $other = Department::factory()->create()->department_id;
        $family = ProductFamily::factory()->inCategory($this->whiskey)->create();

        $this->post('/portal/products', $this->data(['department_id' => $other]))->assertSessionHasErrors('category_id');
        $this->put($this->url($family), $this->data(['department_id' => $other]))->assertSessionHasErrors('category_id');
        $this->assertDatabaseCount('product_families', 1);
        $this->assertDatabaseHas('product_families', $family->only(['department_id', 'category_id', 'product_family_name']));

        $this->put($this->url($family), $this->data(['department_id' => $other, 'category_id' => '']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('product_families', ['department_id' => $other, 'category_id' => null]);
    }

    public function test_product_family_data_is_validated(): void
    {
        $this->actingAsSuperAdmin();
        ProductFamily::factory()->create(['product_family_slug' => 'corona-extra']);
        $long = str_repeat('a', 10001);

        $this->post('/portal/products', [
            'department_id' => 999, 'category_id' => 999, 'brand_id' => 999, 'product_family_name' => '', 'product_family_slug' => 'Not a slug',
            'product_family_description' => $long, 'product_family_tasting_notes' => $long, 'product_family_status' => 'x',
        ] + array_fill_keys(array_keys($this->data()), ['x']))->assertSessionHasErrors(array_keys($this->data()));
        $this->post('/portal/products', $this->data(['product_family_slug' => 'corona-extra']))->assertSessionHasErrors('product_family_slug');
        $this->post('/portal/products', $this->data(['product_family_name' => 'Corona Extra', 'product_family_slug' => '']))->assertSessionHasErrors('product_family_slug');
        $this->post('/portal/products', $this->data(['product_family_name' => ['x'], 'product_family_slug' => ['x']]))->assertSessionHasErrors(['product_family_name', 'product_family_slug']);

        $this->assertDatabaseCount('product_families', 1);
    }

    public function test_extra_details_are_saved_shown_and_removed(): void
    {
        $this->actingAsSuperAdmin();
        $rows = [
            3 => ['key' => 'Serving suggestion', 'type' => 'text', 'value' => "Café\r\nwith lime"],
            4 => ['key' => '', 'type' => 'text', 'value' => ''],
            5 => ['key' => 'flavor', 'type' => 'text', 'value' => 'Oak'],
            6 => ['key' => 'flavor', 'type' => 'text', 'value' => '5'],
            7 => ['key' => 'ingredients', 'type' => 'list', 'value' => "Water\r\n\r\n Malt "],
            8 => ['key' => 'abv', 'type' => 'json', 'value' => '4.5'],
            9 => ['key' => 'empty', 'type' => 'json', 'value' => '{}'],
        ];

        $this->post('/portal/products', $this->data(['meta' => $rows]))->assertSessionHasNoErrors();

        $family = ProductFamily::sole();
        $stored = [
            ['serving_suggestion', '"Café\nwith lime"'], ['flavor', '"Oak"'], ['flavor', '"5"'],
            ['ingredients', '["Water","Malt"]'], ['abv', '4.5'], ['empty', '{}'],
        ];
        $this->assertSame($stored, $this->storedMeta($family));

        // Saving what the edit page shows changes nothing, not even the record IDs.
        $ids = $family->meta()->pluck('product_family_meta_id')->all();
        $shown = ProductPage::metaRows($this->get($this->url($family))->assertOk()->viewData('family'));
        $this->assertSame(['text', 'text', 'text', 'list', 'json', 'json'], array_column($shown, 'type'));
        $this->put($this->url($family), $this->data(['meta' => $shown]))->assertSessionHasNoErrors();
        $this->assertSame($stored, $this->storedMeta($family));
        $this->assertSame($ids, $family->meta()->pluck('product_family_meta_id')->all());

        $this->put($this->url($family), $this->data(['meta' => [$shown[4]]]))->assertSessionHasNoErrors();
        $this->assertSame([['abv', '4.5']], $this->storedMeta($family));

        // The form sends no rows at all when every row was removed.
        $this->put($this->url($family), $this->data())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('product_family_meta', 0);
    }

    public function test_extra_details_are_validated_and_shown_again(): void
    {
        $this->actingAsSuperAdmin();
        $rows = [
            2 => ['key' => '', 'type' => 'text', 'value' => 'No name'],
            5 => ['key' => 'broken', 'type' => 'json', 'value' => '{oops'],
            6 => ['key' => 'no_value', 'type' => 'text', 'value' => ''],
            7 => ['key' => 'wrong_type', 'type' => 'x', 'value' => 'x'],
            8 => ['key' => '!!!', 'type' => 'text', 'value' => 'x'],
        ];

        $this->from('/portal/products/create')->followingRedirects()->post('/portal/products', $this->data(['meta' => $rows]))
            ->assertSee('name="meta[5][value]"', false)->assertSee('{oops')->assertSee('Enter valid JSON')
            ->assertSee('data-rows="9"', false);
        $this->post('/portal/products', $this->data(['meta' => $rows]))
            ->assertSessionHasErrors(['meta.2.key', 'meta.5.value', 'meta.6.value', 'meta.7.type', 'meta.8.key']);
        $this->post('/portal/products', $this->data(['meta' => ['x']]))->assertSessionHasErrors('meta.0');
        $this->post('/portal/products', $this->data(['meta' => array_fill(0, 101, $rows[6])]))->assertSessionHasErrors('meta');

        $this->assertDatabaseCount('product_families', 0);
    }

    public function test_details_are_validated(): void
    {
        $this->actingAsSuperAdmin();
        $limits = ['abv' => ['-1', '100.01', '4.555'], 'ibu' => ['10000', '4.55'], 'thc_mg' => ['-1', '100000'], 'age_years' => ['-1', '1.5'], 'country' => [str_repeat('a', 101), ['x']]];

        foreach ($limits as $field => $values) {
            foreach ($values as $value) {
                $this->post('/portal/products', $this->data(["product_family_{$field}" => $value]))->assertSessionHasErrors("product_family_{$field}");
            }
        }

        $this->assertDatabaseCount('product_families', 0);
    }

    public function test_a_product_family_with_items_cannot_be_deleted(): void
    {
        $this->actingAsSuperAdmin();
        $family = ProductFamily::factory()->has(ProductItem::factory(), 'items')->create();

        $this->get($this->url($family))->assertSee('cannot be deleted')->assertDontSee('data-confirm', false);
        $this->delete($this->url($family))->assertRedirect($this->url($family))->assertSessionHas('error');
        $this->assertModelExists($family);
    }

    public function test_list_is_sorted_searched_filtered_and_paginated(): void
    {
        $this->actingAsSuperAdmin();
        $bourbon = Category::factory()->childOf($this->whiskey)->create(['category_name' => 'Bourbon']);
        ProductFamily::factory()->inCategory($this->whiskey)->published()->create(['product_family_name' => 'Zebra', 'brand_id' => $this->brand->brand_id]);
        ProductFamily::factory()->inCategory($bourbon)->create(['product_family_name' => 'Maple']);
        $apple = ProductFamily::factory()->create(['product_family_name' => 'Apple', 'product_family_slug' => 'fruit']);

        $this->get('/portal/products')->assertSee('Whiskey › Bourbon');
        $this->assertListed(['Apple', 'Maple', 'Zebra'], '');
        $this->assertListed(['Apple'], '?q=fruit');
        $this->assertListed(['Apple'], "?department={$apple->department_id}");
        $this->assertListed(['Maple', 'Zebra'], "?category={$this->whiskey->category_id}");
        $this->assertListed(['Maple'], "?category={$bourbon->category_id}");
        $this->assertListed(['Apple'], '?category=none');
        $this->assertListed([], '?category=999');
        $this->assertListed(['Zebra'], "?brand={$this->brand->brand_id}");
        $this->assertListed(['Apple', 'Maple'], '?brand=none');
        $this->assertListed(['Zebra'], '?status='.ProductStatus::Published->value);
        $this->assertListed(['Apple', 'Maple'], '?status=draft');
        $this->get('/portal/products?q=nothing')->assertSee('No product families found');

        ProductFamily::factory()->count(25)->for($apple->department)->create();
        $this->get('/portal/products')->assertSee('Showing 1–25 of 28');
        $this->get('/portal/products?per_page=10&status=draft')->assertSee('Showing 1–10 of 27')->assertSee('per_page=10&amp;status=draft&amp;page=2', false);
    }

    /**
     * @return list<array{string, string}>
     */
    private function storedMeta(ProductFamily $family): array
    {
        return $family->meta()->orderBy('product_family_meta_id')->get()
            ->map(fn ($meta): array => [$meta->product_family_meta_key, $meta->getRawOriginal('product_family_meta_value')])->all();
    }

    /**
     * @param  list<string>  $names
     */
    private function assertListed(array $names, string $query): void
    {
        $this->assertSame($names, $this->get("/portal/products{$query}")->assertOk()->viewData('families')->pluck('product_family_name')->all());
    }

    private function url(ProductFamily $family): string
    {
        return "/portal/products/{$family->product_family_id}";
    }

    private function actingAsSuperAdmin(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::SuperAdmin)->create());
    }

    private function assertChangesAreForbidden(ProductFamily $family): void
    {
        $this->get('/portal/products/create')->assertForbidden();
        $this->post('/portal/products', $this->data())->assertForbidden();
        $this->get($this->url($family).'/edit')->assertForbidden();
        $this->put($this->url($family), $this->data())->assertForbidden();
        $this->delete($this->url($family))->assertForbidden();
        $this->assertDatabaseCount('product_families', 1);
        $this->assertDatabaseHas('product_families', ['product_family_name' => $family->product_family_name]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides = []): array
    {
        return $overrides + [
            'department_id' => $this->whiskey->department_id, 'category_id' => $this->whiskey->category_id, 'brand_id' => $this->brand->brand_id,
            'product_family_name' => 'Rye & Co', 'product_family_slug' => 'rye-and-company', 'product_family_description' => 'Long',
            'product_family_tasting_notes' => 'Oak', 'product_family_status' => 'draft',
            'product_family_abv' => 4.5, 'product_family_ibu' => 18, 'product_family_thc_mg' => 5, 'product_family_age_years' => 3,
            'product_family_country' => 'MX', 'product_family_state' => 'Jalisco', 'product_family_region' => 'West', 'product_family_varietal' => 'Agave',
            'product_family_style' => 'Lager', 'product_family_origin' => 'Imported', 'product_family_brewery' => 'Test Brewery', 'product_family_subtype' => 'Pale',
        ];
    }
}
