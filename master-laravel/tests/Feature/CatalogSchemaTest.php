<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\Option;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductItemMeta;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogSchemaTest extends TestCase
{
    use RefreshDatabase;

    private const TABLES = [
        'departments', 'categories', 'brands', 'brand_department', 'product_families',
        'product_items', 'product_barcodes', 'product_item_meta', 'options',
    ];

    public function test_product_relationships_work_in_both_directions(): void
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $family = ProductFamily::factory()->inCategory($category)->for($brand)->create();
        $item = ProductItem::factory()->for($family, 'family')->create();
        $barcode = ProductBarcode::factory()->for($item, 'item')->create();
        $meta = ProductItemMeta::factory()->for($item, 'item')->create();

        $this->assertTrue($barcode->fresh()->item->is($item));
        $this->assertTrue($meta->fresh()->item->is($item));
        $this->assertTrue($item->fresh()->family->is($family));
        $this->assertTrue($family->fresh()->category->is($category));
        $this->assertTrue($family->fresh()->brand->is($brand));
        $this->assertTrue($family->fresh()->department->is($category->department));

        $department = $category->department;
        $this->assertTrue($department->categories->contains($category));
        $this->assertTrue($department->productFamilies->contains($family));
        $this->assertTrue($category->productFamilies->contains($family));
        $this->assertTrue($brand->productFamilies->contains($family));
        $this->assertTrue($family->items->contains($item));
        $this->assertTrue($item->barcodes->contains($barcode));
        $this->assertTrue($item->meta->contains($meta));
    }

    public function test_categories_can_be_nested(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->childOf($parent)->create();

        $this->assertTrue($child->fresh()->parent->is($parent));
        $this->assertTrue($parent->children->contains($child));
        $this->assertSame($parent->category_path.'/'.$child->category_slug, $child->category_path);
    }

    public function test_a_brand_can_belong_to_several_departments(): void
    {
        $brand = Brand::factory()->create();
        $departments = Department::factory()->count(2)->create();
        $brand->departments()->sync($departments);

        $this->assertCount(2, $brand->fresh()->departments);
        $this->assertTrue($departments[0]->brands->contains($brand));

        $this->expectException(UniqueConstraintViolationException::class);
        $brand->departments()->attach($departments[0]);
    }

    public function test_new_records_have_the_documented_defaults(): void
    {
        foreach ([ProductFamily::factory()->create(), ProductFamily::factory()->create()->fresh()] as $family) {
            $this->assertSame(ProductStatus::Draft, $family->product_family_status);
        }

        $item = ProductItem::factory()->create();
        $this->assertSame(1, $item->product_item_pack_count);
        $this->assertSame(ProductStatus::Draft, $item->fresh()->product_item_status);

        // Insert without a model, so the database's own defaults are checked too.
        DB::table('product_barcodes')->insert(['product_item_id' => $item->getKey(), 'product_barcode_code_raw' => '1234']);
        $barcode = ProductBarcode::sole();
        $this->assertSame('unit', $barcode->product_barcode_kind);
        $this->assertSame('bottlepos', $barcode->product_barcode_source);

        DB::table('brands')->insert(['brand_name' => 'Test', 'brand_slug' => 'test']);
        $this->assertTrue(Brand::sole()->brand_is_active);
    }

    public function test_custom_timestamp_columns_are_filled_in_utc(): void
    {
        $this->travelTo('2026-07-01 12:00:00');
        $department = Department::factory()->create();
        $option = Option::create(['option_key' => 'test', 'option_value' => 'value']);
        $this->travelTo('2026-07-01 13:00:00');
        $department->update(['department_name' => 'Changed']);

        $row = DB::table('departments')->first();
        $this->assertSame('2026-07-01 12:00:00', $row->department_created_at);
        $this->assertSame('2026-07-01 13:00:00', $row->department_updated_at);
        $this->assertSame('2026-07-01 12:00:00', $option->fresh()->option_created_at->toDateTimeString());
    }

    #[DataProvider('duplicates')]
    public function test_duplicates_are_refused(Closure $create): void
    {
        $create();

        $this->expectException(UniqueConstraintViolationException::class);
        $create();
    }

    public static function duplicates(): array
    {
        return [
            'department slug' => [fn () => Department::factory()->create(['department_slug' => 'same'])],
            'brand slug' => [fn () => Brand::factory()->create(['brand_slug' => 'same'])],
            'product family slug' => [fn () => ProductFamily::factory()->create(['product_family_slug' => 'same'])],
            'product item GTIN' => [fn () => ProductItem::factory()->create(['product_item_gtin' => '00200000000015'])],
            'barcode GTIN-14' => [fn () => ProductBarcode::factory()->create(['product_barcode_gtin14' => '00200000000015'])],
            'option key' => [fn () => Option::create(['option_key' => 'same'])],
            'category path in a department' => [fn () => Category::factory()->create([
                'department_id' => Department::first() ?? Department::factory(),
                'category_path' => 'same',
            ])],
        ];
    }

    public function test_values_that_may_repeat_are_accepted(): void
    {
        // The same category path in two departments.
        Category::factory()->count(2)->create(['category_slug' => 'other', 'category_path' => 'other']);
        // Items without a GTIN, and store codes that are not a GTIN.
        ProductItem::factory()->count(2)->create(['product_item_gtin' => null]);
        ProductBarcode::factory()->count(2)->create(['product_barcode_code_raw' => '1234', 'product_barcode_gtin14' => null]);

        $this->assertSame(2, Category::where('category_path', 'other')->count());
        $this->assertSame(2, ProductItem::whereNull('product_item_gtin')->count());
        $this->assertSame(2, ProductBarcode::where('product_barcode_code_raw', '1234')->count());
    }

    public function test_item_meta_keeps_repeated_keys_and_value_types(): void
    {
        $item = ProductItem::factory()->create();
        $item->addMeta('flavor', 'Añejo');
        $item->addMeta('flavor', 'Oak');
        $item->addMeta('ingredients', ['A', 'B']);
        $item->addMeta('empty', null);

        $this->assertSame(['Añejo', 'Oak'], $item->meta()->where('product_item_meta_key', 'flavor')->orderBy('product_item_meta_id')->get()->pluck('product_item_meta_value')->all());
        $this->assertSame(['A', 'B'], $item->meta()->where('product_item_meta_key', 'ingredients')->sole()->product_item_meta_value);
        $this->assertNull($item->meta()->where('product_item_meta_key', 'empty')->sole()->product_item_meta_value);
        $this->assertDatabaseHas('product_item_meta', ['product_item_meta_value' => '"Añejo"']);
    }

    #[DataProvider('recordsInUse')]
    public function test_records_in_use_cannot_be_deleted(Closure $create): void
    {
        $record = $create();

        $this->expectException(QueryException::class);
        $record->delete();
    }

    public static function recordsInUse(): array
    {
        return [
            'department with a category' => [fn () => Category::factory()->create()->department],
            'department with a product' => [fn () => ProductFamily::factory()->create()->department],
            'category with a subcategory' => [fn () => Category::factory()->childOf(Category::factory()->create())->create()->parent],
            'category with a product' => [fn () => ProductFamily::factory()->inCategory(Category::factory()->create())->create()->category],
            'brand with a product' => [fn () => ProductFamily::factory()->for(Brand::factory())->create()->brand],
            'family with an item' => [fn () => ProductItem::factory()->create()->family],
        ];
    }

    public function test_deleting_an_item_removes_its_barcodes_and_meta(): void
    {
        $item = ProductItem::factory()->has(ProductBarcode::factory(), 'barcodes')->create();
        $item->addMeta('flavor', 'Oak');

        $item->delete();

        $this->assertDatabaseEmpty('product_barcodes');
        $this->assertDatabaseEmpty('product_item_meta');
    }

    public function test_mysql_tables_use_innodb_and_the_required_collation(): void
    {
        $this->requireMySql();

        $tables = collect(Schema::getTables(Schema::getCurrentSchemaName()))->keyBy('name');

        foreach (self::TABLES as $name) {
            $this->assertSame('InnoDB', $tables[$name]['engine'], $name);
            $this->assertSame('utf8mb4_unicode_ci', $tables[$name]['collation'], $name);
        }

        $value = collect(Schema::getColumns('product_item_meta'))->firstWhere('name', 'product_item_meta_value');
        $this->assertSame('longtext', $value['type_name']);
        $this->assertSame('utf8mb4_bin', $value['collation']);
    }

    public function test_mysql_refuses_meta_that_is_not_json(): void
    {
        $this->requireMySql();
        $item = ProductItem::factory()->create();

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('product_item_meta_value_json');
        DB::table('product_item_meta')->insert([
            'product_item_id' => $item->getKey(),
            'product_item_meta_key' => 'bad',
            'product_item_meta_value' => 'not json',
        ]);
    }

    private function requireMySql(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Only applies to MySQL.');
        }
    }
}
