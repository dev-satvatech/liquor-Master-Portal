<?php

namespace App\Services;

use App\Models\Brand;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;

class BrandService
{
    public function __construct(private ImageService $images) {}

    /**
     * A new logo replaces the current one, also when the current one should be removed.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function save(Brand $brand, array $attributes, ?UploadedFile $logo, bool $removeLogo): Brand
    {
        $brand->fill($attributes)->save();

        if ($logo) {
            $this->images->add($brand, $logo, 'logo', "{$brand->brand_name} logo");
        } elseif ($removeLogo) {
            $brand->clearMediaCollection('logo');
        }

        return $brand;
    }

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
