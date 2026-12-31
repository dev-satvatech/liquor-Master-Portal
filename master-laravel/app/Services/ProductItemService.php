<?php

namespace App\Services;

use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Support\SortOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductItemService
{
    /**
     * Leaves gaps of 10, so an item can be placed between two others.
     */
    public function nextSortOrder(ProductFamily $family): int
    {
        return min(SortOrder::MAX, (int) $family->items()->max('product_item_sort_order') + 10);
    }

    /**
     * Places the item after or before another one of the same family.
     *
     * @return array<int, int> item ID => sort order
     *
     * @throws ValidationException
     */
    public function move(ProductItem $item, ?int $after, ?int $before): array
    {
        return DB::transaction(function () use ($item, $after, $before): array {
            // Lock before any other read, so two moves at the same time follow each other.
            ProductFamily::whereKey($item->product_family_id)->lockForUpdate()->get();

            $items = ProductItem::where('product_family_id', $item->product_family_id)
                ->orderBy('product_item_sort_order')->orderBy('product_item_id')->get();

            return SortOrder::move($items, 'product_item_sort_order', $item->product_item_id, $after, $before);
        });
    }

    /**
     * The database deletes the barcodes of the item too.
     */
    public function delete(ProductItem $item): void
    {
        $item->delete();
    }
}
