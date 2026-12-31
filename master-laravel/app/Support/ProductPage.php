<?php

namespace App\Support;

use App\Enums\MetaValueType;
use App\Models\ProductFamily;
use App\Models\ProductFamilyMeta;
use App\Models\ProductItem;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Data of the product page, and the answers to its background requests.
 *
 * An answer has a message, the saved values of the form, and "fragments":
 * the new HTML of the parts of the page marked with data-fragment.
 */
class ProductPage
{
    public static function load(ProductFamily $family): ProductFamily
    {
        return $family->load([
            'images',
            'meta' => fn ($query) => $query->orderBy('product_family_meta_id'),
            'items' => fn ($query) => $query->chaperone('family')->orderBy('product_item_sort_order')->orderBy('product_item_id'),
            'items.images',
            'items.barcodes' => fn ($query) => $query->orderBy('product_barcode_id'),
        ]);
    }

    /**
     * The main image of the first size that has one, for a product without images of its own.
     */
    public static function sizeImage(ProductFamily $family): ?Media
    {
        return $family->items->map(fn (ProductItem $item): ?Media => $item->images->first())->filter()->first();
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    public static function familySaved(ProductFamily $family, array $fields): array
    {
        self::load($family);

        $answer = self::answer("{$family->product_family_name} was saved.", $family, $fields, [
            'head' => self::render('head', $family),
            'about' => self::render('about', $family),
            'meta' => self::render('meta', $family),
            // The name of a size can contain the name of the product.
            ...$family->items->mapWithKeys(fn (ProductItem $item): array => [
                self::key($item).'-summary' => self::render('size-summary', $family, $item),
            ])->all(),
        ]);
        $answer['values']['product_family_description_html'] = $family->descriptionHtml();

        return $answer;
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    public static function itemSaved(ProductFamily $family, ProductItem $item, array $fields): array
    {
        self::load($family);

        return [
            ...self::answer("{$item->sizeName()} was saved.", $item, $fields, [
                self::key($item).'-summary' => self::render('size-summary', $family, $item),
                'images' => self::render('images', $family),
            ]),
            'order' => $family->items->modelKeys(),
        ];
    }

    /**
     * @param  ProductItem|null  $item  null for the images of the product itself
     * @return array<string, mixed>
     */
    public static function imagesChanged(ProductFamily $family, ?ProductItem $item, string $message): array
    {
        self::load($family);

        return [
            'message' => $message,
            'fragments' => [
                'images' => self::render('images', $family),
                ...$item === null ? [] : [
                    self::key($item).'-images' => self::render('size-images', $family, $family->items->find($item)),
                ],
            ],
        ];
    }

    /**
     * Form rows of the stored extra details.
     *
     * @return array<int, array{key: string, type: string, value: string}>
     */
    public static function metaRows(ProductFamily $family): array
    {
        return $family->meta->map(fn (ProductFamilyMeta $meta): array => [
            'key' => $meta->product_family_meta_key,
            ...MetaValueType::toForm($meta->getRawOriginal('product_family_meta_value')),
        ])->all();
    }

    public static function key(ProductItem $item): string
    {
        return "size-{$item->product_item_id}";
    }

    /**
     * @param  list<string>  $fields
     * @param  array<string, string>  $fragments
     * @return array<string, mixed>
     */
    private static function answer(string $message, Model $record, array $fields, array $fragments): array
    {
        return ['message' => $message, 'values' => $record->only($fields), 'fragments' => $fragments];
    }

    private static function render(string $partial, ProductFamily $family, ?ProductItem $item = null): string
    {
        return view("backend.products.show._{$partial}", ['family' => $family, 'item' => $item])->render();
    }
}
