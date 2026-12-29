<?php

namespace App\Models;

use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
class Brand extends Model
{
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
     * @return BelongsToMany<Department, $this>
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'brand_department', 'brand_id', 'department_id');
    }

    /**
     * @return HasMany<ProductFamily, $this>
     */
    public function productFamilies(): HasMany
    {
        return $this->hasMany(ProductFamily::class, 'brand_id', 'brand_id');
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
