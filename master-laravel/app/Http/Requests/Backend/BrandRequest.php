<?php

namespace App\Http\Requests\Backend;

use App\Models\Brand;
use App\Support\CatalogSlug;
use App\Support\ImageUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Used to add and to edit a brand. The route checks BrandPolicy.
 *
 * brand_logo_img is left out on purpose: the logo is stored in the media library.
 */
class BrandRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'brand_name' => ['required', 'string', 'max:255'],
            'brand_slug' => [
                'required', 'string', 'max:255', 'regex:/\A[a-z0-9]+(-[a-z0-9]+)*\z/',
                Rule::unique(Brand::class)->ignore($this->route('brand')),
            ],
            'brand_since' => ['nullable', 'integer', 'between:1000,'.now()->year],
            'brand_website' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'brand_short_description' => ['nullable', 'string', 'max:500'],
            'brand_description' => ['nullable', 'string', 'max:10000'],
            'brand_license' => ['nullable', 'string', 'max:10000'],
            'brand_is_active' => ['required', 'boolean'],
            'logo' => ['nullable', ...ImageUpload::rules()],
            'remove_logo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...ImageUpload::messages('logo'),
            'brand_slug.regex' => 'Use only lowercase letters, numbers and single hyphens, such as stella-artois.',
            'brand_website.url' => 'Enter a full web address, such as https://www.example.com.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'brand_name' => 'name',
            'brand_slug' => 'slug',
            'brand_since' => 'year founded',
            'brand_website' => 'website',
            'brand_short_description' => 'short description',
            'brand_description' => 'description',
            'brand_license' => 'license',
            'brand_is_active' => 'status',
            'logo' => 'The logo',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function brandAttributes(): array
    {
        return $this->safe()->except(['logo', 'remove_logo']);
    }

    /**
     * An empty slug keeps the current one, or is made from the name of a new brand.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('brand_slug') || ! is_string($this->brand_name)) {
            return;
        }

        $this->merge([
            'brand_slug' => $this->route('brand')?->brand_slug ?? CatalogSlug::from($this->brand_name),
        ]);
    }
}
