<?php

namespace App\Http\Requests\Backend;

use App\Support\ImageUpload;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * Adds images to a product family or item. The route checks the policy.
 */
class ImageUploadRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'images' => ['bail', 'required', 'array', 'list', 'max:'.config('portal.images.max_per_upload'), $this->fitsLimit(...)],
            'images.*' => ImageUpload::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'images.required' => 'Choose at least one image.',
            'images.max' => 'Choose up to :max images at a time.',
            ...ImageUpload::messages('images.*'),
        ];
    }

    /**
     * Messages name the file, because several can be uploaded together.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect($this->file('images'))
            ->filter(fn (mixed $file): bool => $file instanceof UploadedFile)
            ->mapWithKeys(fn (UploadedFile $file, int|string $index): array => ["images.{$index}" => $file->getClientOriginalName()])
            ->all();
    }

    private function fitsLimit(string $attribute, mixed $value, Closure $fail): void
    {
        $limit = config('portal.images.max_per_product');
        $current = ($this->route('item') ?? $this->route('family'))->images()->count();

        if ($current + count($value) > $limit) {
            $fail("A product can have up to {$limit} images. This one has {$current}.");
        }
    }
}
