<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductFamilyMeta;
use App\Models\ProductItem;
use App\Services\Catalog\GtinNormalizer;
use App\Services\Catalog\PublishedCatalog;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_products_to_every_category_on_an_empty_database(): void
    {
        $this->artisan('db:seed', ['--class' => 'ProductSeeder'])->assertSuccessful();

        $this->assertDatabaseCount('product_families', 162);
        $this->assertDatabaseCount('product_items', 216);
        $this->assertDatabaseCount('product_barcodes', 216);
        $this->assertSame([6], Category::withCount('productFamilies')->pluck('product_families_count')->unique()->values()->all());

        foreach (['wine', 'thc'] as $key) {
            $department = Department::firstWhere('department_key', $key);
            $this->assertSame(6, ProductFamily::whereBelongsTo($department, 'department')->whereNull('category_id')->count());
        }

        $this->assertSame(216, app(PublishedCatalog::class)->products()->count());
    }

    public function test_every_product_is_complete_and_marked_as_test_data(): void
    {
        $this->seed(ProductSeeder::class);

        foreach (ProductItem::with(['family.category', 'family.meta', 'barcodes'])->get() as $item) {
            $title = $item->title();
            $family = $item->family;
            $barcode = $item->barcodes->sole();

            $this->assertStringStartsWith('test-', $family->product_family_slug);
            $this->assertStringStartsWith(ProductSeeder::NOTE, $family->product_family_description);
            $this->assertTrue($family->brand_id !== null || str_starts_with($family->product_family_name, 'Sample '), $title);
            $this->assertTrue($family->category === null || $family->category->department_id === $family->department_id, $title);
            $this->assertSame([ProductStatus::Published, ProductStatus::Published], [$family->product_family_status, $item->product_item_status]);

            $this->assertStringStartsWith('0020', $item->product_item_gtin);
            $this->assertSame($item->product_item_gtin, app(GtinNormalizer::class)->normalize($barcode->product_barcode_code_raw));
            $this->assertSame([$item->product_item_gtin, 'unit', 'seeder'], [$barcode->product_barcode_gtin14, $barcode->product_barcode_kind, $barcode->product_barcode_source]);

            $this->assertNotNull($item->sizeLabel(), $title);
            $this->assertNotNull($item->product_item_container, $title);
            $this->assertSame($item->product_item_volume === null, $item->product_item_volume_unit === null, $title);

            if ($item->product_item_single_volume !== null) {
                $this->assertEqualsWithDelta($item->product_item_pack_count * $item->product_item_single_volume, $item->product_item_volume, 0.001, $title);
            }

            // Nothing is guessed about a real product.
            if ($family->brand_id !== null) {
                $this->assertSame([null, null, null], [$family->product_family_abv, $family->product_family_country, $family->product_family_thc_mg], $title);
            }
        }

        $this->assertSame(216, ProductItem::with('family')->get()->map->title()->unique()->count());
        $this->assertSame(['Cinnamon', 'Vanilla'], ProductFamilyMeta::where('product_family_meta_key', 'flavor')
            ->whereRelation('family', 'product_family_name', 'Sample Spiced Rum')->orderBy('product_family_meta_id')->pluck('product_family_meta_value')->all());
    }

    public function test_running_it_again_adds_nothing_and_keeps_portal_edits(): void
    {
        $this->seed(ProductSeeder::class);
        $renamed = ProductFamily::firstWhere('product_family_slug', 'test-ipa-hazy-ipa');
        $renamed->update(['product_family_slug' => 'my-hazy-ipa', 'product_family_name' => 'My Hazy IPA']);
        $changed = ProductBarcode::firstWhere('product_barcode_gtin14', '00200000000011');
        $this->assertNotNull($changed);
        $changed->item->update(['product_item_gtin' => null, 'product_item_status' => ProductStatus::Draft]);
        $changed->delete();
        $meta = ProductFamilyMeta::count();

        $this->seed(ProductSeeder::class);

        $this->assertDatabaseCount('product_families', 162);
        $this->assertDatabaseCount('product_items', 216);
        $this->assertDatabaseCount('product_barcodes', 215);
        $this->assertDatabaseCount('product_family_meta', $meta);
        $this->assertSame('My Hazy IPA', $renamed->refresh()->product_family_name);
        $this->assertSame(ProductStatus::Draft, $changed->item->refresh()->product_item_status);
    }

    public function test_a_deleted_product_is_added_again_with_the_same_barcode(): void
    {
        $this->seed(ProductSeeder::class);
        $family = ProductFamily::firstWhere('product_family_slug', 'test-stout-guinness-draught');
        $gtins = $family->items()->pluck('product_item_gtin')->all();
        $family->items()->delete();
        $family->delete();

        $this->seed(ProductSeeder::class);

        $this->assertDatabaseCount('product_families', 162);
        $this->assertSame($gtins, ProductFamily::firstWhere('product_family_slug', 'test-stout-guinness-draught')->items()->pluck('product_item_gtin')->all());
    }

    public function test_it_adds_nothing_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--class' => 'ProductSeeder', '--force' => true])
            ->expectsOutputToContain('Sample products are not added in production.')
            ->assertSuccessful();

        $this->assertDatabaseCount('departments', 0);
        $this->assertDatabaseCount('product_families', 0);
    }
}
