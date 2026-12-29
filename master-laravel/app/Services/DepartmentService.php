<?php

namespace App\Services;

use App\Models\Department;
use Illuminate\Database\QueryException;

class DepartmentService
{
    private const MAX_SORT_ORDER = 65535;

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
        return min(self::MAX_SORT_ORDER, (int) Department::max('department_sort_order') + 10);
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
