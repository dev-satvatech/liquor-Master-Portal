<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Backend\Concerns\RespondsWithLists;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\DepartmentRequest;
use App\Http\Requests\Backend\Lists\DepartmentListRequest;
use App\Http\Requests\Backend\MoveRequest;
use App\Models\Department;
use App\Services\DepartmentService;
use App\Support\PerPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class DepartmentController extends Controller
{
    use RespondsWithLists;

    public function __construct(private DepartmentService $departments) {}

    public function index(DepartmentListRequest $request): View|JsonResponse
    {
        return $this->listResponse($request, 'backend.departments.index', 'backend.departments._results', [
            'departments' => $this->filtered($request)
                ->withCount(['categories', 'productFamilies'])
                ->orderBy('department_sort_order')
                ->orderBy('department_name')
                ->orderBy('department_id')
                ->paginate(PerPage::from($request))
                ->withQueryString(),
        ]);
    }

    public function suggestions(DepartmentListRequest $request): JsonResponse
    {
        return $this->suggestionsResponse($this->filtered($request), 'department_name', $request->search(), fn (Department $department): ?string => $department->department_slug);
    }

    public function create(): View
    {
        return view('backend.departments.create', ['nextSortOrder' => $this->departments->nextSortOrder()]);
    }

    public function store(DepartmentRequest $request): RedirectResponse
    {
        $department = $this->departments->create($request->validated());

        return redirect()->route('portal.departments.index')->with('status', "{$department->department_name} was added.");
    }

    public function edit(Department $department): View
    {
        return view('backend.departments.edit', [
            'department' => $department->loadCount(['categories', 'productFamilies']),
        ]);
    }

    public function update(DepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update($request->validated());

        return redirect()->route('portal.departments.index')->with('status', "{$department->department_name} was saved.");
    }

    /**
     * Called by the drag handle in the list.
     */
    public function move(MoveRequest $request, Department $department): JsonResponse
    {
        $orders = $this->departments->move($department, $request->afterId(), $request->beforeId());

        return response()->json(['message' => "{$department->department_name} was moved.", 'orders' => $orders]);
    }

    public function destroy(Department $department): RedirectResponse
    {
        if (! $this->departments->delete($department)) {
            return redirect()->route('portal.departments.edit', $department)
                ->with('error', "{$department->department_name} was not deleted because categories or product families still use it.");
        }

        return redirect()->route('portal.departments.index')->with('status', "{$department->department_name} was deleted.");
    }

    /**
     * @return Builder<Department>
     */
    private function filtered(DepartmentListRequest $request): Builder
    {
        $search = $request->search();
        $status = $request->string('status')->toString();
        $products = $request->string('products')->toString();

        return Department::query()
            ->when($search !== '', fn ($query) => $query->whereAny(['department_name', 'department_slug'], 'like', "%{$search}%"))
            ->when($status !== '', fn ($query) => $query->where('department_is_active', $status === 'active'))
            ->when($products === 'yes', fn ($query) => $query->whereHas('productFamilies'))
            ->when($products === 'no', fn ($query) => $query->whereDoesntHave('productFamilies'));
    }
}
