<?php

namespace App\Models;

use Database\Factories\ProductFamilyMetaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_family_id',
    'product_family_meta_key',
    'product_family_meta_value',
])]
class ProductFamilyMeta extends Model
{
    /** @use HasFactory<ProductFamilyMetaFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $table = 'product_family_meta';

    protected $primaryKey = 'product_family_meta_id';

    /**
     * @return BelongsTo<ProductFamily, $this>
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(ProductFamily::class, 'product_family_id', 'product_family_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'product_family_meta_value' => 'json:unicode',
        ];
    }
}
