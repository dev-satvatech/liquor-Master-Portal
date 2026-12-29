<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\ListRequest;
use App\Http\Resources\Api\DepartmentResource;
use App\Services\Catalog\PublishedCatalog;
use Illuminate\Http\JsonResponse;

class DepartmentController extends ApiController
{
    public function index(ListRequest $request, PublishedCatalog $catalog): JsonResponse
    {
        return $this->many($request, $catalog->departments(), DepartmentResource::class);
    }

    public function show(PublishedCatalog $catalog, string $id): JsonResponse
    {
        return $this->one($catalog->departments(), (int) $id, DepartmentResource::class);
    }
}
