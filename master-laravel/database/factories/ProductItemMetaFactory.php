<?php

namespace Database\Factories;

use App\Models\ProductItem;
use App\Models\ProductItemMeta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductItemMeta>
 */
class ProductItemMetaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_item_id' => ProductItem::factory(),
            'product_item_meta_key' => 'test_key',
            'product_item_meta_value' => 'Test value',
        ];
    }
}
