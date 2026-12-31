<?php

namespace App\Http\Controllers\Backend;

use App\Enums\ProductStatus;
use App\Http\Controllers\Backend\Concerns\RespondsWithLists;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Lists\ProductFamilyListRequest;
use App\Http\Requests\Backend\ProductFamilyRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductFamily;
use App\Services\ProductFamilyService;
use App\Support\CategoryTree;
use App\Support\PerPage;
use App\Support\ProductPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ProductFamilyController extends Controller
{
    use RespondsWithLists;

    public function __construct(private ProductFamilyService $families) {}

    public function index(ProductFamilyListRequest $request): View|JsonResponse
    {
        $tree = new CategoryTree;

        return $this->listResponse($request, 'backend.products.index', 'backend.products._results', [
            'tree' => $tree,
            'families' => $this->filtered($request)
                ->with(['department', 'brand', 'mainImage'])
                ->withCount(['items', 'images'])
                ->orderBy('product_family_name')
                ->orderBy('product_family_id')
                ->paginate(PerPage::from($request))
                ->withQueryString(),
        ], fn (): array => ['brands' => $this->brandOptions()]);
    }

    public function suggestions(ProductFamilyListRequest $request): JsonResponse
    {
        return $this->suggestionsResponse(
            $this->filtered($request)->with('brand:brand_id,brand_name'),
            'product_family_name',
            $request->search(),
            fn (ProductFamily $family): ?string => $family->brand?->brand_name,
        );
    }

    public function create(): View
    {
        return view('backend.products.create', [
            ...$this->choices(),
            // What was entered before a validation error.
            'metaRows' => array_filter((array) old('meta'), is_array(...)),
        ]);
    }

    public function store(ProductFamilyRequest $request): RedirectResponse
    {
        $family = $this->families->save(new ProductFamily, $request->familyAttributes(), $request->meta());

        return redirect()->route('portal.products.index')->with('status', "{$family->product_family_name} was added.");
    }

    /**
     * The product with its sizes. Users who may not change it see the same page without the buttons.
     */
    public function show(ProductFamily $family): View
    {
        return view('backend.products.show', ['family' => ProductPage::load($family), ...$this->choices()]);
    }

    /**
     * Called without a page reload by the product page.
     */
    public function update(ProductFamilyRequest $request, ProductFamily $family): JsonResponse|RedirectResponse
    {
        $this->families->save($family, $request->familyAttributes(), $request->meta());

        if ($request->expectsJson()) {
            return response()->json(ProductPage::familySaved($family, array_keys($request->familyAttributes())));
        }

        return redirect()->route('portal.products.index')->with('status', "{$family->product_family_name} was saved.");
    }

    public function destroy(ProductFamily $family): RedirectResponse
    {
        if (! $this->families->delete($family)) {
            return redirect()->route('portal.products.show', $family)
                ->with('error', "{$family->product_family_name} was not deleted because it still has items.");
        }

        return redirect()->route('portal.products.index')->with('status', "{$family->product_family_name} was deleted.");
    }

    /**
     * @return Builder<ProductFamily>
     */
    private function filtered(ProductFamilyListRequest $request): Builder
    {
        $search = $request->search();
        $brand = $request->string('brand')->toString();
        $category = $request->string('category')->toString();
        $missing = $request->string('missing')->toString();
        $status = ProductStatus::tryFrom($request->string('status')->toString());

        return ProductFamily::query()
            ->when($search !== '', fn ($query) => $query->whereAny(['product_family_name', 'product_family_slug'], 'like', "%{$search}%"))
            ->when($request->filled('department'), fn ($query) => $query->where('department_id', $request->integer('department')))
            ->when($category === 'none', fn ($query) => $query->whereNull('category_id'))
            ->when($category !== '' && $category !== 'none', fn ($query) => $query->whereIn('category_id', $this->withSubcategories((int) $category)))
            ->when($brand === 'none', fn ($query) => $query->whereNull('brand_id'))
            ->when($brand !== '' && $brand !== 'none', fn ($query) => $query->where('brand_id', (int) $brand))
            ->when($missing === 'image', fn ($query) => $query->withoutImages())
            ->when($missing === 'barcode', fn ($query) => $query->withItemWithoutBarcode())
            ->when($status !== null, fn ($query) => $query->where('product_family_status', $status));
    }

    /**
     * @return Builder<Category>|list<int>
     */
    private function withSubcategories(int $categoryId): Builder|array
    {
        $category = Category::find($categoryId);

        if ($category === null) {
            return [];
        }

        return Category::query()->select('category_id')
            ->where('department_id', $category->department_id)
            ->where(fn ($query) => $query->whereKey($category->category_id)->orWhere('category_path', 'like', "{$category->category_path}/%"));
    }

    /**
     * @return array{tree: CategoryTree, brands: array<int, string>}
     */
    private function choices(): array
    {
        return [
            'tree' => new CategoryTree,
            'brands' => $this->brandOptions(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function brandOptions(): array
    {
        return Brand::orderBy('brand_name')->orderBy('brand_id')->pluck('brand_name', 'brand_id')->all();
    }
}
