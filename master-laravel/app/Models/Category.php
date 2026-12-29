<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'department_id',
    'parent_category_id',
    'category_name',
    'category_slug',
    'category_key',
    'category_path',
    'category_sort_order',
    'category_is_active',
    'category_short_description',
    'category_description',
])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public const CREATED_AT = 'category_created_at';

    public const UPDATED_AT = 'category_updated_at';

    protected $table = 'categories';

    protected $primaryKey = 'category_id';

    /**
     * Same defaults as the database, so a new model has them before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['category_sort_order' => 0, 'category_is_active' => true];

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_category_id', 'category_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_category_id', 'category_id');
    }

    /**
     * @return HasMany<ProductFamily, $this>
     */
    public function productFamilies(): HasMany
    {
        return $this->hasMany(ProductFamily::class, 'category_id', 'category_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category_sort_order' => 'integer',
            'category_is_active' => 'boolean',
        ];
    }
}
