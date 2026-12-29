<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Department;
use App\Support\SortOrder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    private const MAX_PATH_LENGTH = 255;

    /**
     * The key is the first path and never changes, so seeders still find a category after its slug is edited.
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException
     */
    public function create(array $attributes): Category
    {
        return $this->save(new Category, $attributes);
    }

    /**
     * A new slug or parent also changes the path of every category below this one.
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException
     */
    public function update(Category $category, array $attributes): Category
    {
        return $this->save($category, $attributes);
    }

    /**
     * Places the category after or before another one under the same parent.
     *
     * @return array<int, int> category ID => sort order
     *
     * @throws ValidationException
     */
    public function move(Category $category, ?int $after, ?int $before): array
    {
        return DB::transaction(function () use ($category, $after, $before): array {
            // Same lock as save(), before any other read.
            Department::whereKey($category->department_id)->lockForUpdate()->get();
            $category->refresh();

            $siblings = Category::where('department_id', $category->department_id)
                ->where('parent_category_id', $category->parent_category_id)
                ->orderBy('category_sort_order')->orderBy('category_name')->orderBy('category_id')
                ->get();

            return SortOrder::move($siblings, 'category_sort_order', $category->category_id, $after, $before);
        });
    }

    /**
     * Returns false when subcategories or product families still use the category.
     */
    public function delete(Category $category): bool
    {
        if ($this->isInUse($category)) {
            return false;
        }

        try {
            return (bool) $category->delete();
        } catch (QueryException $exception) {
            // The foreign keys refuse the delete when a record was added after the check above.
            if ($this->isInUse($category)) {
                return false;
            }

            throw $exception;
        }
    }

    public function isInUse(Category $category): bool
    {
        return $category->children()->exists() || $category->productFamilies()->exists();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function save(Category $category, array $attributes): Category
    {
        return DB::transaction(function () use ($category, $attributes): Category {
            // One change at a time per department, so two moves cannot make a loop. Lock before any other read.
            Department::whereKey(array_filter([$attributes['department_id'], $category->department_id]))
                ->orderBy('department_id')->lockForUpdate()->get();

            if ($category->exists) {
                $category->refresh();
            }

            $departmentId = (int) $attributes['department_id'];
            $parent = isset($attributes['parent_category_id']) ? Category::find($attributes['parent_category_id']) : null;
            $path = ($parent ? "{$parent->category_path}/" : '').$attributes['category_slug'];
            $descendants = $this->descendants($category);

            $this->checkDepartment($category, $departmentId);
            $this->checkParent($category, $parent, $departmentId);
            $this->checkPath($category, $path, $departmentId, $descendants->max(fn (Category $child): int => strlen($child->category_path)));

            $oldPath = $category->category_path;
            $attributes['category_sort_order'] ??= $this->nextSortOrder($category, $parent, $departmentId);
            $category->fill(['category_path' => $path] + $attributes);

            if (! $category->exists) {
                $keyIsTaken = Category::where('department_id', $departmentId)->where('category_key', $path)->exists();
                $category->category_key = $keyIsTaken ? null : $path;
            }

            $category->save();

            if ($path !== $oldPath) {
                foreach ($descendants as $child) {
                    $child->update(['category_path' => $path.substr($child->category_path, strlen($oldPath))]);
                }
            }

            return $category;
        });
    }

    /**
     * @return Collection<int, Category>
     */
    private function descendants(Category $category): Collection
    {
        if (! $category->exists) {
            return $category->newCollection();
        }

        return Category::where('department_id', $category->department_id)
            ->where('category_path', 'like', "{$category->category_path}/%")
            ->get();
    }

    /**
     * Subcategories and product families must stay in the department of their category.
     */
    private function checkDepartment(Category $category, int $departmentId): void
    {
        if ($category->exists && $category->department_id !== $departmentId && $this->isInUse($category)) {
            $this->fail('department_id', 'The department cannot change while subcategories or product families use this category.');
        }
    }

    private function checkParent(Category $category, ?Category $parent, int $departmentId): void
    {
        if ($parent === null) {
            return;
        }

        if ($parent->department_id !== $departmentId) {
            $this->fail('parent_category_id', 'Choose a parent category from the same department.');
        }

        if ($category->exists && ($parent->is($category) || str_starts_with($parent->category_path, "{$category->category_path}/"))) {
            $this->fail('parent_category_id', 'A category cannot be placed under itself or one of its own subcategories.');
        }
    }

    private function checkPath(Category $category, string $path, int $departmentId, ?int $longestDescendant): void
    {
        $isTaken = Category::where('department_id', $departmentId)
            ->where('category_path', $path)
            ->whereKeyNot($category->category_id ?? 0)
            ->exists();

        if ($isTaken) {
            $this->fail('category_slug', 'Another category in the same place already uses this slug.');
        }

        $growth = strlen($path) - strlen((string) $category->category_path);

        if (max(strlen($path), $longestDescendant === null ? 0 : $longestDescendant + $growth) > self::MAX_PATH_LENGTH) {
            $this->fail('category_slug', 'This slug is too long together with the slugs above and below it. Use a shorter one.');
        }
    }

    /**
     * Places the category last under its parent. Leaves gaps of 10, so one can be placed between two others.
     */
    private function nextSortOrder(Category $category, ?Category $parent, int $departmentId): int
    {
        $last = Category::where('department_id', $departmentId)
            ->where('parent_category_id', $parent?->category_id)
            ->whereKeyNot($category->category_id ?? 0)
            ->max('category_sort_order');

        return min(SortOrder::MAX, (int) $last + 10);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
