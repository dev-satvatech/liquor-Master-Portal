<?php

namespace App\Models;

use App\Enums\BarcodeKind;
use Database\Factories\ProductBarcodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_item_id',
    'product_barcode_code_raw',
    'product_barcode_gtin14',
    'product_barcode_kind',
    'product_barcode_source',
])]
class ProductBarcode extends Model
{
    /** @use HasFactory<ProductBarcodeFactory> */
    use HasFactory;

    public const CREATED_AT = 'product_barcode_created_at';

    public const UPDATED_AT = 'product_barcode_updated_at';

    protected $table = 'product_barcodes';

    protected $primaryKey = 'product_barcode_id';

    /**
     * Same defaults as the database, so a new model has them before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['product_barcode_kind' => 'unit', 'product_barcode_source' => 'bottlepos'];

    /**
     * @return BelongsTo<ProductItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(ProductItem::class, 'product_item_id', 'product_item_id');
    }

    /**
     * An imported barcode can have a kind that the portal does not offer.
     */
    public function kindLabel(): string
    {
        return BarcodeKind::tryFrom($this->product_barcode_kind)?->label() ?? $this->product_barcode_kind;
    }
}
