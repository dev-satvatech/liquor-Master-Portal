<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_reference_lists_are_loaded(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(
            ['wine' => 0, 'spirits' => 9, 'beer' => 9, 'thc' => 0, 'extras' => 7],
            Department::withCount('categories')->orderBy('department_sort_order')->pluck('categories_count', 'department_key')->all(),
        );
        $this->assertDatabaseCount('brands', 25);

        $category = Category::firstWhere('category_name', 'Soda & Water');
        $this->assertSame(
            ['soda-and-water', 'soda-and-water', 'soda-and-water', 'extras', null],
            [$category->category_slug, $category->category_key, $category->category_path, $category->department->department_slug, $category->parent_category_id],
        );

        $brand = Brand::firstWhere('brand_slug', 'yellow-tail');
        $this->assertSame(['[yellow tail]', 2001, 'https://www.yellowtailwine.com'], [$brand->brand_name, $brand->brand_since, $brand->brand_website]);
    }

    public function test_seeding_again_adds_nothing_and_keeps_portal_edits(): void
    {
        $this->seed(DatabaseSeeder::class);
        Department::firstWhere('department_key', 'beer')->update(['department_slug' => 'beers', 'department_name' => 'Beers', 'department_is_active' => false]);
        Category::firstWhere('category_key', 'ipa')->update(['category_slug' => 'india-pale-ale', 'category_path' => 'india-pale-ale']);
        Brand::firstWhere('brand_slug', 'corona')->update(['brand_website' => 'https://example.com']);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('departments', 5);
        $this->assertDatabaseCount('categories', 25);
        $this->assertDatabaseCount('brands', 25);
        $this->assertDatabaseHas('departments', ['department_key' => 'beer', 'department_slug' => 'beers', 'department_name' => 'Beers', 'department_is_active' => 0]);
        $this->assertDatabaseHas('categories', ['category_key' => 'ipa', 'category_slug' => 'india-pale-ale']);
        $this->assertDatabaseHas('brands', ['brand_slug' => 'corona', 'brand_website' => 'https://example.com']);
    }

    public function test_seeding_accepts_a_department_added_by_hand(): void
    {
        Department::factory()->create(['department_slug' => 'beer', 'department_name' => 'My beer']);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('departments', 5);
        $this->assertSame(9, Department::firstWhere('department_name', 'My beer')->categories()->count());
    }
}
