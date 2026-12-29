<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductItem>
 */
class ProductItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_family_id' => ProductFamily::factory(),
            'product_item_gtin' => '0'.fake()->unique()->ean13(),
            'product_item_volume' => 750,
            'product_item_volume_unit' => 'ml',
        ];
    }

    public function published(): static
    {
        return $this->state(['product_item_status' => ProductStatus::Published]);
    }
}
