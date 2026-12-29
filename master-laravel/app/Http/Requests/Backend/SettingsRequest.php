<?php

namespace App\Http\Requests\Backend;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    /** One year. */
    public const MAX_SECONDS = 31536000;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'cache_enabled' => ['required', 'boolean'],
            'cache_seconds' => ['bail', 'required', 'integer', 'between:1,'.self::MAX_SECONDS],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['cache_seconds' => 'number of seconds'];
    }
}
