<?php

namespace Database\Factories;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Brand>
 */
class BrandFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Test brand '.fake()->unique()->numberBetween(1, 999999);

        return [
            'brand_name' => $name,
            'brand_slug' => Str::slug($name),
        ];
    }

    public function inactive(): static
    {
        return $this->state(['brand_is_active' => false]);
    }
}
