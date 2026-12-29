<?php

namespace App\Http\Requests\Backend;

use App\Enums\ApiLimit;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The limits of one API key. An empty field uses the default. The route checks ApiClientPolicy.
 */
class ApiKeyLimitsRequest extends FormRequest
{
    /**
     * Every field must be sent, so a missing one never removes a custom limit.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return array_map(fn (array $rules): array => ['present', ...$rules], ApiLimit::rules('nullable'));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ApiLimit::names();
    }
}
