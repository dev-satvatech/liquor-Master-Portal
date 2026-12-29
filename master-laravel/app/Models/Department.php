<?php

namespace App\Models;

use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'department_slug',
    'department_key',
    'department_name',
    'department_short_description',
    'department_description',
    'department_sort_order',
    'department_is_active',
])]
class Department extends Model
{
    /** @use HasFactory<DepartmentFactory> */
    use HasFactory;

    public const CREATED_AT = 'department_created_at';

    public const UPDATED_AT = 'department_updated_at';

    protected $table = 'departments';

    protected $primaryKey = 'department_id';

    /**
     * Same defaults as the database, so a new model has them before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['department_sort_order' => 0, 'department_is_active' => true];

    /**
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'department_id', 'department_id');
    }

    /**
     * @return HasMany<ProductFamily, $this>
     */
    public function productFamilies(): HasMany
    {
        return $this->hasMany(ProductFamily::class, 'department_id', 'department_id');
    }

    /**
     * @return BelongsToMany<Brand, $this>
     */
    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class, 'brand_department', 'department_id', 'brand_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'department_sort_order' => 'integer',
            'department_is_active' => 'boolean',
        ];
    }
}
