<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Search in the top bar of the portal: products and brands by name, items by product name or barcode.
 */
class PortalSearch
{
    /** Results shown of each type. */
    public const LIMIT = 25;

    /** Digits needed to find a barcode by a part of it. */
    private const MIN_PARTIAL = 4;

    public function __construct(private GtinNormalizer $gtin) {}

    /**
     * @return Collection<int, ProductItem>
     */
    public function items(string $search): Collection
    {
        return ProductItem::query()
            ->with(['family', 'barcodes' => fn ($query) => $query->orderBy('product_barcode_id')])
            ->where(fn (Builder $query) => $query
                ->whereHas('family', fn (Builder $query) => $query->where('product_family_name', 'like', $this->contains($search)))
                ->orWhereIn('product_item_id', $this->matchingBarcodes($search)->select('product_item_id'))
                ->orWhere(fn (Builder $query) => $this->whereCode($query, 'product_item_gtin', $search)))
            ->orderBy('product_family_id')->orderBy('product_item_sort_order')->orderBy('product_item_id')
            ->limit(self::LIMIT)
            ->get();
    }

    /**
     * @return Collection<int, ProductFamily>
     */
    public function families(string $search): Collection
    {
        return ProductFamily::with('brand')->withCount('items')
            ->where('product_family_name', 'like', $this->contains($search))
            ->orderBy('product_family_name')->orderBy('product_family_id')
            ->limit(self::LIMIT)
            ->get();
    }

    /**
     * @return Collection<int, Brand>
     */
    public function brands(string $search): Collection
    {
        return Brand::where('brand_name', 'like', $this->contains($search))
            ->orderBy('brand_name')->orderBy('brand_id')
            ->limit(self::LIMIT)
            ->get();
    }

    /**
     * @return Builder<ProductBarcode>
     */
    private function matchingBarcodes(string $search): Builder
    {
        return ProductBarcode::query()->where(fn (Builder $query) => $query
            ->where('product_barcode_code_raw', $search)
            ->orWhere(fn (Builder $query) => $this->whereCode($query, 'product_barcode_code_raw', $search))
            ->orWhere(fn (Builder $query) => $this->whereCode($query, 'product_barcode_gtin14', $search)));
    }

    /**
     * A complete UPC, EAN or GTIN is found in every form. Fewer digits find the codes that contain them.
     *
     * @param  Builder<*>  $query
     */
    private function whereCode(Builder $query, string $column, string $search): void
    {
        $gtin = $this->gtin->normalize($search);
        $digits = $this->gtin->clean($search);

        if ($gtin !== null) {
            // Eight digits can also be a part of a longer code that looks complete by chance.
            $query->where($column, $gtin)
                ->when(strlen($digits) === 8, fn (Builder $query) => $query->orWhere($column, 'like', "%{$digits}%"));
        } elseif (ctype_digit($digits) && strlen($digits) >= self::MIN_PARTIAL) {
            $query->where($column, 'like', "%{$digits}%");
        } else {
            $query->whereRaw('1 = 0');
        }
    }

    private function contains(string $search): string
    {
        return "%{$search}%";
    }
}
