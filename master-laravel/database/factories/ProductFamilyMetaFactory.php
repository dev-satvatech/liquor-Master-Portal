<?php

namespace Database\Factories;

use App\Models\ProductFamily;
use App\Models\ProductFamilyMeta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductFamilyMeta>
 */
class ProductFamilyMetaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_family_id' => ProductFamily::factory(),
            'product_family_meta_key' => 'test_key',
            'product_family_meta_value' => 'Test value',
        ];
    }
}
