<?php

namespace App\Http\Requests\Backend;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Used to create an API key and to change its label. The route checks ApiClientPolicy.
 */
class ApiKeyRequest extends FormRequest
{
    public const MAX_LABEL = 100;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['label' => ['required', 'string', 'max:'.self::MAX_LABEL]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['label.required' => 'Enter a label, such as Mobile App.'];
    }
}
