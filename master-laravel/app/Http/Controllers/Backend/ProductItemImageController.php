<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\ImageUploadRequest;
use App\Http\Requests\Backend\MoveRequest;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\ImageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ProductItemImageController extends Controller
{
    public function __construct(private ImageService $images) {}

    /**
     * The list, with the form to add images for users who may do that.
     */
    public function index(ProductFamily $family, ProductItem $item): View
    {
        return view('backend.products.images.index', [
            'owner' => $item,
            'title' => $item->title(),
            'images' => $item->images()->get(),
            'routes' => 'portal.products.items.images',
            'parameters' => [$family, $item],
            'back' => ['All items' => route('portal.products.items.index', $family)],
        ]);
    }

    public function store(ImageUploadRequest $request, ProductFamily $family, ProductItem $item): RedirectResponse
    {
        $files = $request->validated('images');

        foreach ($files as $file) {
            $this->images->add($item, $file, 'images', $item->title());
        }

        return $this->toList($family, $item, count($files) === 1 ? 'The image was added.' : count($files).' images were added.');
    }

    /**
     * Called by the drag handle in the list.
     */
    public function move(MoveRequest $request, ProductFamily $family, ProductItem $item, Media $image): JsonResponse
    {
        $orders = $this->images->move($item, $image, $request->afterId(), $request->beforeId());

        return response()->json(['message' => "{$image->name} was moved.", 'orders' => $orders]);
    }

    public function destroy(ProductFamily $family, ProductItem $item, Media $image): RedirectResponse
    {
        $image->delete();

        return $this->toList($family, $item, "{$image->name} was deleted.");
    }

    private function toList(ProductFamily $family, ProductItem $item, string $status): RedirectResponse
    {
        return redirect()->route('portal.products.items.images.index', [$family, $item])->with('status', $status);
    }
}
