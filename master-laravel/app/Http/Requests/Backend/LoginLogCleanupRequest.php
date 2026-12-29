<?php

namespace App\Http\Requests\Backend;

use App\Enums\CleanupFrequency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'cleanup_frequency' => ['required', Rule::enum(CleanupFrequency::class)],
            'cleanup_time' => ['bail', 'required', 'string', 'date_format:H:i'],
            'cleanup_days' => ['bail', 'required', 'integer', 'between:1,'.self::MAX_DAYS],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['cleanup_frequency' => 'how often', 'cleanup_time' => 'time', 'cleanup_days' => 'number of days'];
    }
}
