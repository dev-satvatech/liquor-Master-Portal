<?php

namespace App\Http\Requests\Backend;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\ProductFamily;
use App\Support\CatalogSlug;
use App\Support\RichText;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Used to add and to edit a product family. The route checks ProductFamilyPolicy,
 * and ProductFamilyService checks that the category is in the department.
 */
class ProductFamilyRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'department_id' => ['required', 'integer', Rule::exists(Department::class, 'department_id')],
            'category_id' => ['present', 'nullable', 'integer', Rule::exists(Category::class, 'category_id')],
            'brand_id' => ['present', 'nullable', 'integer', Rule::exists(Brand::class, 'brand_id')],
            'product_family_name' => ['required', 'string', 'max:255'],
            'product_family_slug' => [
                'required', 'string', 'max:255', 'regex:/\A[a-z0-9]+(-[a-z0-9]+)*\z/',
                Rule::unique(ProductFamily::class)->ignore($this->route('family')),
            ],
            'product_family_description' => ['nullable', 'string', 'max:10000'],
            'product_family_description_html' => ['bail', 'nullable', 'string', $this->fitsDescription(...)],
            'product_family_tasting_notes' => ['nullable', 'string', 'max:10000'],
            'product_family_status' => ['required', Rule::enum(ProductStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_family_slug.regex' => 'Use only lowercase letters, numbers and single hyphens, such as corona-extra.',
            'product_family_slug.unique' => 'Another product family already uses this slug. Enter a different one.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'department_id' => 'department',
            'category_id' => 'category',
            'brand_id' => 'brand',
            'product_family_name' => 'name',
            'product_family_slug' => 'slug',
            'product_family_description' => 'description',
            'product_family_description_html' => 'description',
            'product_family_tasting_notes' => 'tasting notes',
            'product_family_status' => 'status',
        ];
    }

    private function fitsDescription(string $attribute, mixed $value, Closure $fail): void
    {
        if (strlen($value) > RichText::MAX_BYTES || mb_strlen(RichText::toText(RichText::clean($value))) > 10000) {
            $fail('The description is too long. The limit is 10,000 characters.');
        }
    }

    /**
     * An empty slug keeps the current one, or is made from the name of a new product family.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('product_family_slug') || ! is_string($this->product_family_name)) {
            return;
        }

        $this->merge([
            'product_family_slug' => $this->route('family')?->product_family_slug ?? CatalogSlug::from($this->product_family_name),
        ]);
    }
}
