<?php

namespace App\Services;

use App\Enums\MetaValueType;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductItemMeta;
use App\Services\Catalog\CatalogCache;
use App\Support\SortOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductItemService
{
    public function __construct(private CatalogCache $cache) {}

    /**
     * Adds or changes an item together with its extra details.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array{key: string, type: string, value: string}>|null  $meta  every extra detail of the item, or null to keep them
     */
    public function save(ProductItem $item, array $attributes, ?array $meta): ProductItem
    {
        return DB::transaction(function () use ($item, $attributes, $meta): ProductItem {
            $item->fill($attributes)->save();

            if ($meta !== null) {
                $this->replaceMeta($item, $meta);
            }

            return $item;
        });
    }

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
     * The database deletes the barcodes and extra details of the item too.
     */
    public function delete(ProductItem $item): void
    {
        $item->delete();
    }

    /**
     * Writes nothing when the details are the same as before.
     *
     * @param  array<int, array{key: string, type: string, value: string}>  $rows
     */
    private function replaceMeta(ProductItem $item, array $rows): void
    {
        $new = collect($rows)->values()->map(fn (array $row): ProductItemMeta => $item->meta()->make([
            'product_item_meta_key' => $row['key'],
            'product_item_meta_value' => MetaValueType::from($row['type'])->parse($row['value']),
        ]));
        $contents = fn (Collection $meta): array => $meta
            ->map(fn (ProductItemMeta $row): array => [$row->product_item_meta_key, $row->getAttributes()['product_item_meta_value']])
            ->all();

        if ($contents($new) === $contents($item->meta()->orderBy('product_item_meta_id')->get())) {
            return;
        }

        // Deletes in one query, without model events.
        $item->meta()->delete();
        $this->cache->catalogChanged();
        $item->meta()->saveMany($new);
    }
}
