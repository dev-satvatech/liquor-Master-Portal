<?php

namespace App\Services;

use App\Models\Brand;
use Illuminate\Database\QueryException;

class BrandService
{
    /**
     * Returns false when product families still use the brand.
     */
    public function delete(Brand $brand): bool
    {
        if ($brand->productFamilies()->exists()) {
            return false;
        }

        try {
            return (bool) $brand->delete();
        } catch (QueryException $exception) {
            // The foreign key refuses the delete when a product family was added after the check above.
            if ($brand->productFamilies()->exists()) {
                return false;
            }

            throw $exception;
        }
    }
}
