<?php

namespace App\Http\Requests\Backend;

use App\Models\Department;
use App\Support\CatalogSlug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Used to add and to edit a department. The route checks DepartmentPolicy.
 */
class DepartmentRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'department_name' => ['required', 'string', 'max:255'],
            'department_slug' => [
                'required', 'string', 'max:255', 'regex:/\A[a-z0-9]+(-[a-z0-9]+)*\z/',
                Rule::unique(Department::class)->ignore($this->route('department')),
            ],
            'department_short_description' => ['nullable', 'string', 'max:500'],
            'department_description' => ['nullable', 'string', 'max:10000'],
            'department_sort_order' => ['required', 'integer', 'between:0,65535'],
            'department_is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['department_slug.regex' => 'Use only lowercase letters, numbers and single hyphens, such as red-wine.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'department_name' => 'name',
            'department_slug' => 'slug',
            'department_short_description' => 'short description',
            'department_description' => 'description',
            'department_sort_order' => 'sort order',
            'department_is_active' => 'status',
        ];
    }

    /**
     * An empty slug keeps the current one, or is made from the name of a new department.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('department_slug') || ! is_string($this->department_name)) {
            return;
        }

        $this->merge([
            'department_slug' => $this->route('department')?->department_slug ?? CatalogSlug::from($this->department_name),
        ]);
    }
}
