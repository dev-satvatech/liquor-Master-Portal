<?php

namespace App\Services;

use App\Enums\BarcodeKind;
use App\Models\ProductBarcode;
use App\Models\ProductItem;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Keeps the barcodes of an item and its main barcode, product_item_gtin, in step.
 * Every barcode change must go through here, because the database checks the
 * two tables separately.
 */
class ProductBarcodeService
{
    public const SOURCE = 'portal';

    /**
     * Adds or changes a barcode of the item.
     *
     * @param  array{product_barcode_code_raw: string, product_barcode_gtin14: ?string, product_barcode_kind: string}  $attributes
     *
     * @throws ValidationException
     */
    public function save(ProductItem $item, ProductBarcode $barcode, array $attributes, bool $main = false): ProductBarcode
    {
        try {
            return DB::transaction(function () use ($item, $barcode, $attributes, $main): ProductBarcode {
                $item = $this->lock($item);
                $previous = $barcode->product_barcode_gtin14;

                $barcode->fill($attributes);
                $this->refuseDuplicate($item, $barcode);

                if ($barcode->isDirty('product_barcode_code_raw')) {
                    $barcode->product_barcode_source = self::SOURCE;
                }

                $barcode->item()->associate($item)->save();
                $this->updateMain($item, $previous, $main || $this->isMain($item, $previous) ? $barcode : null);

                return $barcode;
            });
        } catch (UniqueConstraintViolationException) {
            // Another item got the same code after the check above.
            throw $this->duplicate('This barcode was just added to another item.');
        }
    }

    public function delete(ProductItem $item, ProductBarcode $barcode): void
    {
        DB::transaction(function () use ($item, $barcode): void {
            $item = $this->lock($item);
            $barcode->delete();
            $this->updateMain($item, $barcode->product_barcode_gtin14);
        });
    }

    /**
     * Two changes to the same item follow each other. Lock before any other read.
     */
    private function lock(ProductItem $item): ProductItem
    {
        return ProductItem::whereKey($item->product_item_id)->lockForUpdate()->firstOrFail();
    }

    private function isMain(ProductItem $item, ?string $gtin): bool
    {
        return $gtin !== null && $item->product_item_gtin === $gtin;
    }

    /**
     * An item keeps its main barcode until that barcode is removed, or can no longer
     * be the main one. The oldest suitable barcode then takes its place.
     *
     * @param  ?string  $previous  GTIN of the changed barcode before the change
     * @param  ?ProductBarcode  $wanted  the barcode to use as the main one, if it is suitable
     */
    private function updateMain(ProductItem $item, ?string $previous, ?ProductBarcode $wanted = null): void
    {
        $suitable = $item->barcodes()
            ->whereNotNull('product_barcode_gtin14')
            ->where('product_barcode_kind', BarcodeKind::Unit)
            ->orderBy('product_barcode_id')
            ->pluck('product_barcode_gtin14');

        if ($wanted !== null && $suitable->contains($wanted->product_barcode_gtin14)) {
            $main = $wanted->product_barcode_gtin14;
        } elseif ($item->product_item_gtin === null || $this->isMain($item, $previous)) {
            $main = $suitable->first();
        } else {
            return;
        }

        $item->update(['product_item_gtin' => $main]);
    }

    /**
     * @throws ValidationException
     */
    private function refuseDuplicate(ProductItem $item, ProductBarcode $barcode): void
    {
        $gtin = $barcode->product_barcode_gtin14;
        $others = ProductBarcode::whereKeyNot($barcode->product_barcode_id ?? 0);

        if ($gtin === null) {
            if ($others->whereNull('product_barcode_gtin14')->where('product_item_id', $item->product_item_id)
                ->where('product_barcode_code_raw', $barcode->product_barcode_code_raw)->exists()) {
                throw $this->duplicate('This item already has this code.');
            }

            return;
        }

        $owner = $others->firstWhere('product_barcode_gtin14', $gtin)?->item
            ?? ProductItem::whereKeyNot($item->product_item_id)->firstWhere('product_item_gtin', $gtin);

        if ($owner !== null) {
            throw $this->duplicate($owner->is($item)
                ? 'This item already has this barcode.'
                : "This barcode already belongs to {$owner->title()}. A UPC or GTIN can be used for one item only.");
        }
    }

    private function duplicate(string $message): ValidationException
    {
        return ValidationException::withMessages(['product_barcode_code_raw' => $message]);
    }
}
