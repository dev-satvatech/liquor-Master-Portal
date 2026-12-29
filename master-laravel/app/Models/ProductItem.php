<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Models\Concerns\HasImages;
use Database\Factories\ProductItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;

#[Fillable([
    'product_family_id',
    'product_item_gtin',
    'product_item_web_title',
    'product_item_volume',
    'product_item_volume_unit',
    'product_item_single_volume',
    'product_item_single_volume_unit',
    'product_item_pack_count',
    'product_item_pack_note',
    'product_item_container',
    'product_item_abv',
    'product_item_ibu',
    'product_item_thc_mg',
    'product_item_country',
    'product_item_state',
    'product_item_region',
    'product_item_varietal',
    'product_item_style',
    'product_item_origin',
    'product_item_brewery',
    'product_item_subtype',
    'product_item_age_years',
    'product_item_status',
    'product_item_sort_order',
])]
class ProductItem extends Model implements HasMedia
{
    /** @use HasFactory<ProductItemFactory> */
    use HasFactory;

    use HasImages;

    public const CREATED_AT = 'product_item_created_at';

    public const UPDATED_AT = 'product_item_updated_at';

    protected $table = 'product_items';

    protected $primaryKey = 'product_item_id';

    /**
     * Same defaults as the database, so a new model has them before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'product_item_pack_count' => 1,
        'product_item_status' => ProductStatus::Draft->value,
        'product_item_sort_order' => 0,
    ];

    /**
     * @return BelongsTo<ProductFamily, $this>
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(ProductFamily::class, 'product_family_id', 'product_family_id');
    }

    /**
     * @return HasMany<ProductBarcode, $this>
     */
    public function barcodes(): HasMany
    {
        return $this->hasMany(ProductBarcode::class, 'product_item_id', 'product_item_id');
    }

    /**
     * @return HasMany<ProductItemMeta, $this>
     */
    public function meta(): HasMany
    {
        return $this->hasMany(ProductItemMeta::class, 'product_item_id', 'product_item_id');
    }

    /**
     * Adds a value and keeps the existing ones, because a key can have several values.
     */
    public function addMeta(string $key, mixed $value): ProductItemMeta
    {
        return $this->meta()->create([
            'product_item_meta_key' => $key,
            'product_item_meta_value' => $value,
        ]);
    }

    /**
     * Such as "750 ml" or "6 × 12 oz". The pack note is used when there is no volume.
     */
    public function sizeLabel(): ?string
    {
        $total = $this->volumeLabel($this->product_item_volume, $this->product_item_volume_unit);

        if ($this->product_item_pack_count > 1) {
            $single = $this->volumeLabel($this->product_item_single_volume, $this->product_item_single_volume_unit);

            return $single !== null
                ? "{$this->product_item_pack_count} × {$single}"
                : implode(', ', array_filter(["{$this->product_item_pack_count}-pack", $total]));
        }

        return $total ?? $this->product_item_pack_note;
    }

    /**
     * Name of the size next to other sizes of the same product, such as "4-pack · 12 oz" or "750 ml".
     */
    public function sizeName(): string
    {
        $total = $this->volumeLabel($this->product_item_volume, $this->product_item_volume_unit);
        $single = $this->volumeLabel($this->product_item_single_volume, $this->product_item_single_volume_unit);
        $isPack = $this->product_item_pack_count > 1;

        return implode(' · ', array_unique(array_filter([
            $this->product_item_pack_note ?? ($isPack ? "{$this->product_item_pack_count}-pack" : null),
            $isPack ? $single ?? $total : $total ?? $single,
        ]))) ?: 'No size entered';
    }

    /**
     * The web title, or the family name and size when there is none.
     */
    public function title(): string
    {
        return $this->product_item_web_title ?? implode(', ', array_filter([$this->family->product_family_name, $this->sizeLabel()]));
    }

    private function volumeLabel(?string $volume, ?string $unit): ?string
    {
        return $volume === null ? null : trim(preg_replace('/\.?0+\z/', '', $volume)." {$unit}");
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'product_item_volume' => 'decimal:2',
            'product_item_single_volume' => 'decimal:2',
            'product_item_pack_count' => 'integer',
            'product_item_abv' => 'decimal:2',
            'product_item_ibu' => 'decimal:1',
            'product_item_thc_mg' => 'decimal:2',
            'product_item_age_years' => 'integer',
            'product_item_status' => ProductStatus::class,
            'product_item_sort_order' => 'integer',
        ];
    }
}
