<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Models\Concerns\HasImages;
use App\Support\RichText;
use Database\Factories\ProductFamilyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;

#[Fillable([
    'department_id',
    'brand_id',
    'category_id',
    'product_family_name',
    'product_family_slug',
    'product_family_description',
    'product_family_description_html',
    'product_family_tasting_notes',
    'product_family_abv',
    'product_family_ibu',
    'product_family_thc_mg',
    'product_family_country',
    'product_family_state',
    'product_family_region',
    'product_family_varietal',
    'product_family_style',
    'product_family_origin',
    'product_family_brewery',
    'product_family_subtype',
    'product_family_age_years',
    'product_family_locked_fields',
    'product_family_status',
])]
class ProductFamily extends Model implements HasMedia
{
    /** @use HasFactory<ProductFamilyFactory> */
    use HasFactory;

    use HasImages;

    public const CREATED_AT = 'product_family_created_at';

    public const UPDATED_AT = 'product_family_updated_at';

    protected $table = 'product_families';

    protected $primaryKey = 'product_family_id';

    /**
     * Same defaults as the database, so a new model has them before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['product_family_status' => ProductStatus::Draft->value];

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id', 'brand_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    /**
     * @return HasMany<ProductItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ProductItem::class, 'product_family_id', 'product_family_id');
    }

    /**
     * @return HasMany<ProductFamilyMeta, $this>
     */
    public function meta(): HasMany
    {
        return $this->hasMany(ProductFamilyMeta::class, 'product_family_id', 'product_family_id');
    }

    /**
     * Adds a value and keeps the existing ones, because a key can have several values.
     */
    public function addMeta(string $key, mixed $value): ProductFamilyMeta
    {
        return $this->meta()->create([
            'product_family_meta_key' => $key,
            'product_family_meta_value' => $value,
        ]);
    }

    /**
     * Product families without an image of their own. Images of their items do not count.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithoutImages(Builder $query): void
    {
        $query->whereDoesntHave('images');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeWithItemWithoutBarcode(Builder $query): void
    {
        $query->whereHas('items', fn (Builder $items) => $items->whereDoesntHave('barcodes'));
    }

    /**
     * The description as clean HTML, also when it was entered as plain text.
     */
    public function descriptionHtml(): string
    {
        return $this->product_family_description_html ?? RichText::fromText((string) $this->product_family_description);
    }

    /**
     * Shown and sent without escaping, so it is always cleaned before it is stored.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function productFamilyDescriptionHtml(): Attribute
    {
        return Attribute::set(fn (?string $html): ?string => $html === null ? null : (RichText::clean($html) ?: null));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'product_family_abv' => 'decimal:2',
            'product_family_ibu' => 'decimal:1',
            'product_family_thc_mg' => 'decimal:2',
            'product_family_age_years' => 'integer',
            'product_family_locked_fields' => 'array',
            'product_family_status' => ProductStatus::class,
        ];
    }
}
