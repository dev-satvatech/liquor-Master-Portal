<?php

namespace App\Models;

use App\Models\Concerns\HasCatalogMedia;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable([
    'brand_name',
    'brand_slug',
    'brand_is_active',
    'brand_since',
    'brand_website',
    'brand_short_description',
    'brand_description',
    'brand_logo_img',
    'brand_license',
])]
class Brand extends Model implements HasMedia
{
    use HasCatalogMedia;

    /** @use HasFactory<BrandFactory> */
    use HasFactory;

    public const CREATED_AT = 'brand_created_at';

    public const UPDATED_AT = 'brand_updated_at';

    protected $table = 'brands';

    protected $primaryKey = 'brand_id';

    /**
     * Same defaults as the database, so a new model has them before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['brand_is_active' => true];

    /**
     * @return HasMany<ProductFamily, $this>
     */
    public function productFamilies(): HasMany
    {
        return $this->hasMany(ProductFamily::class, 'brand_id', 'brand_id');
    }

    /**
     * The logo in the media library. The older brand_logo_img column is not used.
     *
     * @return MorphOne<Media, $this>
     */
    public function logo(): MorphOne
    {
        return $this->morphOne(Media::class, 'model')->where('collection_name', 'logo');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'brand_is_active' => 'boolean',
            'brand_since' => 'integer',
        ];
    }
}
