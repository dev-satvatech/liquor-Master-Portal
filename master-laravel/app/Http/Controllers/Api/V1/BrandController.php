<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\ListRequest;
use App\Http\Resources\Api\BrandResource;
use App\Services\Catalog\PublishedCatalog;
use Illuminate\Http\JsonResponse;

class BrandController extends ApiController
{
    public function index(ListRequest $request, PublishedCatalog $catalog): JsonResponse
    {
        return $this->cached($request->parameters(), fn () => $this->many($request, $catalog->brands(), BrandResource::class));
    }

    public function show(PublishedCatalog $catalog, string $id): JsonResponse
    {
        return $this->cached(['id' => (int) $id], fn () => $this->one($catalog->brands(), (int) $id, BrandResource::class));
    }
}
