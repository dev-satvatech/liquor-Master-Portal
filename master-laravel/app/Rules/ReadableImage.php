<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Spatie\Image\Image;
use Throwable;

/**
 * Refuses a damaged image here, because making its smaller versions would fail after it was stored.
 */
class ReadableImage implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            if ($value instanceof UploadedFile) {
                Image::useImageDriver(config('media-library.image_driver'))->loadFile($value->getRealPath());

                return;
            }
        } catch (Throwable) {
            // Reported below.
        }

        $fail(':attribute is damaged and cannot be opened.');
    }
}
