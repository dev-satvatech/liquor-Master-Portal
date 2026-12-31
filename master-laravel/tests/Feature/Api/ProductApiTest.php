<?php

namespace Tests\Feature\Api;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ProductApiTest extends ApiTestCase
{
    private const UPC = '012345678905';

    private const CASE_GTIN = '10012345678902';

    private Category $category;

    private Brand $brand;

    private ProductFamily $family;

    private ProductItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsWebsite();
        $this->category = Category::factory()->create();
        $this->brand = Brand::factory()->create();
        $this->family = ProductFamily::factory()->published()->inCategory($this->category)->create(['brand_id' => $this->brand->brand_id, 'product_family_name' => 'Demo Lager']);
        $this->item = $this->item(['product_item_gtin' => '00'.self::UPC]);
        ProductBarcode::factory()->for($this->item, 'item')->create(['product_barcode_code_raw' => self::UPC, 'product_barcode_gtin14' => '00'.self::UPC]);
        ProductBarcode::factory()->for($this->item, 'item')->create([
            'product_barcode_code_raw' => self::CASE_GTIN, 'product_barcode_gtin14' => self::CASE_GTIN, 'product_barcode_kind' => 'case',
        ]);
    }

    public function test_product_response(): void
    {
        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        Storage::fake('local');
        $this->travelTo('2026-12-01 10:00:00');
        $this->family->update([
            'product_family_tasting_notes' => 'Crisp', 'product_family_abv' => 4.6, 'product_family_country' => 'United States', 'product_family_style' => 'Lager',
        ]);
        $this->travelTo('2026-12-02 10:00:00');
        $this->item->update([
            'product_item_volume' => 72, 'product_item_volume_unit' => 'oz', 'product_item_single_volume' => 12.5, 'product_item_single_volume_unit' => 'oz',
            'product_item_pack_count' => 6, 'product_item_container' => 'can',
        ]);
        $this->family->addMeta('flavor', 'Lime');
        $this->family->addMeta('flavor', ['a', 'b']);
        ProductBarcode::factory()->for($this->item, 'item')->create(['product_barcode_code_raw' => 'STORE-1', 'product_barcode_gtin14' => null]);
        $logo = $this->brand->addMedia(UploadedFile::fake()->image('logo.png', 40, 40))->toMediaCollection('logo');
        $second = $this->item->addMedia(UploadedFile::fake()->image('second.jpg', 40, 40))->toMediaCollection('images');
        $first = $this->item->addMedia(UploadedFile::fake()->image('first.jpg', 40, 40))->toMediaCollection('images');
        Media::setNewOrder([$first->id, $second->id]);
        $familyImage = $this->family->addMedia(UploadedFile::fake()->image('family.jpg', 40, 40))->toMediaCollection('images');
        $image = fn (Media $media): array => ['id' => $media->id, 'thumb_url' => $media->getFullUrl('thumb'), 'large_url' => $media->getFullUrl('large')];

        $response = $this->get('/api/v1/products/'.self::UPC)->assertOk()->assertExactJson(['data' => [
            'id' => $this->item->product_item_id,
            'title' => 'Demo Lager, 6 × 12.5 oz',
            'gtin' => '00'.self::UPC,
            'barcodes' => [
                ['code' => self::UPC, 'gtin' => '00'.self::UPC, 'kind' => 'unit'],
                ['code' => self::CASE_GTIN, 'gtin' => self::CASE_GTIN, 'kind' => 'case'],
            ],
            'matched' => [['code' => self::UPC, 'kind' => 'unit']],
            'volume' => ['value' => 72, 'unit' => 'oz'],
            'single_volume' => ['value' => 12.5, 'unit' => 'oz'],
            'pack_count' => 6,
            'pack_note' => null,
            'container' => 'can',
            'abv' => 4.6,
            'ibu' => null,
            'thc_mg' => null,
            'age_years' => null,
            'country' => 'United States',
            'state' => null,
            'region' => null,
            'origin' => null,
            'varietal' => null,
            'style' => 'Lager',
            'brewery' => null,
            'subtype' => null,
            'details' => [['name' => 'flavor', 'value' => 'Lime'], ['name' => 'flavor', 'value' => ['a', 'b']]],
            'images' => [$image($first), $image($second)],
            'family' => [
                'id' => $this->family->product_family_id,
                'name' => 'Demo Lager',
                'slug' => $this->family->product_family_slug,
                'description' => null,
                'description_html' => null,
                'tasting_notes' => 'Crisp',
                'images' => [$image($familyImage)],
            ],
            'department' => ['id' => $this->category->department_id, 'name' => $this->category->department->department_name, 'slug' => $this->category->department->department_slug],
            'category' => ['id' => $this->category->category_id, 'name' => $this->category->category_name, 'slug' => $this->category->category_slug],
            'brand' => ['id' => $this->brand->brand_id, 'name' => $this->brand->brand_name, 'slug' => $this->brand->brand_slug, 'logo' => $image($logo)],
            'updated_at' => '2026-12-02T10:00:00Z',
        ]]);
        $this->assertStringNotContainsString($first->file_name, $response->getContent());
    }

    public function test_the_description_is_sent_as_plain_text_and_as_html(): void
    {
        $this->family->update(['product_family_description' => "Rye & malt\n\nCrisp"]);
        $this->get('/api/v1/products/'.self::UPC)
            ->assertJsonPath('data.family.description', "Rye & malt\n\nCrisp")
            ->assertJsonPath('data.family.description_html', '<p>Rye &amp; malt</p><p>Crisp</p>');

        $this->family->update(['product_family_description_html' => '<p><strong>Rye</strong><script>x</script></p>']);
        $this->get('/api/v1/products/'.self::UPC)->assertJsonPath('data.family.description_html', '<p><strong>Rye</strong></p>');
    }

    #[TestWith(['012345678905', 'unit'])]
    #[TestWith(['0012345678905', 'unit'])]
    #[TestWith(['00012345678905', 'unit'])]
    #[TestWith(['0%2012345-67890%205', 'unit'])]
    #[TestWith(['10012345678902', 'case'])]
    public function test_every_form_of_a_barcode_finds_the_item(string $code, string $kind): void
    {
        $this->get("/api/v1/products/{$code}")->assertOk()
            ->assertJsonPath('data.id', $this->item->product_item_id)
            ->assertJsonPath('data.matched', [['code' => rawurldecode($code), 'kind' => $kind]]);
    }

    #[TestWith(['012345678906', 422])]
    #[TestWith(['01234567890', 422])]
    #[TestWith(['STORE-1', 422])]
    #[TestWith(['4006381333931', 404])]
    public function test_a_code_without_a_product(string $code, int $status): void
    {
        ProductBarcode::factory()->for($this->item, 'item')->create(['product_barcode_code_raw' => 'STORE-1', 'product_barcode_gtin14' => null]);

        $this->get("/api/v1/products/{$code}")->assertStatus($status)
            ->assertJsonPath('error.code', $status === 422 ? 'invalid_request' : 'not_found');
    }

    public function test_several_products_by_code(): void
    {
        // Only on the item, as an import could leave it.
        $other = $this->item(['product_item_gtin' => '04006381333931']);

        $response = $this->get('/api/v1/products?codes='.self::UPC.','.self::CASE_GTIN.',4006381333931,012345678906,STORE-1,96385074')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $this->item->product_item_id)
            ->assertJsonPath('data.0.matched', [['code' => self::UPC, 'kind' => 'unit'], ['code' => self::CASE_GTIN, 'kind' => 'case']])
            ->assertJsonPath('data.1.id', $other->product_item_id)
            ->assertJsonPath('data.1.matched', [['code' => '4006381333931', 'kind' => 'unit']])
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 100, 'total' => 2, 'last_page' => 1, 'not_found' => ['012345678906', 'STORE-1', '96385074']]);

        $other->update(['product_item_status' => ProductStatus::Draft]);
        $this->get('/api/v1/products?codes=4006381333931')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.not_found', ['4006381333931']);
    }

    public function test_several_products_by_id_and_all_products(): void
    {
        $others = collect(range(1, 3))->map(fn (): int => $this->item()->product_item_id);
        $draft = $this->item(['product_item_status' => ProductStatus::Draft])->product_item_id;

        $this->get("/api/v1/products?ids={$others[2]},{$others[0]},{$draft}")->assertOk()
            ->assertJsonPath('data.*.id', [$others[0], $others[2]])
            ->assertJsonPath('meta.not_found', [$draft])
            ->assertJsonMissingPath('data.0.matched');

        $this->get('/api/v1/products?per_page=3')->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 3, 'total' => 4, 'last_page' => 2])
            ->assertJsonMissingPath('data.0.matched');
        $this->get('/api/v1/products?per_page=3&page=2')->assertOk()->assertJsonPath('data.*.id', [$others[2]]);
    }

    public function test_filters(): void
    {
        $child = Category::factory()->childOf($this->category)->create();
        // Starts with the same text, but is not below the category.
        $lookalike = Category::factory()->for($this->category->department)->create(['category_path' => $this->category->category_path.'-2']);
        $inChild = $this->itemIn($child);
        $inLookalike = $this->itemIn($lookalike);
        $elsewhere = $this->itemIn(Category::factory()->create());
        $own = $this->item->product_item_id;
        $departmentId = $this->category->department_id;

        foreach ([
            "department={$departmentId}" => [$own, $inChild, $inLookalike],
            "category={$this->category->category_id}" => [$own, $inChild],
            "category={$child->category_id}" => [$inChild],
            "brand={$this->brand->brand_id}" => [$own],
            "department={$departmentId}&brand={$this->brand->brand_id}" => [$own],
            'category=999999' => [],
            'brand=999999' => [],
            '' => [$own, $inChild, $inLookalike, $elsewhere],
        ] as $query => $ids) {
            $this->get("/api/v1/products?{$query}")->assertOk()->assertJsonPath('data.*.id', $ids)->assertJsonPath('meta.total', count($ids));
        }
    }

    #[TestWith(['codes='])]
    #[TestWith(['codes[][]=1'])]
    #[TestWith(['codes=123456789012345678901234567890123'])]
    #[TestWith(['brand='])]
    #[TestWith(['brand=x'])]
    #[TestWith(['category[]=1'])]
    #[TestWith(['ids=1&codes=012345678905'])]
    #[TestWith(['ids=1&brand=1'])]
    #[TestWith(['codes=012345678905&category=1'])]
    public function test_wrong_parameters_are_refused(string $query): void
    {
        $this->get("/api/v1/products?{$query}")->assertUnprocessable()->assertJsonPath('error.code', 'invalid_request');
    }

    public function test_drafts_are_hidden(): void
    {
        $this->item->update(['product_item_status' => ProductStatus::Draft]);
        $this->assertHidden();

        $this->item->update(['product_item_status' => ProductStatus::Published]);
        $this->family->update(['product_family_status' => ProductStatus::Draft]);
        $this->assertHidden();
    }

    public function test_an_inactive_department_or_category_hides_its_products(): void
    {
        $child = Category::factory()->childOf($this->category)->create();
        $this->family->update(['category_id' => $child->category_id]);
        $this->get('/api/v1/products/'.self::UPC)->assertOk();

        $this->category->update(['category_is_active' => false]);
        $this->assertHidden();

        $this->family->update(['category_id' => null]);
        $this->get('/api/v1/products/'.self::UPC)->assertOk()->assertJsonPath('data.category', null);

        $this->category->department->update(['department_is_active' => false]);
        $this->assertHidden();
    }

    public function test_products_of_an_inactive_brand_are_sent_without_the_brand(): void
    {
        $this->brand->update(['brand_is_active' => false]);

        $this->get('/api/v1/products/'.self::UPC)->assertOk()->assertJsonPath('data.brand', null);
        $this->get("/api/v1/products?brand={$this->brand->brand_id}")->assertOk()->assertJsonCount(0, 'data');
        $this->get("/api/v1/brands/{$this->brand->brand_id}")->assertNotFound();
    }

    public function test_the_number_of_queries_does_not_grow_with_the_number_of_products(): void
    {
        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        Storage::fake('local');
        $addImage = fn (ProductItem $item) => $item->addMedia(UploadedFile::fake()->image('a.jpg', 40, 40))->toMediaCollection('images');
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/api/v1/products')->assertOk();

            return count(DB::getQueryLog());
        };
        $addImage($this->item);
        $count();
        $one = $count();

        foreach (range(1, 4) as $ignored) {
            $family = ProductFamily::factory()->published()->inCategory(Category::factory()->create())->create(['brand_id' => Brand::factory()]);
            $addImage(ProductItem::factory()->published()->for($family, 'family')->create());
        }

        $this->assertSame($one, $count());
    }

    private function assertHidden(): void
    {
        $this->get('/api/v1/products/'.self::UPC)->assertNotFound();
        $this->get('/api/v1/products?codes='.self::UPC)->assertOk()->assertJsonCount(0, 'data');
        $this->get("/api/v1/products?ids={$this->item->product_item_id}")->assertOk()->assertJsonCount(0, 'data');
        $this->get('/api/v1/products')->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function item(array $attributes = []): ProductItem
    {
        return ProductItem::factory()->published()->for($this->family, 'family')->create($attributes);
    }

    private function itemIn(Category $category): int
    {
        return ProductItem::factory()->published()
            ->for(ProductFamily::factory()->published()->inCategory($category), 'family')
            ->create()->product_item_id;
    }
}
