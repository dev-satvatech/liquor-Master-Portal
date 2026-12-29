<?php

namespace App\Http\Requests\Backend;

use App\Enums\ApiLimit;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The default limits of all API keys, on the Settings page.
 */
class ApiLimitsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ApiLimit::rules('required');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ApiLimit::names();
    }
}
