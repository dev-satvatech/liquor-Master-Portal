<?php

namespace App\Services;

use App\Models\Department;
use App\Support\SortOrder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DepartmentService
{
    /**
     * The key is the first slug and never changes, so seeders still find a department after its slug is edited.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Department
    {
        $slug = $attributes['department_slug'];
        $keyIsTaken = Department::where('department_key', $slug)->exists();

        return Department::create(['department_key' => $keyIsTaken ? null : $slug] + $attributes);
    }

    /**
     * Leaves gaps of 10, so a department can be placed between two others.
     */
    public function nextSortOrder(): int
    {
        return min(SortOrder::MAX, (int) Department::max('department_sort_order') + 10);
    }

    /**
     * Places the department after or before another one.
     *
     * @return array<int, int> department ID => sort order
     *
     * @throws ValidationException
     */
    public function move(Department $department, ?int $after, ?int $before): array
    {
        return DB::transaction(function () use ($department, $after, $before): array {
            // Lock before any other read, so two moves at the same time follow each other.
            Department::orderBy('department_id')->lockForUpdate()->pluck('department_id');

            $departments = Department::orderBy('department_sort_order')->orderBy('department_name')->orderBy('department_id')->get();

            return SortOrder::move($departments, 'department_sort_order', $department->department_id, $after, $before);
        });
    }

    /**
     * Returns false when categories or product families still use the department.
     */
    public function delete(Department $department): bool
    {
        if ($this->isInUse($department)) {
            return false;
        }

        try {
            return (bool) $department->delete();
        } catch (QueryException $exception) {
            // The foreign keys refuse the delete when a record was added after the check above.
            if ($this->isInUse($department)) {
                return false;
            }

            throw $exception;
        }
    }

    private function isInUse(Department $department): bool
    {
        return $department->categories()->exists() || $department->productFamilies()->exists();
    }
}
