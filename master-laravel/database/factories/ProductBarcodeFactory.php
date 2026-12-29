<?php

namespace Database\Factories;

use App\Models\ProductBarcode;
use App\Models\ProductItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductBarcode>
 */
class ProductBarcodeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = fake()->unique()->ean13();

        return [
            'product_item_id' => ProductItem::factory(),
            'product_barcode_code_raw' => $code,
            'product_barcode_gtin14' => '0'.$code,
        ];
    }
}
