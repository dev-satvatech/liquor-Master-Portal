<?php

namespace Tests\Feature\Portal;

use App\Enums\PortalRole;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * The product page and its background requests. The rules for the data itself
 * are tested with the product families, items and images.
 */
class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    private ProductFamily $family;

    private ProductItem $small;

    private ProductItem $large;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        Storage::fake('local');
        $this->family = ProductFamily::factory()->create(['product_family_name' => 'Rye & Co', 'product_family_slug' => 'rye-and-co']);
        $pack = ['product_item_single_volume' => 12, 'product_item_single_volume_unit' => 'oz', 'product_item_volume_unit' => 'oz'];
        $this->large = ProductItem::factory()->for($this->family, 'family')->create(['product_item_pack_count' => 8, 'product_item_volume' => 96, 'product_item_sort_order' => 20] + $pack);
        $this->small = ProductItem::factory()->for($this->family, 'family')->create(['product_item_pack_count' => 4, 'product_item_volume' => 48, 'product_item_sort_order' => 10] + $pack);
    }

    public function test_only_users_who_may_view_the_catalog_can_open_it(): void
    {
        $this->get($this->url())->assertRedirect('/portal/login');
        $this->putJson($this->url(), $this->familyData())->assertUnauthorized();

        $this->actingAs(User::factory()->portal()->create());
        Role::findByName(PortalRole::Staff->value)->syncPermissions([]);
        $this->get($this->url())->assertForbidden();
    }

    public function test_it_shows_the_product_with_its_sizes_in_order(): void
    {
        ProductBarcode::factory()->for($this->small, 'item')->create(['product_barcode_code_raw' => '012345678905', 'product_barcode_gtin14' => '00012345678905']);
        ProductItem::factory()->create(['product_item_pack_note' => 'Item of another product']);
        $this->actingAsAdmin();

        $this->get('/portal/products')->assertSee($this->url());
        $this->get($this->url())->assertOk()
            ->assertSee('Rye &amp; Co', false)
            ->assertSeeInOrder(['4-pack · 12 oz', '00012345678905', '8-pack · 12 oz', 'None yet'])
            ->assertSee('Save changes')->assertSee('Save this size')->assertSee('Add images')
            ->assertDontSee('Item of another product');
    }

    public function test_the_number_of_queries_does_not_grow_with_the_sizes(): void
    {
        $this->actingAsAdmin();
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($this->url())->assertOk();

            return count(DB::getQueryLog());
        };

        $count();
        $before = $count();
        ProductItem::factory()->count(5)->for($this->family, 'family')->create();
        $this->assertSame($before, $count());
    }

    public function test_staff_see_it_without_the_means_to_change(): void
    {
        $this->actingAs(User::factory()->portal()->create());

        $this->get($this->url())->assertOk()->assertSee('4-pack · 12 oz')->assertSee('<fieldset class="fields fields--content" disabled', false)
            ->assertDontSee('Save changes')->assertDontSee('Save this size')->assertDontSee('Add images')
            ->assertDontSee('Add size')->assertDontSee('Delete product');
        $this->putJson($this->url(), $this->familyData())->assertForbidden();
        $this->putJson($this->url($this->small), $this->itemData())->assertForbidden();
        $this->postJson($this->url().'/images', ['images' => [$this->image()]])->assertForbidden();
    }

    public function test_the_product_is_saved_in_the_background(): void
    {
        $this->actingAsAdmin();

        $response = $this->putJson($this->url(), $this->familyData(['product_family_name' => ' New <b>name</b> ', 'product_family_status' => 'published', 'product_family_slug' => '']))
            ->assertOk()
            ->assertJsonPath('message', 'New <b>name</b> was saved.')
            ->assertJsonPath('values.product_family_name', 'New <b>name</b>')
            ->assertJsonPath('values.product_family_slug', 'rye-and-co')
            ->assertJsonPath('values.product_family_status', 'published');

        $head = $response->json('fragments.head');
        $this->assertStringContainsString('New &lt;b&gt;name&lt;/b&gt;', $head);
        $this->assertStringContainsString('Published', $head);
        $this->assertStringContainsString('New &lt;b&gt;name', $response->json("fragments.size-{$this->small->product_item_id}-summary"));
        $this->assertDatabaseHas('product_families', ['product_family_name' => 'New <b>name</b>', 'product_family_status' => 'published']);
    }

    public function test_details_are_saved_for_every_size_and_shown_to_staff(): void
    {
        $this->actingAsAdmin();

        $response = $this->putJson($this->url(), $this->familyData([
            'product_family_abv' => '45', 'product_family_country' => 'US', 'meta' => [3 => ['key' => 'Serving suggestion', 'type' => 'text', 'value' => '<b>Neat</b>']],
        ]))->assertOk()
            ->assertJsonPath('values.product_family_abv', '45.00')
            ->assertJsonMissingPath('values.meta');
        $this->assertStringContainsString('name="meta[0][key]"', $response->json('fragments.meta'));
        $this->assertStringContainsString('serving_suggestion', $response->json('fragments.meta'));
        $this->assertStringContainsString('&lt;b&gt;Neat', $response->json('fragments.meta'));

        $this->putJson($this->url(), $this->familyData(['meta' => [['key' => '', 'type' => 'text', 'value' => 'x']]]))->assertJsonValidationErrors('meta.0.key');

        $this->get($this->url())->assertSee('value="45.00"', false)->assertSee('data-row-add', false);
        $this->actingAs(User::factory()->portal()->create());
        $this->get($this->url())->assertSee('serving_suggestion')->assertDontSee('data-row-add', false)->assertDontSee('data-row-remove', false);
    }

    public function test_the_country_is_chosen_by_name_and_stored_as_a_code(): void
    {
        $this->actingAsAdmin();

        $this->get($this->url())->assertSee('data-searchable', false)->assertSee('<option value="GB" >United Kingdom</option>', false);
        $this->putJson($this->url(), $this->familyData(['product_family_country' => 'IN']))->assertOk()->assertJsonPath('values.product_family_country', 'IN');
        $this->assertDatabaseHas('product_families', ['product_family_id' => $this->family->product_family_id, 'product_family_country' => 'IN']);
        $this->get($this->url())->assertSee('<option value="IN" selected>India</option>', false);

        foreach (['India', 'in', 'XX', ['US', 'IN']] as $wrong) {
            $this->putJson($this->url(), $this->familyData(['product_family_country' => $wrong]))->assertJsonValidationErrors('product_family_country');
        }

        $this->putJson($this->url(), $this->familyData(['product_family_country' => '']))->assertOk();
        $this->assertDatabaseHas('product_families', ['product_family_id' => $this->family->product_family_id, 'product_family_country' => null]);
    }

    public function test_an_older_country_that_is_not_in_the_list_is_kept_until_it_is_changed(): void
    {
        $this->actingAsAdmin();
        $this->family->update(['product_family_country' => 'Scotland']);

        $this->get($this->url())->assertSee('<option value="Scotland" selected>Scotland (not in the list)</option>', false);
        $this->putJson($this->url(), $this->familyData())->assertOk();
        $this->assertSame('Scotland', $this->family->refresh()->product_family_country);
    }

    public function test_the_migration_changes_known_names_to_codes(): void
    {
        $expected = ['United States' => 'US', 'us' => 'US', 'US' => 'US', 'mexico' => 'MX', 'UK' => 'GB', 'Scotland' => 'Scotland', 'Curaçao' => 'CW'];
        $ids = array_map(fn (string $country): int => ProductFamily::factory()->create(['product_family_country' => $country])->product_family_id, array_keys($expected));

        (require database_path('migrations/2026_12_31_000200_store_country_codes_in_product_families_table.php'))->up();

        $this->assertSame(array_values($expected), ProductFamily::orderBy('product_family_id')->findMany($ids)->pluck('product_family_country')->all());
        $this->assertNull($this->family->refresh()->product_family_country);
    }

    public function test_a_formatted_description_is_cleaned_and_also_kept_as_plain_text(): void
    {
        $this->actingAsAdmin();
        $html = '<h1>Taste</h1><p onclick="x()"><b>Crisp</b> &amp; <span style="color:red">dry</span></p><ul><li>Lime</li></ul><script>alert(1)</script><a href="javascript:alert(1)">bad</a>';
        $clean = '<h2>Taste</h2><p><strong>Crisp</strong> &amp; dry</p><ul><li>Lime</li></ul>bad';

        $this->putJson($this->url(), $this->familyData(['product_family_description_html' => $html]))->assertOk()
            ->assertJsonPath('values.product_family_description_html', $clean);
        $this->assertDatabaseHas('product_families', [
            'product_family_description_html' => $clean,
            'product_family_description' => "Taste\n\nCrisp & dry\n- Lime\n\nbad",
        ]);
        $this->get($this->url())->assertSee($clean, false)->assertDontSee('alert(1)', false);

        // Plain text, as sent without JavaScript, removes the formatting. An empty editor empties both.
        $this->putJson($this->url(), $this->familyData(['product_family_description' => 'Plain']))->assertOk();
        $this->assertDatabaseHas('product_families', ['product_family_description' => 'Plain', 'product_family_description_html' => null]);
        $this->putJson($this->url(), $this->familyData(['product_family_description_html' => '<p><br></p>']))->assertOk();
        $this->assertDatabaseHas('product_families', ['product_family_description' => null, 'product_family_description_html' => null]);
    }

    public function test_an_unchanged_plain_description_is_not_rewritten(): void
    {
        $this->actingAsAdmin();
        $text = "Rye & \"Co's\" <5%>\r\nsecond line\r\n\r\n\r\nnew paragraph";
        $this->family->update(['product_family_description' => $text]);

        $this->putJson($this->url(), $this->familyData(['product_family_description_html' => $this->family->descriptionHtml()]))->assertOk();

        $this->assertDatabaseHas('product_families', ['product_family_description' => $text, 'product_family_description_html' => null]);
    }

    public function test_a_formatted_description_has_the_same_length_limit(): void
    {
        $this->actingAsAdmin();

        $this->putJson($this->url(), $this->familyData(['product_family_description_html' => '<p>'.str_repeat('é', 10000).'</p>']))->assertOk();
        $this->putJson($this->url(), $this->familyData(['product_family_description_html' => '<p>'.str_repeat('a', 10001).'</p>']))
            ->assertUnprocessable()->assertJsonValidationErrors('product_family_description_html');
        $this->putJson($this->url(), $this->familyData(['product_family_description_html' => ['x']]))->assertJsonValidationErrors('product_family_description_html');
    }

    public function test_errors_are_returned_by_field_and_nothing_is_saved(): void
    {
        $this->actingAsAdmin();

        $this->putJson($this->url(), $this->familyData(['product_family_name' => '', 'product_family_slug' => 'Not a slug']))
            ->assertUnprocessable()->assertJsonValidationErrors(['product_family_name', 'product_family_slug']);
        $this->putJson($this->url($this->small), $this->itemData(['product_item_volume' => 50]))
            ->assertUnprocessable()->assertJsonValidationErrors('product_item_volume');
        $this->assertDatabaseHas('product_families', ['product_family_name' => 'Rye & Co']);
        $this->assertDatabaseHas('product_items', ['product_item_id' => $this->small->product_item_id, 'product_item_volume' => 48]);
    }

    public function test_a_size_is_saved_in_the_background(): void
    {
        $this->actingAsAdmin();

        $response = $this->putJson($this->url($this->small), $this->itemData([
            'product_item_pack_count' => 6, 'product_item_volume' => '', 'product_item_status' => 'published', 'product_item_sort_order' => 30,
        ]))->assertOk()
            ->assertJsonPath('message', '6-pack · 12 oz was saved.')
            ->assertJsonPath('values.product_item_volume', '72.00')
            ->assertJsonPath('order', [$this->large->product_item_id, $this->small->product_item_id]);

        $this->assertStringContainsString('Published', $response->json("fragments.size-{$this->small->product_item_id}-summary"));
    }

    public function test_images_are_added_and_deleted_in_the_background(): void
    {
        $this->actingAsAdmin();
        $size = "size-{$this->small->product_item_id}-images";
        $text = 'This is the image of a size';

        $response = $this->postJson($this->url($this->small).'/images', ['images' => [$this->image('can.jpg')]])->assertOk()
            ->assertJsonPath('message', 'The image was added.');
        $this->assertStringContainsString('can.jpg', $response->json("fragments.{$size}"));
        // The product has no images of its own, so it shows the one of the size.
        $this->assertStringContainsString($text, $response->json('fragments.images'));

        $response = $this->postJson($this->url().'/images', ['images' => [$this->image('own.jpg')]])->assertOk();
        $this->assertStringContainsString('own.jpg', $response->json('fragments.images'));
        $this->assertStringNotContainsString($text, $response->json('fragments.images'));

        $response = $this->deleteJson($this->url().'/images/'.$this->family->images()->sole()->id)->assertOk()->assertJsonPath('message', 'own.jpg was deleted.');
        $this->assertStringContainsString($text, $response->json('fragments.images'));
        $response = $this->deleteJson($this->url($this->small).'/images/'.$this->small->images()->sole()->id)->assertOk();
        $this->assertStringNotContainsString('can.jpg', $response->json("fragments.{$size}").$response->json('fragments.images'));

        $this->postJson($this->url().'/images', ['images' => [UploadedFile::fake()->create('notes.pdf', 5)]])
            ->assertUnprocessable()->assertJsonValidationErrors('images.0');
        $this->assertDatabaseCount('media', 0);
    }

    public function test_the_edit_address_leads_to_the_product_page(): void
    {
        $this->actingAsAdmin();

        $this->get($this->url().'/edit')->assertRedirect($this->url());
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::Admin)->create());
    }

    private function url(?ProductItem $item = null): string
    {
        return "/portal/products/{$this->family->product_family_id}".($item ? "/items/{$item->product_item_id}" : '');
    }

    private function image(string $name = 'bottle.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 40, 60);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function familyData(array $changes = []): array
    {
        return $changes + $this->family->only([
            'department_id', 'category_id', 'brand_id', 'product_family_name', 'product_family_slug',
            'product_family_description', 'product_family_tasting_notes', 'product_family_status',
            'product_family_abv', 'product_family_ibu', 'product_family_thc_mg', 'product_family_country', 'product_family_state', 'product_family_region', 'product_family_varietal', 'product_family_style', 'product_family_origin', 'product_family_brewery', 'product_family_subtype', 'product_family_age_years',
        ]);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function itemData(array $changes = []): array
    {
        return $changes + collect($this->small->refresh()->toArray())
            ->except(['product_item_id', 'product_family_id', 'product_item_gtin', 'product_item_created_at', 'product_item_updated_at'])->all();
    }
}
