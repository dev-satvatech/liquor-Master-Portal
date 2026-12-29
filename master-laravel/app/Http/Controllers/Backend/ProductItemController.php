<?php

namespace App\Http\Controllers\Backend;

use App\Enums\MetaValueType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\MoveRequest;
use App\Http\Requests\Backend\ProductItemRequest;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductItemMeta;
use App\Services\ProductItemService;
use App\Support\PerPage;
use App\Support\ProductPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductItemController extends Controller
{
    public function __construct(private ProductItemService $items) {}

    public function index(Request $request, ProductFamily $family): View
    {
        return view('backend.products.items.index', [
            'family' => $family,
            'items' => $family->items()->chaperone('family')
                ->with('mainImage')
                ->withCount(['barcodes', 'images'])
                ->orderBy('product_item_sort_order')
                ->orderBy('product_item_id')
                ->paginate(PerPage::from($request))
                ->withQueryString(),
        ]);
    }

    public function create(ProductFamily $family): View
    {
        return view('backend.products.items.create', [
            'family' => $family,
            'nextSortOrder' => $this->items->nextSortOrder($family),
            'metaRows' => $this->metaRows(),
        ]);
    }

    public function store(ProductItemRequest $request, ProductFamily $family): RedirectResponse
    {
        $item = $this->items->save($family->items()->make(), $request->itemAttributes(), $request->meta());

        return $this->toList($family, "{$item->title()} was added.");
    }

    public function edit(ProductFamily $family, ProductItem $item): View
    {
        return view('backend.products.items.edit', [
            'family' => $family,
            'item' => $item->loadCount(['barcodes', 'images']),
            'metaRows' => $this->metaRows($item),
        ]);
    }

    /**
     * Called without a page reload by the product page.
     */
    public function update(ProductItemRequest $request, ProductFamily $family, ProductItem $item): JsonResponse|RedirectResponse
    {
        $this->items->save($item, $request->itemAttributes(), $request->meta());

        if ($request->expectsJson()) {
            return response()->json(ProductPage::itemSaved($family, $item, array_keys($request->itemAttributes())));
        }

        return $this->toList($family, "{$item->title()} was saved.");
    }

    /**
     * Called by the drag handle in the list.
     */
    public function move(MoveRequest $request, ProductFamily $family, ProductItem $item): JsonResponse
    {
        $orders = $this->items->move($item, $request->afterId(), $request->beforeId());

        return response()->json(['message' => "{$item->title()} was moved.", 'orders' => $orders]);
    }

    public function destroy(ProductFamily $family, ProductItem $item): RedirectResponse
    {
        $this->items->delete($item);

        return $this->toList($family, "{$item->title()} was deleted.");
    }

    private function toList(ProductFamily $family, string $status): RedirectResponse
    {
        return redirect()->route('portal.products.items.index', $family)->with('status', $status);
    }

    /**
     * Rows of the extra details: what was entered before a validation error, or what is stored.
     *
     * @return array<int, array{key?: string, type?: string, value?: string}>
     */
    private function metaRows(?ProductItem $item = null): array
    {
        if (session()->hasOldInput()) {
            return array_filter((array) old('meta'), is_array(...));
        }

        return $item?->meta()->orderBy('product_item_meta_id')->get()
            ->map(fn (ProductItemMeta $meta): array => [
                'key' => $meta->product_item_meta_key,
                ...MetaValueType::toForm($meta->getRawOriginal('product_item_meta_value')),
            ])->all() ?? [];
    }
}
