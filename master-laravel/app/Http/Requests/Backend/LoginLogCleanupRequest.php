<?php

namespace App\Http\Requests\Backend;

use Illuminate\Foundation\Http\FormRequest;

class LoginLogCleanupRequest extends FormRequest
{
    /** Ten years. */
    public const MAX_DAYS = 3650;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'cleanup_enabled' => ['required', 'boolean'],
            'cleanup_days' => ['bail', 'required', 'integer', 'between:1,'.self::MAX_DAYS],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['cleanup_days' => 'number of days'];
    }
}
