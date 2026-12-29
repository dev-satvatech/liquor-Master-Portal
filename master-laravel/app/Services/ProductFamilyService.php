<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Department;
use App\Models\ProductFamily;
use Illuminate\Database\QueryException;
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

            $family->fill($attributes)->save();

            return $family;
        });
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
