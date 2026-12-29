<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\ListRequest;
use App\Http\Resources\Api\CategoryResource;
use App\Services\Catalog\PublishedCatalog;
use Illuminate\Http\JsonResponse;

class CategoryController extends ApiController
{
    public function index(ListRequest $request, PublishedCatalog $catalog): JsonResponse
    {
        return $this->cached($request->parameters(), fn () => $this->many($request, $catalog->categories(), CategoryResource::class));
    }

    public function show(PublishedCatalog $catalog, string $id): JsonResponse
    {
        return $this->cached(['id' => (int) $id], fn () => $this->one($catalog->categories(), (int) $id, CategoryResource::class));
    }
}
