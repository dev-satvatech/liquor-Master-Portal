<?php

namespace App\Services\Catalog;

use App\Enums\BarcodeKind;
use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\ProductBarcode;
use App\Models\ProductItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The part of the catalog that client websites may see. Every API query starts here.
 * Use a new instance for each request, because the visible categories are read once.
 *
 * An inactive department or category hides everything below it, also its products.
 * An inactive brand hides only itself; ProductResource leaves it out of its products.
 */
class PublishedCatalog
{
    /** @var ?Collection<int, Category> */
    private ?Collection $visibleCategories = null;

    public function __construct(private GtinNormalizer $gtin) {}

    /**
     * @return Builder<Department>
     */
    public function departments(): Builder
    {
        return Department::where('department_is_active', true)
            ->orderBy('department_sort_order')->orderBy('department_name')->orderBy('department_id');
    }

    /**
     * @return Builder<Category>
     */
    public function categories(): Builder
    {
        return Category::whereIntegerInRaw('category_id', $this->visibleCategories()->keys())
            ->orderBy('department_id')->orderBy('category_sort_order')->orderBy('category_name')->orderBy('category_id');
    }

    /**
     * @return Builder<Brand>
     */
    public function brands(): Builder
    {
        return Brand::with('logo')->where('brand_is_active', true)
            ->orderBy('brand_name')->orderBy('brand_id');
    }

    /**
     * Published items of published families, with everything the response needs.
     *
     * @param  array{department?: int, category?: int, brand?: int}  $filters
     * @return Builder<ProductItem>
     */
    public function products(array $filters = []): Builder
    {
        return ProductItem::query()
            ->with(['family.department', 'family.category', 'family.brand.logo', 'family.images', 'family.meta', 'images', 'barcodes'])
            ->where('product_item_status', ProductStatus::Published)
            ->whereHas('family', function (Builder $query) use ($filters): void {
                $query->where('product_family_status', ProductStatus::Published)
                    ->whereIn('department_id', Department::where('department_is_active', true)->select('department_id'))
                    ->where(fn (Builder $query) => $query
                        ->whereNull('category_id')
                        ->orWhereIntegerInRaw('category_id', $this->visibleCategories()->keys()));

                if (isset($filters['department'])) {
                    $query->where('department_id', $filters['department']);
                }

                if (isset($filters['category'])) {
                    $query->whereIntegerInRaw('category_id', $this->withSubcategories($filters['category']));
                }

                if (isset($filters['brand'])) {
                    $query->whereIn('brand_id', Brand::whereKey($filters['brand'])->where('brand_is_active', true)->select('brand_id'));
                }
            })
            ->orderBy('product_item_id');
    }

    /**
     * Finds the item of each UPC, EAN or GTIN, whether it is published or not.
     * A code that is not one of these, such as a store code, is left out.
     *
     * @param  array<int, string>  $codes
     * @return array<int, list<array{code: string, kind: string}>> item ID => the codes that found it
     */
    public function matchCodes(array $codes): array
    {
        $gtins = array_filter(array_combine($codes, array_map($this->gtin->normalize(...), $codes)));

        // The main barcode is normally in both tables. An import could have filled only the item.
        $found = ProductItem::whereIn('product_item_gtin', $gtins)->get(['product_item_id', 'product_item_gtin'])
            ->mapWithKeys(fn (ProductItem $item): array => [
                $item->product_item_gtin => [$item->product_item_id, BarcodeKind::Unit->value],
            ])->all();

        foreach (ProductBarcode::whereIn('product_barcode_gtin14', $gtins)->get() as $barcode) {
            $found[$barcode->product_barcode_gtin14] = [$barcode->product_item_id, $barcode->product_barcode_kind];
        }

        $matches = [];

        foreach ($gtins as $code => $gtin) {
            if (isset($found[$gtin])) {
                [$itemId, $kind] = $found[$gtin];
                $matches[$itemId][] = ['code' => (string) $code, 'kind' => $kind];
            }
        }

        return $matches;
    }

    /**
     * The visible category and its visible subcategories. Empty when it is not visible.
     *
     * @return array<int, int>
     */
    private function withSubcategories(int $categoryId): array
    {
        $category = $this->visibleCategories()->get($categoryId);

        return $category === null ? [] : $this->visibleCategories()
            ->filter(fn (Category $other): bool => $other->is($category) || (
                $other->department_id === $category->department_id
                && str_starts_with($other->category_path, "{$category->category_path}/")))
            ->keys()->all();
    }

    /**
     * Active categories whose department and every category above them are active too.
     *
     * @return Collection<int, Category>
     */
    private function visibleCategories(): Collection
    {
        if ($this->visibleCategories !== null) {
            return $this->visibleCategories;
        }

        $active = Category::where('category_is_active', true)
            ->whereIn('department_id', Department::where('department_is_active', true)->select('department_id'))
            ->get(['category_id', 'department_id', 'parent_category_id', 'category_path'])
            ->keyBy('category_id')->toBase();

        // From the top down: a level is visible when the level above it is.
        $children = $active->groupBy(fn (Category $category): int => $category->parent_category_id ?? 0);
        $visible = new Collection;
        $level = $children->get(0, new Collection);

        while ($level->isNotEmpty()) {
            $visible = $visible->union($level->keyBy('category_id'));
            $level = $level->flatMap(fn (Category $category) => $children->get($category->category_id, []));
        }

        return $this->visibleCategories = $visible;
    }
}
