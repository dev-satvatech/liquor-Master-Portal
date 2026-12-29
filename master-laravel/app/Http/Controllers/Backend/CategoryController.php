<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Backend\Concerns\RespondsWithLists;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\CategoryRequest;
use App\Http\Requests\Backend\Lists\CategoryListRequest;
use App\Http\Requests\Backend\MoveRequest;
use App\Models\Category;
use App\Services\CategoryService;
use App\Support\CategoryTree;
use App\Support\PerPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;

class CategoryController extends Controller
{
    use RespondsWithLists;

    public function __construct(private CategoryService $categories) {}

    public function index(CategoryListRequest $request): View|JsonResponse
    {
        $tree = new CategoryTree;

        return $this->listResponse($request, 'backend.categories.index', 'backend.categories._results', [
            'tree' => $tree,
            'categories' => $this->page($request, $tree),
        ]);
    }

    public function suggestions(CategoryListRequest $request): JsonResponse
    {
        return $this->suggestionsResponse(
            $this->filtered($request)->with('department:department_id,department_name'),
            'category_name',
            $request->search(),
            fn (Category $category): string => $category->department->department_name,
        );
    }

    public function create(): View
    {
        return view('backend.categories.create', ['tree' => new CategoryTree]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = $this->categories->create($request->validated());

        return redirect()->route('portal.categories.index')->with('status', "{$category->category_name} was added.");
    }

    public function edit(Category $category): View
    {
        return view('backend.categories.edit', [
            'category' => $category->loadCount(['children', 'productFamilies']),
            'tree' => new CategoryTree,
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category = $this->categories->update($category, $request->validated());

        return redirect()->route('portal.categories.index')->with('status', "{$category->category_name} was saved.");
    }

    /**
     * Called by the drag handle in the list.
     */
    public function move(MoveRequest $request, Category $category): JsonResponse
    {
        $orders = $this->categories->move($category, $request->afterId(), $request->beforeId());

        return response()->json(['message' => "{$category->category_name} was moved.", 'orders' => $orders]);
    }

    public function destroy(Category $category): RedirectResponse
    {
        if (! $this->categories->delete($category)) {
            return redirect()->route('portal.categories.edit', $category)
                ->with('error', "{$category->category_name} was not deleted because subcategories or product families still use it.");
        }

        return redirect()->route('portal.categories.index')->with('status', "{$category->category_name} was deleted.");
    }

    /**
     * The database finds the matches and CategoryTree puts them in order.
     *
     * @return LengthAwarePaginator<int, Category>
     */
    private function page(CategoryListRequest $request, CategoryTree $tree): LengthAwarePaginator
    {
        $matches = $this->filtered($request)->pluck('category_id')->flip();

        $ids = $tree->categories->keys()->filter(fn (int $id): bool => $matches->has($id))->values();
        $perPage = PerPage::from($request);
        $page = LengthAwarePaginator::resolveCurrentPage();
        $pageIds = $ids->forPage($page, $perPage);
        $rows = Category::with('department')->withCount(['children', 'productFamilies'])->findMany($pageIds)->keyBy('category_id');

        return (new LengthAwarePaginator(
            $pageIds->map(fn (int $id): ?Category => $rows->get($id))->filter()->values(),
            $ids->count(),
            $perPage,
            $page,
            ['path' => $request->url()],
        ))->withQueryString();
    }

    /**
     * @return Builder<Category>
     */
    private function filtered(CategoryListRequest $request): Builder
    {
        $search = $request->search();
        $status = $request->string('status')->toString();
        $parent = $request->string('parent')->toString();
        $products = $request->string('products')->toString();

        return Category::query()
            ->when($search !== '', fn ($query) => $query->whereAny(['category_name', 'category_slug'], 'like', "%{$search}%"))
            ->when($request->filled('department'), fn ($query) => $query->where('department_id', $request->integer('department')))
            ->when($parent === 'none', fn ($query) => $query->whereNull('parent_category_id'))
            ->when($parent !== '' && $parent !== 'none', fn ($query) => $query->where('parent_category_id', (int) $parent))
            ->when($status !== '', fn ($query) => $query->where('category_is_active', $status === 'active'))
            ->when($products === 'yes', fn ($query) => $query->whereHas('productFamilies'))
            ->when($products === 'no', fn ($query) => $query->whereDoesntHave('productFamilies'));
    }
}
