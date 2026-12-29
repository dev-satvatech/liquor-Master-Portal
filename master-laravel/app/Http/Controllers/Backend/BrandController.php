<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Backend\Concerns\RespondsWithLists;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\BrandRequest;
use App\Http\Requests\Backend\Lists\BrandListRequest;
use App\Models\Brand;
use App\Services\BrandService;
use App\Support\PerPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class BrandController extends Controller
{
    use RespondsWithLists;

    public function __construct(private BrandService $brands) {}

    public function index(BrandListRequest $request): View|JsonResponse
    {
        return $this->listResponse($request, 'backend.brands.index', 'backend.brands._results', [
            'brands' => $this->filtered($request)
                ->with('logo')
                ->withCount('productFamilies')
                ->orderBy('brand_name')
                ->orderBy('brand_id')
                ->paginate(PerPage::from($request))
                ->withQueryString(),
        ]);
    }

    public function suggestions(BrandListRequest $request): JsonResponse
    {
        return $this->suggestionsResponse($this->filtered($request), 'brand_name', $request->search(), fn (Brand $brand): ?string => $brand->brand_slug);
    }

    public function create(): View
    {
        return view('backend.brands.create');
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $brand = $this->brands->save(new Brand, $request->brandAttributes(), $request->file('logo'), removeLogo: false);

        return redirect()->route('portal.brands.index')->with('status', "{$brand->brand_name} was added.");
    }

    public function edit(Brand $brand): View
    {
        return view('backend.brands.edit', ['brand' => $brand->loadCount('productFamilies')]);
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $this->brands->save($brand, $request->brandAttributes(), $request->file('logo'), $request->boolean('remove_logo'));

        return redirect()->route('portal.brands.index')->with('status', "{$brand->brand_name} was saved.");
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        if (! $this->brands->delete($brand)) {
            return redirect()->route('portal.brands.edit', $brand)
                ->with('error', "{$brand->brand_name} was not deleted because product families still use it.");
        }

        return redirect()->route('portal.brands.index')->with('status', "{$brand->brand_name} was deleted.");
    }

    /**
     * @return Builder<Brand>
     */
    private function filtered(BrandListRequest $request): Builder
    {
        $search = $request->search();
        $status = $request->string('status')->toString();
        $products = $request->string('products')->toString();
        $logo = $request->string('logo')->toString();

        return Brand::query()
            ->when($search !== '', fn ($query) => $query->whereAny(['brand_name', 'brand_slug'], 'like', "%{$search}%"))
            ->when($status !== '', fn ($query) => $query->where('brand_is_active', $status === 'active'))
            ->when($products === 'yes', fn ($query) => $query->whereHas('productFamilies'))
            ->when($products === 'no', fn ($query) => $query->whereDoesntHave('productFamilies'))
            ->when($logo === 'yes', fn ($query) => $query->whereHas('logo'))
            ->when($logo === 'no', fn ($query) => $query->whereDoesntHave('logo'));
    }
}
