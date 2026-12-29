<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Test category '.fake()->unique()->numberBetween(1, 999999);

        return [
            'department_id' => Department::factory(),
            'category_name' => $name,
            'category_slug' => Str::slug($name),
            'category_path' => Str::slug($name),
        ];
    }

    /**
     * A subcategory, in the department of its parent.
     */
    public function childOf(Category $parent): static
    {
        return $this->state(fn (array $attributes): array => [
            'department_id' => $parent->department_id,
            'parent_category_id' => $parent->category_id,
            'category_path' => $parent->category_path.'/'.$attributes['category_slug'],
        ]);
    }

    public function inactive(): static
    {
        return $this->state(['category_is_active' => false]);
    }
}
