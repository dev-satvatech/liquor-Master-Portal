<?php

namespace App\Http\Requests\Backend;

use App\Models\Category;
use App\Models\Department;
use App\Support\CatalogSlug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Used to add and to edit a category. The route checks CategoryPolicy, and
 * CategoryService checks the place in the hierarchy.
 */
class CategoryRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'department_id' => ['required', 'integer', Rule::exists(Department::class, 'department_id')],
            'parent_category_id' => ['present', 'nullable', 'integer', Rule::exists(Category::class, 'category_id')],
            'category_name' => ['required', 'string', 'max:255'],
            'category_slug' => ['required', 'string', 'max:255', 'regex:/\A[a-z0-9]+(-[a-z0-9]+)*\z/'],
            'category_short_description' => ['nullable', 'string', 'max:500'],
            'category_description' => ['nullable', 'string', 'max:10000'],
            'category_sort_order' => ['nullable', 'integer', 'between:0,65535'],
            'category_is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['category_slug.regex' => 'Use only lowercase letters, numbers and single hyphens, such as single-malt.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'department_id' => 'department',
            'parent_category_id' => 'parent category',
            'category_name' => 'name',
            'category_slug' => 'slug',
            'category_short_description' => 'short description',
            'category_description' => 'description',
            'category_sort_order' => 'sort order',
            'category_is_active' => 'status',
        ];
    }

    /**
     * An empty slug keeps the current one, or is made from the name of a new category.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('category_slug') || ! is_string($this->category_name)) {
            return;
        }

        $this->merge([
            'category_slug' => $this->route('category')?->category_slug ?? CatalogSlug::from($this->category_name),
        ]);
    }
}
