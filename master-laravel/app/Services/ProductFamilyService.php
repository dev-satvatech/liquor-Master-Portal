<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Department;
use App\Models\ProductFamily;
use App\Support\RichText;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductFamilyService
{
    /**
     * Adds or changes a product family. The database does not check that its
     * category is in its department, so every change must go through here.
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException
     */
    public function save(ProductFamily $family, array $attributes): ProductFamily
    {
        return DB::transaction(function () use ($family, $attributes): ProductFamily {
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
}
