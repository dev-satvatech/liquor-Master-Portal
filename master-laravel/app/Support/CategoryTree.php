<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Department;
use Illuminate\Support\Collection;

/**
 * Every category in display order: by department, and each category directly
 * followed by its subcategories. Loads the whole list, which is small.
 */
class CategoryTree
{
    /** @var Collection<int, Category> category ID => category, in display order */
    public readonly Collection $categories;

    /** @var array<int, string> category ID => names from the top category down */
    private array $labels = [];

    /** @var Collection<int, Department> */
    private Collection $departments;

    /** @var Collection<int, Collection<int, Category>> parent ID => subcategories */
    private Collection $children;

    public function __construct()
    {
        $this->categories = new Collection;
        $this->departments = Department::query()
            ->orderBy('department_sort_order')->orderBy('department_name')->orderBy('department_id')
            ->get(['department_id', 'department_name'])
            ->keyBy('department_id');

        $all = Category::query()
            ->orderBy('category_sort_order')->orderBy('category_name')->orderBy('category_id')
            ->get(['category_id', 'department_id', 'parent_category_id', 'category_name', 'category_path']);

        $this->children = $all->whereNotNull('parent_category_id')->groupBy('parent_category_id');
        $topLevel = $all->whereNull('parent_category_id')->groupBy('department_id');

        foreach ($this->departments->keys() as $departmentId) {
            $this->add($topLevel->get($departmentId, []));
        }
    }

    /**
     * Such as "Whiskey › Bourbon", or null when there is no category.
     */
    public function label(?int $categoryId): ?string
    {
        return $this->labels[$categoryId] ?? null;
    }

    /**
     * @return array<int, string>
     */
    public function departmentOptions(): array
    {
        return $this->departments->map(fn (Department $department): string => $department->department_name)->all();
    }

    /**
     * Every category, by department.
     *
     * @return array<int, array{label: string, options: array<int, string>}>
     */
    public function categoryOptions(): array
    {
        return $this->options($this->categories);
    }

    /**
     * Possible parents by department, without the given category and everything below it.
     *
     * @return array<int, array{label: string, options: array<int, string>}>
     */
    public function parentOptions(?Category $except = null): array
    {
        return $this->options($this->categories->reject(fn (Category $category): bool => $except !== null
            && ($category->is($except) || ($category->department_id === $except->department_id
                && str_starts_with($category->category_path, "{$except->category_path}/")))));
    }

    /**
     * Only the categories that have subcategories.
     *
     * @return array<int, array{label: string, options: array<int, string>}>
     */
    public function usedParentOptions(): array
    {
        return $this->options($this->categories->filter(fn (Category $category): bool => $this->children->has($category->category_id)));
    }

    /**
     * @param  iterable<Category>  $categories
     */
    private function add(iterable $categories, string $prefix = ''): void
    {
        foreach ($categories as $category) {
            $label = $prefix.$category->category_name;
            $this->categories->put($category->category_id, $category);
            $this->labels[$category->category_id] = $label;
            $this->add($this->children->get($category->category_id, []), "{$label} › ");
        }
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return array<int, array{label: string, options: array<int, string>}>
     */
    private function options(Collection $categories): array
    {
        return $categories->groupBy('department_id')->map(fn (Collection $group, int $departmentId): array => [
            'label' => $this->departments[$departmentId]->department_name,
            'options' => $group->mapWithKeys(fn (Category $category): array => [$category->category_id => $this->labels[$category->category_id]])->all(),
        ])->all();
    }
}
