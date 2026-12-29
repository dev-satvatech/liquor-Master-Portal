<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\ProductFamily;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductFamily>
 */
class ProductFamilyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Test product '.fake()->unique()->numberBetween(1, 999999);

        return [
            'department_id' => Department::factory(),
            'product_family_name' => $name,
            'product_family_slug' => Str::slug($name),
        ];
    }

    /**
     * In a category and in the department of that category.
     */
    public function inCategory(Category $category): static
    {
        return $this->state([
            'department_id' => $category->department_id,
            'category_id' => $category->category_id,
        ]);
    }

    public function published(): static
    {
        return $this->state(['product_family_status' => ProductStatus::Published]);
    }
}
