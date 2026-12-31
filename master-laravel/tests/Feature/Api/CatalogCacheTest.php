<?php

namespace Tests\Feature\Api;

use App\Enums\ProductStatus;
use App\Models\ApiRequestLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\Option;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\Catalog\CatalogCache;
use App\Services\ProductFamilyService;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;

class CatalogCacheTest extends ApiTestCase
{
    private const UPC = '012345678905';

    private Brand $brand;

    private Category $category;

    private ProductFamily $family;

    private ProductItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->category = Category::factory()->create();
        $this->brand = Brand::factory()->create(['brand_name' => 'Before']);
        $this->family = ProductFamily::factory()->published()->inCategory($this->category)->create(['brand_id' => $this->brand->brand_id]);
        $this->item = ProductItem::factory()->published()->for($this->family, 'family')->create(['product_item_gtin' => '00'.self::UPC]);
        ProductBarcode::factory()->for($this->item, 'item')->create(['product_barcode_code_raw' => self::UPC, 'product_barcode_gtin14' => '00'.self::UPC]);
        $this->family->addMeta('flavor', 'Lime');
    }

    public function test_the_cache_is_off_until_it_is_turned_on(): void
    {
        $this->actingAsWebsite();
        $this->assertFalse(config('portal.cache.enabled'));

        $this->get('/api/v1/brands')->assertJsonPath('data.0.name', 'Before');
        $this->changeUnnoticed();
        $this->get('/api/v1/brands')->assertJsonPath('data.0.name', 'After');
    }

    public function test_the_config_counts_until_the_setting_is_saved(): void
    {
        $cache = app(CatalogCache::class);
        config(['portal.cache.enabled' => true]);
        $this->assertTrue($cache->isEnabled());

        $cache->setEnabled(false);
        $this->assertFalse($cache->isEnabled());

        config(['portal.cache.enabled' => false]);
        $cache->setEnabled(true);
        $this->assertTrue($cache->isEnabled());
    }

    #[TestWith(['/api/v1/products'])]
    #[TestWith(['/api/v1/products/'.self::UPC])]
    #[TestWith(['/api/v1/products?codes='.self::UPC.',2'])]
    #[TestWith(['/api/v1/brands'])]
    #[TestWith(['/api/v1/departments'])]
    #[TestWith(['/api/v1/categories'])]
    public function test_a_cached_response_is_the_same_and_does_not_read_the_catalog(string $path): void
    {
        $this->actingAsWebsite();
        $without = $this->get($path)->assertOk();
        $this->turnOn();
        $first = $this->get($path)->assertOk();

        DB::enableQueryLog();
        $second = $this->get($path)->assertOk();
        $queries = implode(' ', array_column(DB::getQueryLog(), 'query'));

        $this->assertSame($without->getContent(), $first->getContent());
        $this->assertSame($without->getContent(), $second->getContent());
        $this->assertSame($without->headers->get('Content-Type'), $second->headers->get('Content-Type'));
        $this->assertDoesNotMatchRegularExpression('/product_|brands|departments|categories|media/', $queries);
    }

    public function test_different_requests_do_not_share_a_response(): void
    {
        $this->actingAsWebsite();
        Brand::factory()->count(2)->create();
        $other = ProductItem::factory()->published()->create();
        $paths = [
            '/api/v1/brands', '/api/v1/brands?per_page=1', '/api/v1/brands?per_page=1&page=2', "/api/v1/brands?ids={$this->brand->brand_id}",
            "/api/v1/brands/{$this->brand->brand_id}", "/api/v1/departments/{$this->category->department_id}", "/api/v1/categories/{$this->category->category_id}",
            '/api/v1/products', "/api/v1/products?ids={$other->product_item_id}", "/api/v1/products?brand={$this->brand->brand_id}",
            "/api/v1/products?department={$other->family->department_id}", "/api/v1/products?category={$this->category->category_id}",
            '/api/v1/products?codes='.self::UPC, '/api/v1/products/'.self::UPC, '/api/v1/products/00'.self::UPC,
        ];
        $expected = array_map(fn (string $path): string => $this->get($path)->assertOk()->getContent(), $paths);

        $this->turnOn();

        foreach ([1, 2] as $round) {
            $this->assertSame($expected, array_map(fn (string $path): string => $this->get($path)->assertOk()->getContent(), $paths));
        }
    }

    public function test_values_in_a_request_body_do_not_change_the_response_of_the_address(): void
    {
        $this->actingAsWebsite();
        Brand::factory()->create();
        $this->turnOn();

        $this->json('GET', '/api/v1/brands', ['ids' => [(string) $this->brand->brand_id]])->assertOk()->assertJsonCount(1, 'data');
        $this->get('/api/v1/brands')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_the_access_of_a_website_is_checked_on_every_request(): void
    {
        $this->turnOn();
        $client = $this->actingAsWebsite();
        $this->get('/api/v1/brands')->assertOk();

        $client->update(['ends_on' => now()->subDays(2)->toDateString(), 'starts_on' => now()->subDays(9)->toDateString()]);
        $this->get('/api/v1/brands')->assertForbidden()->assertJsonPath('error.code', 'access_expired');

        $this->actingAsWebsite();
        $this->get('/api/v1/brands')->assertOk();
        $this->withToken('lmp_wrong')->get('/api/v1/brands')->assertUnauthorized();

        $this->assertSame([200, 403, 200, 401], ApiRequestLog::orderBy('id')->pluck('status')->all());
    }

    public function test_the_request_limit_counts_cached_responses(): void
    {
        config(['portal.api.limits.requests_per_minute' => 2]);
        $this->turnOn();
        $this->actingAsWebsite();

        $this->get('/api/v1/brands')->assertOk();
        $this->get('/api/v1/brands')->assertOk();
        $this->get('/api/v1/brands')->assertTooManyRequests();
    }

    public function test_a_missing_record_is_not_kept(): void
    {
        $this->turnOn();
        $this->actingAsWebsite();
        $id = $this->brand->brand_id + 1;

        $this->get("/api/v1/brands/{$id}")->assertNotFound();
        DB::table('brands')->insert(['brand_id' => $id, 'brand_name' => 'New', 'brand_slug' => 'new', 'brand_is_active' => true]);
        $this->get("/api/v1/brands/{$id}")->assertOk();
    }

    /**
     * @param  Closure(self): mixed  $change
     */
    #[DataProvider('catalogChanges')]
    public function test_a_catalog_change_shows_at_once(Closure $change): void
    {
        $this->actingAsWebsite();
        $image = $this->item->addMedia(UploadedFile::fake()->image('a.jpg', 40, 40))->toMediaCollection('images');
        $this->assertNotNull($image->id);
        $this->turnOn();
        $before = $this->get('/api/v1/products')->assertOk()->getContent();

        $change($this);

        $after = $this->get('/api/v1/products')->assertOk()->getContent();
        app(CatalogCache::class)->setEnabled(false);
        $this->assertNotSame($before, $after);
        $this->assertSame($this->get('/api/v1/products')->getContent(), $after);
    }

    /**
     * @return array<string, array{Closure(self): mixed}>
     */
    public static function catalogChanges(): array
    {
        return [
            'department' => [fn (self $test) => Department::first()->update(['department_name' => 'Changed'])],
            'category' => [fn (self $test) => $test->category->update(['category_is_active' => false])],
            'brand' => [fn (self $test) => $test->brand->update(['brand_name' => 'Changed'])],
            'family' => [fn (self $test) => $test->family->update(['product_family_name' => 'Changed'])],
            'item to draft' => [fn (self $test) => $test->item->update(['product_item_status' => ProductStatus::Draft])],
            'deleted item' => [fn (self $test) => $test->item->delete()],
            'new item' => [fn (self $test) => ProductItem::factory()->published()->for($test->family, 'family')->create()],
            'barcode' => [fn (self $test) => $test->item->barcodes()->first()->delete()],
            'new image' => [fn (self $test) => $test->family->addMedia(UploadedFile::fake()->image('b.jpg', 40, 40))->toMediaCollection('images')],
            'deleted image' => [fn (self $test) => $test->item->images()->first()->delete()],
            'new detail' => [fn (self $test) => $test->family->addMeta('flavor', 'Cherry')],
            'only details removed' => [fn (self $test) => app(ProductFamilyService::class)->save($test->family, ['department_id' => $test->family->department_id], [])],
        ];
    }

    public function test_a_transaction_clears_the_cache_once_and_only_after_the_commit(): void
    {
        $this->turnOn();
        $version = $this->version();

        DB::transaction(function () use ($version): void {
            $this->brand->update(['brand_name' => 'One']);
            $this->family->update(['product_family_name' => 'Two']);
            $this->assertSame($version, $this->version());
            DB::enableQueryLog();
        });

        $this->assertNotSame($version, $this->version());
        $this->assertCount(1, array_filter(array_column(DB::getQueryLog(), 'query'), fn (string $query): bool => str_starts_with($query, 'insert into')));
    }

    public function test_a_change_after_a_rolled_back_one_still_clears_the_cache(): void
    {
        $this->turnOn();
        $version = $this->version();

        rescue(fn () => DB::transaction(function (): never {
            $this->brand->update(['brand_name' => 'Lost']);
            throw new RuntimeException;
        }), report: false);
        $this->assertSame($version, $this->version());

        $this->family->update(['product_family_name' => 'Kept']);
        $this->assertNotSame($version, $this->version());
    }

    public function test_a_response_made_from_older_data_is_not_used_after_a_change(): void
    {
        $this->turnOn();
        $cache = app(CatalogCache::class);

        // The catalog changes after this request has read it and before it is kept.
        $cache->remember(['key'], function (): string {
            $this->brand->update(['brand_name' => 'After']);

            return 'old';
        });

        $this->assertSame('new', $cache->remember(['key'], fn (): string => 'new'));
    }

    public function test_changes_made_while_the_cache_is_off_show_after_it_is_turned_on_again(): void
    {
        $this->actingAsWebsite();
        $this->turnOn();
        $this->get('/api/v1/brands')->assertJsonPath('data.0.name', 'Before');

        app(CatalogCache::class)->setEnabled(false);
        $this->changeUnnoticed();
        $this->turnOn();

        $this->get('/api/v1/brands')->assertJsonPath('data.0.name', 'After');
    }

    public function test_a_response_is_kept_for_the_configured_time(): void
    {
        $this->freezeSecond();
        $this->turnOn();
        $this->actingAsWebsite();
        $this->get('/api/v1/brands')->assertJsonPath('data.0.name', 'Before');
        $this->changeUnnoticed();

        $this->travel(86399)->seconds();
        $this->get('/api/v1/brands')->assertJsonPath('data.0.name', 'Before');
        $this->travel(1)->seconds();
        $this->get('/api/v1/brands')->assertJsonPath('data.0.name', 'After');
    }

    public function test_a_shorter_time_also_counts_for_responses_that_are_already_kept(): void
    {
        $this->freezeSecond();
        $this->turnOn();
        $this->actingAsWebsite();
        $this->get('/api/v1/brands')->assertJsonPath('data.0.name', 'Before');

        app(CatalogCache::class)->setEnabled(true, 30);
        $this->get('/api/v1/brands')->assertJsonPath('data.0.name', 'Before');
        $this->changeUnnoticed();

        $this->travel(29)->seconds();
        $this->get('/api/v1/brands')->assertJsonPath('data.0.name', 'Before');
        $this->travel(1)->seconds();
        $this->get('/api/v1/brands')->assertJsonPath('data.0.name', 'After');
    }

    public function test_the_database_store_keeps_responses_and_expired_ones_are_deleted(): void
    {
        config(['cache.default' => 'database']);
        $this->turnOn();
        $this->actingAsWebsite();
        $content = $this->get('/api/v1/products')->assertOk()->getContent();
        $this->assertSame($content, $this->get('/api/v1/products')->assertOk()->getContent());
        Cache::put('other', 'kept', now()->addDays(2));
        $entries = fn (): int => DB::table('cache')->where('key', 'like', '%catalog:%')->count();
        $this->assertSame(1, $entries());

        $this->artisan('portal:prune-cache')->assertSuccessful();
        $this->assertSame(1, $entries());

        // A cleared response is deleted before it expires, the current one is not.
        app(CatalogCache::class)->clear();
        $this->get('/api/v1/products')->assertOk();
        $this->assertSame(2, $entries());
        $this->artisan('portal:prune-cache')->assertSuccessful();
        $this->assertSame(1, $entries());
        DB::enableQueryLog();
        $this->assertSame($content, $this->get('/api/v1/products')->assertOk()->getContent());
        $this->assertStringNotContainsString('product_', implode(' ', array_column(DB::getQueryLog(), 'query')));

        $this->travel(86401)->seconds();
        $this->artisan('portal:prune-cache')->assertSuccessful();
        $this->assertSame(0, $entries());
        $this->assertSame('kept', Cache::get('other'));
    }

    private function turnOn(): void
    {
        app(CatalogCache::class)->setEnabled(true);
    }

    private function version(): ?string
    {
        return Option::values([CatalogCache::VERSION])[CatalogCache::VERSION] ?? null;
    }

    /**
     * Changes the database directly, so the cache is not cleared.
     */
    private function changeUnnoticed(): void
    {
        DB::table('brands')->update(['brand_name' => 'After']);
    }
}
