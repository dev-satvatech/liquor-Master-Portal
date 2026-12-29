<?php

namespace Tests\Feature\Portal;

use App\Enums\PortalRole;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductItemManagementTest extends TestCase
{
    use RefreshDatabase;

    private ProductFamily $family;

    protected function setUp(): void
    {
        parent::setUp();

        $this->family = ProductFamily::factory()->create(['product_family_name' => 'Corona Extra']);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get($this->url())->assertRedirect('/portal/login');
        $this->post($this->url(), $this->data())->assertRedirect('/portal/login');
        $this->assertDatabaseCount('product_items', 0);
    }

    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::Staff])]
    public function test_roles_without_catalog_permissions_have_no_access(PortalRole $role): void
    {
        $item = $this->item();
        $this->actingAs(User::factory()->portal($role)->create());
        Role::findByName($role->value)->syncPermissions([]);

        $this->get($this->url())->assertForbidden();
        $this->assertChangesAreForbidden($item);
    }

    public function test_staff_can_view_but_not_change(): void
    {
        $item = $this->item();
        $this->actingAs(User::factory()->portal()->create());

        $this->get('/portal/products')->assertSee(route('portal.products.items.index', $this->family));
        $this->get($this->url())->assertOk()
            ->assertSee('Corona Extra, 750 ml')
            ->assertDontSee('Add item')
            ->assertDontSee('data-drag-handle', false)
            ->assertDontSee(route('portal.products.items.edit', [$this->family, $item]));
        $this->assertChangesAreForbidden($item);
    }

    public function test_admin_can_do_every_action(): void
    {
        $this->actingAsAdmin();

        $this->get($this->url())->assertOk()->assertSee('No items yet')->assertSee('Add item');
        $this->get($this->url().'/create')->assertOk()->assertSee('<option value="draft" selected>', false);
        $this->post($this->url(), $this->data())->assertSessionHasNoErrors()->assertRedirect($this->url())->assertSessionHas('status', 'Corona & Co was added.');
        $this->assertDatabaseHas('product_items', ['product_family_id' => $this->family->product_family_id] + $this->data());

        $item = ProductItem::sole();
        $this->get($this->url($item).'/edit')->assertOk()->assertSee('Corona &amp; Co', false);
        $changed = $this->data(['product_item_web_title' => 'Renamed', 'product_item_status' => 'published']);
        $this->put($this->url($item), $changed)->assertSessionHasNoErrors()->assertRedirect($this->url());
        $this->assertDatabaseHas('product_items', $changed);

        $this->delete($this->url($item))->assertRedirect($this->url())->assertSessionHas('status', 'Renamed was deleted.');
        $this->assertDatabaseCount('product_items', 0);
    }

    public function test_optional_fields_can_be_emptied(): void
    {
        $this->actingAsAdmin();
        $this->post($this->url(), $this->data());
        $required = ['product_item_status', 'product_item_sort_order', 'product_item_pack_count'];
        $empty = array_fill_keys(array_diff(array_keys($this->data()), $required), '');

        $this->put($this->url(ProductItem::sole()), $this->data($empty))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_items', array_fill_keys(array_keys($empty), null));
        $this->get($this->url())->assertSee('Corona Extra, 6-pack');
    }

    public function test_an_item_is_only_found_under_its_own_family(): void
    {
        $this->actingAsAdmin();
        $other = ProductItem::factory()->create();

        $this->get($this->url($other).'/edit')->assertNotFound();
        $this->put($this->url($other), $this->data())->assertNotFound();
        $this->putJson($this->url($other).'/position', ['after' => 1])->assertNotFound();
        $this->delete($this->url($other))->assertNotFound();
        $this->assertModelExists($other);
        $this->assertSame([], $this->listed());
    }

    public function test_the_total_volume_is_calculated_or_checked(): void
    {
        $this->actingAsAdmin();
        $empty = ['product_item_volume' => '', 'product_item_volume_unit' => ''];

        $this->post($this->url(), $this->data($empty))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('product_items', ['product_item_volume' => 72, 'product_item_volume_unit' => 'oz']);

        $item = ProductItem::sole();
        $this->put($this->url($item), $this->data(['product_item_pack_count' => 12]))
            ->assertSessionHasErrors(['product_item_volume' => '12 × 12 oz is 144. Enter that total, or leave it empty to calculate it.']);
        $this->put($this->url($item), $this->data(['product_item_volume' => '2.13', 'product_item_volume_unit' => 'l']))->assertSessionHasNoErrors();
        $this->put($this->url($item), $this->data(['product_item_volume' => '']))->assertSessionHasNoErrors();
        $this->put($this->url($item), $this->data(['product_item_volume' => '', 'product_item_volume_unit' => 'l']))->assertSessionHasErrors('product_item_volume');
        $this->put($this->url($item), $this->data(['product_item_volume_unit' => '']))->assertSessionHasErrors('product_item_volume_unit');
        $this->put($this->url($item), $this->data($empty + ['product_item_single_volume' => '99999999', 'product_item_pack_count' => '65535']))->assertSessionHasErrors('product_item_volume');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[TestWith([['product_item_volume' => 1.75, 'product_item_volume_unit' => 'l'], '1.75 l'])]
    #[TestWith([['product_item_volume' => 100], '100 ml'])]
    #[TestWith([['product_item_pack_count' => 6, 'product_item_single_volume' => 12, 'product_item_single_volume_unit' => 'oz'], '6 × 12 oz'])]
    #[TestWith([['product_item_pack_count' => 6, 'product_item_volume' => 72, 'product_item_volume_unit' => 'oz'], '6-pack, 72 oz'])]
    #[TestWith([['product_item_volume' => null, 'product_item_pack_note' => '10 lb bag'], '10 lb bag'])]
    #[TestWith([['product_item_volume' => null], null])]
    public function test_size_and_title(array $attributes, ?string $size): void
    {
        $item = $this->item($attributes);

        $this->assertSame($size, $item->sizeLabel());
        $this->assertSame($size === null ? 'Corona Extra' : "Corona Extra, {$size}", $item->title());
    }

    public function test_item_data_is_validated(): void
    {
        $this->actingAsAdmin();
        $long = str_repeat('a', 101);
        $fields = array_keys($this->data());

        $invalid = array_fill_keys($fields, $long) + ['meta' => 'x'];
        $invalid['product_item_web_title'] = str_repeat('a', 256);
        $this->post($this->url(), $invalid)->assertSessionHasErrors([...$fields, 'meta']);
        $this->post($this->url(), array_fill_keys($fields, ['x']))->assertSessionHasErrors($fields);
        $this->post($this->url(), [])->assertSessionHasErrors($fields);

        $limits = ['pack_count' => ['0', '65536', '1.5'], 'sort_order' => ['-1', '65536'], 'abv' => ['-1', '100.01', '4.555'], 'ibu' => ['10000', '4.55'],
            'thc_mg' => ['-1', '100000'], 'age_years' => ['-1', '1.5'], 'single_volume' => ['0', '-1', '1.234']];
        foreach ($limits as $field => $values) {
            foreach ($values as $value) {
                $this->post($this->url(), $this->data(["product_item_{$field}" => $value]))->assertSessionHasErrors("product_item_{$field}");
            }
        }

        $this->assertDatabaseCount('product_items', 0);
    }

    public function test_extra_details_are_saved_shown_and_removed(): void
    {
        $this->actingAsAdmin();
        $rows = [
            3 => ['key' => 'Serving suggestion', 'type' => 'text', 'value' => "Café\r\nwith lime"],
            4 => ['key' => '', 'type' => 'text', 'value' => ''],
            5 => ['key' => 'flavor', 'type' => 'text', 'value' => 'Oak'],
            6 => ['key' => 'flavor', 'type' => 'text', 'value' => '5'],
            7 => ['key' => 'ingredients', 'type' => 'list', 'value' => "Water\r\n\r\n Malt "],
            8 => ['key' => 'abv', 'type' => 'json', 'value' => '4.5'],
            9 => ['key' => 'empty', 'type' => 'json', 'value' => '{}'],
        ];

        $this->post($this->url(), $this->data(['meta' => $rows]))->assertSessionHasNoErrors();

        $item = ProductItem::sole();
        $stored = [
            ['serving_suggestion', '"Café\nwith lime"'], ['flavor', '"Oak"'], ['flavor', '"5"'],
            ['ingredients', '["Water","Malt"]'], ['abv', '4.5'], ['empty', '{}'],
        ];
        $this->assertSame($stored, $this->storedMeta($item));

        // Saving what the edit page shows changes nothing, not even the record IDs.
        $ids = $item->meta()->pluck('product_item_meta_id')->all();
        $shown = $this->get($this->url($item).'/edit')->assertOk()->viewData('metaRows');
        $this->assertSame(['text', 'text', 'text', 'list', 'json', 'json'], array_column($shown, 'type'));
        $this->put($this->url($item), $this->data(['meta' => $shown]))->assertSessionHasNoErrors();
        $this->assertSame($stored, $this->storedMeta($item));
        $this->assertSame($ids, $item->meta()->pluck('product_item_meta_id')->all());

        $this->put($this->url($item), $this->data(['meta' => [$shown[4]]]))->assertSessionHasNoErrors();
        $this->assertSame([['abv', '4.5']], $this->storedMeta($item));

        // The form sends no rows at all when every row was removed.
        $this->put($this->url($item), $this->data())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('product_item_meta', 0);
    }

    public function test_extra_details_are_validated_and_shown_again(): void
    {
        $this->actingAsAdmin();
        $rows = [
            2 => ['key' => '', 'type' => 'text', 'value' => 'No name'],
            5 => ['key' => 'broken', 'type' => 'json', 'value' => '{oops'],
            6 => ['key' => 'no_value', 'type' => 'text', 'value' => ''],
            7 => ['key' => 'wrong_type', 'type' => 'x', 'value' => 'x'],
            8 => ['key' => '!!!', 'type' => 'text', 'value' => 'x'],
        ];

        $this->from($this->url().'/create')->followingRedirects()->post($this->url(), $this->data(['meta' => $rows]))
            ->assertSee('name="meta[5][value]"', false)->assertSee('{oops')->assertSee('Enter valid JSON')
            ->assertSee('data-rows="9"', false);
        $this->post($this->url(), $this->data(['meta' => $rows]))
            ->assertSessionHasErrors(['meta.2.key', 'meta.5.value', 'meta.6.value', 'meta.7.type', 'meta.8.key']);
        $this->post($this->url(), $this->data(['meta' => ['x']]))->assertSessionHasErrors('meta.0');
        $this->post($this->url(), $this->data(['meta' => array_fill(0, 51, $rows[6])]))->assertSessionHasErrors('meta');

        $this->assertDatabaseCount('product_items', 0);
    }

    public function test_deleting_an_item_deletes_its_barcodes_and_details(): void
    {
        $this->actingAsAdmin();
        $item = $this->item();
        $item->addMeta('flavor', 'Oak');
        ProductBarcode::factory()->for($item, 'item')->create();

        $this->get($this->url($item).'/edit')->assertSee('and 1 barcode');
        $this->delete($this->url($item))->assertRedirect($this->url());

        $this->assertDatabaseCount('product_barcodes', 0);
        $this->assertDatabaseCount('product_item_meta', 0);
    }

    public function test_items_are_sorted_paginated_and_moved_within_the_family(): void
    {
        $this->actingAsAdmin();
        $second = $this->item(['product_item_sort_order' => 20])->product_item_id;
        $first = $this->item(['product_item_sort_order' => 10])->product_item_id;
        $other = ProductItem::factory()->create(['product_item_sort_order' => 90]);

        $this->assertSame([$first, $second], $this->listed());
        $this->assertSame([$second], $this->listed('?per_page=1&page=2'));
        $this->get($this->url().'/create')->assertViewHas('nextSortOrder', 30);

        $url = $this->url()."/{$first}/position";
        $this->putJson($url, ['after' => $other->product_item_id])->assertUnprocessable();
        $this->putJson($url, ['after' => $second])->assertOk()
            ->assertExactJson(['message' => 'Corona Extra, 750 ml was moved.', 'orders' => [$second => 10, $first => 20]]);
        $this->assertSame([$second, $first], $this->listed('?per_page=25'));
        $this->assertSame(90, $other->refresh()->product_item_sort_order);
    }

    public function test_a_draft_family_is_pointed_out(): void
    {
        $this->actingAsAdmin();

        $this->get($this->url())->assertSee('This product family is a draft');
        $this->family->update(['product_family_status' => 'published']);
        $this->get($this->url())->assertDontSee('This product family is a draft');
    }

    /**
     * @return list<array{string, string}>
     */
    private function storedMeta(ProductItem $item): array
    {
        return $item->meta()->orderBy('product_item_meta_id')->get()
            ->map(fn ($meta): array => [$meta->product_item_meta_key, $meta->getRawOriginal('product_item_meta_value')])->all();
    }

    /**
     * @return list<int>
     */
    private function listed(string $query = ''): array
    {
        return $this->get($this->url().$query)->assertOk()->viewData('items')->pluck('product_item_id')->all();
    }

    private function url(?ProductItem $item = null): string
    {
        return "/portal/products/{$this->family->product_family_id}/items".($item ? "/{$item->product_item_id}" : '');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function item(array $attributes = []): ProductItem
    {
        return ProductItem::factory()->for($this->family, 'family')->create($attributes);
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::Admin)->create());
    }

    private function assertChangesAreForbidden(ProductItem $item): void
    {
        $this->get($this->url().'/create')->assertForbidden();
        $this->post($this->url(), $this->data())->assertForbidden();
        $this->get($this->url($item).'/edit')->assertForbidden();
        $this->put($this->url($item), $this->data())->assertForbidden();
        $this->putJson($this->url($item).'/position', ['after' => $item->product_item_id])->assertForbidden();
        $this->delete($this->url($item))->assertForbidden();
        $this->assertDatabaseCount('product_items', 1);
        $this->assertDatabaseHas('product_items', ['product_item_volume' => 750, 'product_item_web_title' => null]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides = []): array
    {
        return $overrides + [
            'product_item_web_title' => 'Corona & Co', 'product_item_status' => 'draft', 'product_item_sort_order' => 10,
            'product_item_pack_count' => 6, 'product_item_container' => 'can', 'product_item_pack_note' => '6-pack',
            'product_item_single_volume' => 12, 'product_item_single_volume_unit' => 'oz', 'product_item_volume' => 72, 'product_item_volume_unit' => 'oz',
            'product_item_abv' => 4.5, 'product_item_ibu' => 18, 'product_item_thc_mg' => 5, 'product_item_age_years' => 3,
            'product_item_country' => 'MX', 'product_item_state' => 'Jalisco', 'product_item_region' => 'West', 'product_item_varietal' => 'Agave',
            'product_item_style' => 'Lager', 'product_item_origin' => 'Imported', 'product_item_brewery' => 'Test Brewery', 'product_item_subtype' => 'Pale',
        ];
    }
}
