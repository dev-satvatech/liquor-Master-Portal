<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Requests\Api\ProductListRequest;
use App\Http\Resources\Api\ProductResource;
use App\Models\ProductItem;
use App\Services\Catalog\GtinNormalizer;
use App\Services\Catalog\PublishedCatalog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

/**
 * A product in the API is a product item, because that is what a barcode identifies.
 */
class ProductController extends ApiController
{
    public function index(ProductListRequest $request, PublishedCatalog $catalog): JsonResponse
    {
        return $this->cached($request->parameters(), fn () => $this->products($request, $catalog));
    }

    /**
     * @throws ApiException
     */
    public function show(PublishedCatalog $catalog, GtinNormalizer $gtin, string $code): JsonResponse
    {
        if ($gtin->normalize($code) === null) {
            throw ApiException::invalidRequest('This is not a complete UPC, EAN or GTIN, or its check digit is wrong.');
        }

        // The response repeats the code as it was sent.
        return $this->cached(['code' => $code], function () use ($catalog, $code): JsonResponse {
            $product = $this->findByCodes($catalog, [$code])->first() ?? throw ApiException::notFound();

            return new JsonResponse(['data' => ProductResource::make($product)->resolve()]);
        });
    }

    private function products(ProductListRequest $request, PublishedCatalog $catalog): JsonResponse
    {
        $codes = $request->codes();

        if ($codes === null) {
            return $this->many($request, $catalog->products($request->filters()), ProductResource::class);
        }

        $products = $this->findByCodes($catalog, $codes);
        $found = $products->flatMap(fn (ProductItem $item): array => array_column($item->getRelation('matched'), 'code'));

        return $this->batch($products, ProductResource::class, array_values(array_diff($codes, $found->all())));
    }

    /**
     * @param  array<int, string>  $codes
     * @return Collection<int, ProductItem>
     */
    private function findByCodes(PublishedCatalog $catalog, array $codes): Collection
    {
        $matches = $catalog->matchCodes($codes);

        return $catalog->products()->whereKey(array_keys($matches))->get()
            ->each(fn (ProductItem $item) => $item->setRelation('matched', $matches[$item->product_item_id]));
    }
}
