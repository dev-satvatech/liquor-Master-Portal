<?php

namespace Tests\Feature\Api;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Brands, departments and categories.
 */
class CatalogApiTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsWebsite();
    }

    public function test_brand_response(): void
    {
        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        Storage::fake('local');
        $brand = Brand::factory()->create([
            'brand_name' => 'Demo Brand', 'brand_slug' => 'demo-brand', 'brand_since' => 1950, 'brand_website' => 'https://example.com',
            'brand_short_description' => 'Short', 'brand_description' => 'Long', 'brand_license' => 'internal note', 'brand_logo_img' => '/old/logo.png',
        ]);
        $logo = $brand->addMedia(UploadedFile::fake()->image('logo.png', 40, 40))->toMediaCollection('logo');

        $this->get("/api/v1/brands/{$brand->brand_id}")->assertOk()->assertExactJson(['data' => [
            'id' => $brand->brand_id,
            'name' => 'Demo Brand',
            'slug' => 'demo-brand',
            'founded' => 1950,
            'website' => 'https://example.com',
            'short_description' => 'Short',
            'description' => 'Long',
            'logo' => ['id' => $logo->id, 'thumb_url' => $logo->getFullUrl('thumb'), 'large_url' => $logo->getFullUrl('large')],
        ]]);
        $this->assertStringStartsWith(config('app.url').'/storage/', $logo->getFullUrl('thumb'));
        Storage::disk('public')->assertExists($logo->getPathRelativeToRoot('thumb'));
    }

    public function test_department_and_category_response(): void
    {
        $department = Department::factory()->create(['department_name' => 'Demo', 'department_slug' => 'demo', 'department_key' => 'demo', 'department_sort_order' => 10]);
        $parent = Category::factory()->for($department)->create(['category_slug' => 'one', 'category_path' => 'one']);
        $category = Category::factory()->childOf($parent)->create(['category_name' => 'Two', 'category_slug' => 'two', 'category_path' => 'one/two', 'category_key' => 'one/two', 'category_description' => 'Text']);

        $this->get("/api/v1/departments/{$department->department_id}")->assertOk()->assertExactJson(['data' => [
            'id' => $department->department_id, 'name' => 'Demo', 'slug' => 'demo', 'key' => 'demo',
            'short_description' => null, 'description' => null, 'sort_order' => 10,
        ]]);
        $this->get("/api/v1/categories/{$category->category_id}")->assertOk()->assertExactJson(['data' => [
            'id' => $category->category_id, 'name' => 'Two', 'slug' => 'two', 'key' => 'one/two', 'path' => 'one/two',
            'department_id' => $department->department_id, 'parent_category_id' => $parent->category_id,
            'short_description' => null, 'description' => 'Text', 'sort_order' => 0,
        ]]);
    }

    #[TestWith(['brands', Brand::class, 'brand_is_active'])]
    #[TestWith(['departments', Department::class, 'department_is_active'])]
    #[TestWith(['categories', Category::class, 'category_is_active'])]
    public function test_one_several_and_all_records(string $path, string $model, string $activeColumn): void
    {
        $ids = $model::factory()->count(5)->create()->modelKeys();
        $hidden = $model::factory()->create([$activeColumn => false])->getKey();

        $this->get("/api/v1/{$path}/{$ids[0]}")->assertOk()->assertJsonPath('data.id', $ids[0]);
        foreach ([$hidden, 999999, 0, 'abc', '1.5', '99999999999999999999'] as $id) {
            $this->get("/api/v1/{$path}/{$id}")->assertNotFound()->assertJsonPath('error.code', 'not_found');
        }

        $this->get("/api/v1/{$path}?ids={$ids[1]},%20{$ids[3]},{$ids[1]},{$hidden},999999")->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 100, 'total' => 2, 'last_page' => 1, 'not_found' => [$hidden, 999999]]);

        $this->get("/api/v1/{$path}")->assertOk()->assertJsonCount(5, 'data')
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 50, 'total' => 5, 'last_page' => 1]);

        $seen = [];
        foreach ([1 => 2, 2 => 2, 3 => 1, 4 => 0] as $page => $count) {
            $response = $this->get("/api/v1/{$path}?per_page=2&page={$page}")->assertOk()->assertJsonCount($count, 'data')->assertJsonPath('meta.last_page', 3);
            $seen = [...$seen, ...array_column($response->json('data'), 'id')];
        }
        $this->assertEqualsCanonicalizing($ids, $seen);
    }

    public function test_lists_use_the_order_of_the_portal(): void
    {
        foreach (['b' => 20, 'a' => 20, 'c' => 10] as $name => $order) {
            Department::factory()->create(['department_name' => $name, 'department_sort_order' => $order]);
            Brand::factory()->create(['brand_name' => $name]);
        }

        $this->assertSame(['c', 'a', 'b'], array_column($this->get('/api/v1/departments')->json('data'), 'name'));
        $this->assertSame(['a', 'b', 'c'], array_column($this->get('/api/v1/brands')->json('data'), 'name'));
    }

    #[TestWith(['ids=', 'The ids parameter is empty.'])]
    #[TestWith(['ids=,', 'The ids parameter is empty.'])]
    #[TestWith(['ids=1,x', 'Every id must be a whole number above 0.'])]
    #[TestWith(['ids=0', 'Every id must be a whole number above 0.'])]
    #[TestWith(['ids=99999999999999999999', 'Every id must be a whole number above 0.'])]
    #[TestWith(['ids[][]=1', 'Every id must be a whole number above 0.'])]
    #[TestWith(['page=0', null])]
    #[TestWith(['page=x', null])]
    #[TestWith(['page[]=1', null])]
    #[TestWith(['page=99999999999999999999', null])]
    #[TestWith(['per_page=101', 'The per_page field must be between 1 and 100.'])]
    #[TestWith(['per_page=', 'The per_page parameter is empty.'])]
    public function test_wrong_parameters_are_refused(string $query, ?string $message): void
    {
        foreach (['products', 'brands', 'departments', 'categories'] as $path) {
            $response = $this->get("/api/v1/{$path}?{$query}")->assertUnprocessable()->assertJsonPath('error.code', 'invalid_request');
            if ($message !== null) {
                $response->assertJsonPath('error.message', $message);
            }
        }
    }

    public function test_at_most_100_ids_in_one_request(): void
    {
        $this->get('/api/v1/brands?ids='.implode(',', range(1, 100)))->assertOk()->assertJsonCount(100, 'meta.not_found');
        $this->get('/api/v1/brands?ids='.implode(',', range(1, 101)))->assertUnprocessable()
            ->assertJsonPath('error.message', 'Use at most 100 ids in one request.');
    }

    public function test_everything_below_an_inactive_category_or_department_is_hidden(): void
    {
        $top = Category::factory()->create();
        $middle = Category::factory()->childOf($top)->create();
        $bottom = Category::factory()->childOf($middle)->create();
        $other = Category::factory()->create();
        $visible = fn (): array => collect($this->get('/api/v1/categories')->assertOk()->json('data'))->pluck('id')->sort()->values()->all();

        $this->assertSame([$top->category_id, $middle->category_id, $bottom->category_id, $other->category_id], $visible());

        $middle->update(['category_is_active' => false]);
        $this->assertSame([$top->category_id, $other->category_id], $visible());
        $this->get("/api/v1/categories/{$bottom->category_id}")->assertNotFound();

        $top->department->update(['department_is_active' => false]);
        $this->assertSame([$other->category_id], $visible());
        $this->get("/api/v1/categories?ids={$top->category_id}")->assertOk()->assertJsonPath('meta.not_found', [$top->category_id]);
    }
}
