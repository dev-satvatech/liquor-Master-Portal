<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\DepartmentRequest;
use App\Http\Requests\Backend\MoveRequest;
use App\Models\Department;
use App\Services\DepartmentService;
use App\Support\PerPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function __construct(private DepartmentService $departments) {}

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->string('status')->toString();

        return view('backend.departments.index', [
            'departments' => Department::query()
                ->withCount(['categories', 'productFamilies'])
                ->when($search !== '', fn ($query) => $query->whereAny(['department_name', 'department_slug'], 'like', "%{$search}%"))
                ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('department_is_active', $status === 'active'))
                ->orderBy('department_sort_order')
                ->orderBy('department_name')
                ->orderBy('department_id')
                ->paginate(PerPage::from($request))
                ->withQueryString(),
        ]);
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
}
