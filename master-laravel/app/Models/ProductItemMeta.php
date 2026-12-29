<?php

namespace App\Models;

use Database\Factories\ProductItemMetaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_item_id',
    'product_item_meta_key',
    'product_item_meta_value',
])]
class ProductItemMeta extends Model
{
    /** @use HasFactory<ProductItemMetaFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $table = 'product_item_meta';

    protected $primaryKey = 'product_item_meta_id';

    /**
     * @return BelongsTo<ProductItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(ProductItem::class, 'product_item_id', 'product_item_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'product_item_meta_value' => 'json:unicode',
        ];
    }
}
