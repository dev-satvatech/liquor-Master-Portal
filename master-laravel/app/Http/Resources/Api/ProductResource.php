<?php

namespace App\Http\Resources\Api;

use App\Models\Brand;
use App\Models\ProductBarcode;
use App\Models\ProductItem;
use App\Models\ProductItemMeta;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product item with its family. Load it with PublishedCatalog::products().
 *
 * @mixin ProductItem
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $family = $this->family;
        $category = $family->category;

        return [
            'id' => $this->product_item_id,
            'title' => $this->title(),
            'gtin' => $this->product_item_gtin,
            'barcodes' => $this->barcodeList(),
            'matched' => $this->whenLoaded('matched'),
            'volume' => $this->volume($this->product_item_volume, $this->product_item_volume_unit),
            'single_volume' => $this->volume($this->product_item_single_volume, $this->product_item_single_volume_unit),
            'pack_count' => $this->product_item_pack_count,
            'pack_note' => $this->product_item_pack_note,
            'container' => $this->product_item_container,
            'abv' => $this->number($this->product_item_abv),
            'ibu' => $this->number($this->product_item_ibu),
            'thc_mg' => $this->number($this->product_item_thc_mg),
            'age_years' => $this->product_item_age_years,
            'country' => $this->product_item_country,
            'state' => $this->product_item_state,
            'region' => $this->product_item_region,
            'origin' => $this->product_item_origin,
            'varietal' => $this->product_item_varietal,
            'style' => $this->product_item_style,
            'brewery' => $this->product_item_brewery,
            'subtype' => $this->product_item_subtype,
            'details' => $this->meta->sortBy('product_item_meta_id')->values()->map(fn (ProductItemMeta $meta): array => [
                'name' => $meta->product_item_meta_key,
                'value' => $meta->product_item_meta_value,
            ]),
            'images' => ImageResource::collection($this->images),
            'family' => [
                'id' => $family->product_family_id,
                'name' => $family->product_family_name,
                'slug' => $family->product_family_slug,
                'description' => $family->product_family_description,
                'description_html' => $family->descriptionHtml() ?: null,
                'tasting_notes' => $family->product_family_tasting_notes,
                'images' => ImageResource::collection($family->images),
            ],
            'department' => [
                'id' => $family->department->department_id,
                'name' => $family->department->department_name,
                'slug' => $family->department->department_slug,
            ],
            'category' => $category ? [
                'id' => $category->category_id,
                'name' => $category->category_name,
                'slug' => $category->category_slug,
            ] : null,
            'brand' => $this->brand($family->brand),
            'updated_at' => max($this->product_item_updated_at, $family->product_family_updated_at)?->toIso8601ZuluString(),
        ];
    }

    /**
     * Without store codes: they are not a UPC or GTIN, and several items can share one.
     *
     * @return array<int, array<string, string>>
     */
    private function barcodeList(): array
    {
        return $this->barcodes->whereNotNull('product_barcode_gtin14')->sortBy('product_barcode_id')
            ->map(fn (ProductBarcode $barcode): array => [
                'code' => $barcode->product_barcode_code_raw,
                'gtin' => $barcode->product_barcode_gtin14,
                'kind' => $barcode->product_barcode_kind,
            ])->values()->all();
    }

    /**
     * An inactive brand is left out, but its products are still sent.
     *
     * @return ?array<string, mixed>
     */
    private function brand(?Brand $brand): ?array
    {
        return $brand?->brand_is_active ? [
            'id' => $brand->brand_id,
            'name' => $brand->brand_name,
            'slug' => $brand->brand_slug,
            'logo' => $brand->logo ? ImageResource::make($brand->logo) : null,
        ] : null;
    }

    /**
     * @return ?array{value: float, unit: ?string}
     */
    private function volume(?string $value, ?string $unit): ?array
    {
        return $value === null ? null : ['value' => (float) $value, 'unit' => $unit];
    }

    /**
     * Decimals are strings in PHP, and must be numbers in the response.
     */
    private function number(?string $value): ?float
    {
        return $value === null ? null : (float) $value;
    }
}
