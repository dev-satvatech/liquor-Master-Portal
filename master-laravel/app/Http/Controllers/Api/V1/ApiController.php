<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListRequest;
use App\Services\Catalog\CatalogCache;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The three ways to read records that every part of the API has: one, several and all.
 */
abstract class ApiController extends Controller
{
    public function __construct(private CatalogCache $cache) {}

    /**
     * Uses the catalog cache when it is on. A refused request is not kept, because it throws.
     *
     * @param  array<int|string, mixed>  $key  every checked value of the request that changes the response
     * @param  Closure(): JsonResponse  $response
     */
    protected function cached(array $key, Closure $response): JsonResponse
    {
        return JsonResponse::fromJsonString(
            $this->cache->remember([static::class, $key], fn (): string => $response()->getContent()),
        );
    }

    /**
     * @param  Builder<*>  $query
     * @param  class-string<JsonResource>  $resource
     *
     * @throws ApiException
     */
    protected function one(Builder $query, int $id, string $resource): JsonResponse
    {
        $record = $query->whereKey($id)->first() ?? throw ApiException::notFound();

        return new JsonResponse(['data' => $resource::make($record)->resolve()]);
    }

    /**
     * Several records when ids were given, otherwise one page of all of them.
     *
     * @param  Builder<*>  $query
     * @param  class-string<JsonResource>  $resource
     */
    protected function many(ListRequest $request, Builder $query, string $resource): JsonResponse
    {
        $ids = $request->ids();

        if ($ids !== null) {
            $records = $query->whereKey($ids)->get();

            return $this->batch($records, $resource, array_values(array_diff($ids, $records->modelKeys())));
        }

        $page = $query->paginate($request->perPage(), page: $request->page());

        return $this->list($page->getCollection(), $resource, [
            'page' => $page->currentPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
            'last_page' => $page->lastPage(),
        ]);
    }

    /**
     * @param  Collection<int, *>  $records
     * @param  class-string<JsonResource>  $resource
     * @param  array<int, int|string>  $notFound
     */
    protected function batch(Collection $records, string $resource, array $notFound): JsonResponse
    {
        return $this->list($records, $resource, [
            'page' => 1,
            'per_page' => config('portal.api.max_batch'),
            'total' => $records->count(),
            'last_page' => 1,
            'not_found' => $notFound,
        ]);
    }

    /**
     * @param  Collection<int, *>  $records
     * @param  class-string<JsonResource>  $resource
     * @param  array<string, mixed>  $meta
     */
    private function list(Collection $records, string $resource, array $meta): JsonResponse
    {
        return new JsonResponse(['data' => $resource::collection($records)->resolve(), 'meta' => $meta]);
    }
}
