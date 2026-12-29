<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\BrandRequest;
use App\Models\Brand;
use App\Services\BrandService;
use App\Support\PerPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function __construct(private BrandService $brands) {}

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->string('status')->toString();

        return view('backend.brands.index', [
            'brands' => Brand::query()
                ->with('logo')
                ->withCount('productFamilies')
                ->when($search !== '', fn ($query) => $query->whereAny(['brand_name', 'brand_slug'], 'like', "%{$search}%"))
                ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('brand_is_active', $status === 'active'))
                ->orderBy('brand_name')
                ->orderBy('brand_id')
                ->paginate(PerPage::from($request))
                ->withQueryString(),
        ]);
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
}
