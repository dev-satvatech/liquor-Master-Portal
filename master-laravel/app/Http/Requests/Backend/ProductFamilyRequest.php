<?php

namespace App\Http\Requests\Backend;

use App\Enums\MetaValueType;
use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\ProductFamily;
use App\Support\CatalogSlug;
use App\Support\Countries;
use App\Support\RichText;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Used to add and to edit a product family. The route checks ProductFamilyPolicy,
 * and ProductFamilyService checks that the category is in the department.
 */
class ProductFamilyRequest extends FormRequest
{
    /** Text details, with their labels in the order of the form. */
    public const TEXT_DETAILS = [
        'country' => 'Country', 'state' => 'State', 'region' => 'Region', 'origin' => 'Origin',
        'brewery' => 'Brewery', 'subtype' => 'Type', 'style' => 'Style', 'varietal' => 'Varietal',
    ];

    public const MAX_META = 100;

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
            'product_family_abv' => ['present', 'nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
            'product_family_ibu' => ['present', 'nullable', 'numeric', 'decimal:0,1', 'between:0,9999.9'],
            'product_family_thc_mg' => ['present', 'nullable', 'numeric', 'decimal:0,2', 'between:0,99999.99'],
            'product_family_age_years' => ['present', 'nullable', 'integer', 'between:0,65535'],
            ...array_fill_keys(array_map(fn (string $field): string => "product_family_{$field}", array_keys(self::TEXT_DETAILS)), ['present', 'nullable', 'string', 'max:100']),
            // Replaces the rule above.
            'product_family_country' => ['present', 'nullable', 'string', Rule::in(array_keys(Countries::options($this->route('family')?->product_family_country)))],
            'meta' => ['array', 'max:'.self::MAX_META],
            'meta.*' => ['array'],
            'meta.*.key' => ['required', 'string', 'max:100', 'regex:/\A[a-z0-9]+(_[a-z0-9]+)*\z/'],
            'meta.*.type' => ['required', Rule::enum(MetaValueType::class)],
            'meta.*.value' => ['bail', 'required', 'string', 'max:10000', $this->validJson(...)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function familyAttributes(): array
    {
        return Arr::except($this->validated(), 'meta');
    }

    /**
     * @return array<int, array{key: string, type: string, value: string}>
     */
    public function meta(): array
    {
        return $this->validated('meta', []);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_family_slug.regex' => 'Use only lowercase letters, numbers and single hyphens, such as corona-extra.',
            'product_family_slug.unique' => 'Another product family already uses this slug. Enter a different one.',
            'product_family_country.in' => 'Choose a country from the list.',
            'meta.max' => 'A product can have up to '.self::MAX_META.' extra details.',
            'meta.*.key.regex' => 'Use letters and numbers, such as serving_suggestion.',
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
            'product_family_abv' => 'ABV',
            'product_family_ibu' => 'IBU',
            'product_family_thc_mg' => 'THC',
            'product_family_age_years' => 'age',
            ...collect(self::TEXT_DETAILS)->mapWithKeys(fn (string $label, string $field): array => ["product_family_{$field}" => Str::lower($label)])->all(),
            'meta.*.key' => 'name',
            'meta.*.type' => 'type',
            'meta.*.value' => 'value',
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
     * Empty detail rows are dropped, and a detail name such as "Serving suggestion" becomes serving_suggestion.
     */
    protected function prepareForValidation(): void
    {
        $meta = $this->input('meta') ?? [];

        if (is_array($meta)) {
            // The row numbers are kept, so an error is shown at its own row.
            $meta = array_filter($meta, fn (mixed $row): bool => ! is_array($row) || filled($row['key'] ?? null) || filled($row['value'] ?? null));
            $meta = array_map(fn (mixed $row): mixed => is_array($row) && is_string($row['key'] ?? null)
                ? ['key' => Str::slug($row['key'], '_')] + $row
                : $row, $meta);
        }

        $this->merge(['meta' => $meta]);

        if ($this->filled('product_family_slug') || ! is_string($this->product_family_name)) {
            return;
        }

        $this->merge([
            'product_family_slug' => $this->route('family')?->product_family_slug ?? CatalogSlug::from($this->product_family_name),
        ]);
    }

    private function validJson(string $attribute, mixed $value, Closure $fail): void
    {
        $type = $this->input(Str::replaceEnd('.value', '.type', $attribute));

        if ($type === MetaValueType::Json->value && ! json_validate($value)) {
            $fail('Enter valid JSON, such as 4.5 or ["Oak", "Vanilla"], or choose another type.');
        }
    }
}
