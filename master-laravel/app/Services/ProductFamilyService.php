<?php

namespace App\Services;

use App\Enums\MetaValueType;
use App\Models\Category;
use App\Models\Department;
use App\Models\ProductFamily;
use App\Models\ProductFamilyMeta;
use App\Services\Catalog\CatalogCache;
use App\Support\RichText;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductFamilyService
{
    public function __construct(private CatalogCache $cache) {}

    /**
     * Adds or changes a product family together with its extra details. The database does
     * not check that its category is in its department, so every change must go through here.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array{key: string, type: string, value: string}>|null  $meta  every extra detail of the family, or null to keep them
     *
     * @throws ValidationException
     */
    public function save(ProductFamily $family, array $attributes, ?array $meta = null): ProductFamily
    {
        return DB::transaction(function () use ($family, $attributes, $meta): ProductFamily {
            // Same lock as CategoryService, so the category cannot move to another department meanwhile. Lock before any other read.
            Department::whereKey($attributes['department_id'])->lockForUpdate()->get();

            if (isset($attributes['category_id'])) {
                $isInDepartment = Category::whereKey($attributes['category_id'])
                    ->where('department_id', $attributes['department_id'])
                    ->exists();

                if (! $isInDepartment) {
                    throw ValidationException::withMessages(['category_id' => 'Choose a category from the same department.']);
                }
            }

            $family->fill($this->withBothDescriptions($family, $attributes))->save();

            if ($meta !== null) {
                $this->replaceMeta($family, $meta);
            }

            return $family;
        });
    }

    /**
     * Keeps the plain and the formatted description the same text. The formatted one counts when both are given.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function withBothDescriptions(ProductFamily $family, array $attributes): array
    {
        if (array_key_exists('product_family_description_html', $attributes)) {
            $html = RichText::clean((string) $attributes['product_family_description_html']);

            // An unchanged plain description stays as it was entered.
            return $html === $family->descriptionHtml()
                ? Arr::except($attributes, ['product_family_description', 'product_family_description_html'])
                : ['product_family_description_html' => $html ?: null, 'product_family_description' => RichText::toText($html) ?: null] + $attributes;
        }

        if (array_key_exists('product_family_description', $attributes) && $attributes['product_family_description'] !== $family->product_family_description) {
            $attributes['product_family_description_html'] = null;
        }

        return $attributes;
    }

    /**
     * Returns false when the product family still has items.
     */
    public function delete(ProductFamily $family): bool
    {
        if ($family->items()->exists()) {
            return false;
        }

        try {
            return (bool) $family->delete();
        } catch (QueryException $exception) {
            // The foreign key refuses the delete when an item was added after the check above.
            if ($family->items()->exists()) {
                return false;
            }

            throw $exception;
        }
    }

    /**
     * Writes nothing when the details are the same as before.
     *
     * @param  array<int, array{key: string, type: string, value: string}>  $rows
     */
    private function replaceMeta(ProductFamily $family, array $rows): void
    {
        $new = collect($rows)->values()->map(fn (array $row): ProductFamilyMeta => $family->meta()->make([
            'product_family_meta_key' => $row['key'],
            'product_family_meta_value' => MetaValueType::from($row['type'])->parse($row['value']),
        ]));
        $contents = fn (Collection $meta): array => $meta
            ->map(fn (ProductFamilyMeta $row): array => [$row->product_family_meta_key, $row->getAttributes()['product_family_meta_value']])
            ->all();

        if ($contents($new) === $contents($family->meta()->orderBy('product_family_meta_id')->get())) {
            return;
        }

        // Deletes in one query, without model events.
        $family->meta()->delete();
        $this->cache->catalogChanged();
        $family->meta()->saveMany($new);
    }
}
