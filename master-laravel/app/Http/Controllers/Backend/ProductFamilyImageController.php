<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\ImageUploadRequest;
use App\Http\Requests\Backend\MoveRequest;
use App\Models\ProductFamily;
use App\Services\ImageService;
use App\Support\ProductPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ProductFamilyImageController extends Controller
{
    public function __construct(private ImageService $images) {}

    /**
     * The list, with the form to add images for users who may do that.
     */
    public function index(ProductFamily $family): View
    {
        return view('backend.products.images.index', [
            'owner' => $family,
            'title' => $family->product_family_name,
            'images' => $family->images()->get(),
            'routes' => 'portal.products.images',
            'parameters' => [$family],
            'back' => ['All product families' => route('portal.products.index'), 'Items' => route('portal.products.items.index', $family)],
        ]);
    }

    public function store(ImageUploadRequest $request, ProductFamily $family): JsonResponse|RedirectResponse
    {
        $files = $request->validated('images');

        foreach ($files as $file) {
            $this->images->add($family, $file, 'images', $family->product_family_name);
        }

        return $this->changed($request, $family, count($files) === 1 ? 'The image was added.' : count($files).' images were added.');
    }

    /**
     * Called by the drag handle in the list.
     */
    public function move(MoveRequest $request, ProductFamily $family, Media $image): JsonResponse
    {
        $orders = $this->images->move($family, $image, $request->afterId(), $request->beforeId());

        return response()->json(['message' => "{$image->name} was moved.", 'orders' => $orders]);
    }

    public function destroy(Request $request, ProductFamily $family, Media $image): JsonResponse|RedirectResponse
    {
        $image->delete();

        return $this->changed($request, $family, "{$image->name} was deleted.");
    }

    /**
     * The product page changes images without a page reload.
     */
    private function changed(Request $request, ProductFamily $family, string $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(ProductPage::imagesChanged($family, null, $status));
        }

        return redirect()->route('portal.products.images.index', [$family])->with('status', $status);
    }
}
