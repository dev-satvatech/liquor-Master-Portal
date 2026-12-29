<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\ProductBarcodeRequest;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\ProductBarcodeService;
use App\Support\PerPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductBarcodeController extends Controller
{
    public function __construct(private ProductBarcodeService $barcodes) {}

    /**
     * The list, with the form to add a barcode for users who may do that.
     */
    public function index(Request $request, ProductFamily $family, ProductItem $item): View
    {
        return view('backend.products.barcodes.index', [
            'family' => $family,
            'item' => $item,
            'barcodes' => $item->barcodes()->orderBy('product_barcode_id')->paginate(PerPage::from($request))->withQueryString(),
            'mainIsListed' => $item->product_item_gtin === null
                || $item->barcodes()->where('product_barcode_gtin14', $item->product_item_gtin)->exists(),
        ]);
    }

    public function store(ProductBarcodeRequest $request, ProductFamily $family, ProductItem $item): RedirectResponse
    {
        $barcode = $this->barcodes->save($item, new ProductBarcode, $request->barcodeAttributes(), $request->isMain());

        return $this->toList($family, $item, "{$barcode->product_barcode_code_raw} was added.");
    }

    public function edit(ProductFamily $family, ProductItem $item, ProductBarcode $barcode): View
    {
        return view('backend.products.barcodes.edit', ['family' => $family, 'item' => $item, 'barcode' => $barcode]);
    }

    public function update(ProductBarcodeRequest $request, ProductFamily $family, ProductItem $item, ProductBarcode $barcode): RedirectResponse
    {
        $this->barcodes->save($item, $barcode, $request->barcodeAttributes(), $request->isMain());

        return $this->toList($family, $item, "{$barcode->product_barcode_code_raw} was saved.");
    }

    public function destroy(ProductFamily $family, ProductItem $item, ProductBarcode $barcode): RedirectResponse
    {
        $this->barcodes->delete($item, $barcode);

        return $this->toList($family, $item, "{$barcode->product_barcode_code_raw} was deleted.");
    }

    private function toList(ProductFamily $family, ProductItem $item, string $status): RedirectResponse
    {
        return redirect()->route('portal.products.items.barcodes.index', [$family, $item])->with('status', $status);
    }
}
