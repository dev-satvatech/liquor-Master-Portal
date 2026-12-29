<?php

namespace App\Http\Requests\Backend\Lists;

use App\Enums\ApiRequestResult;
use Illuminate\Validation\Rule;

class ApiRequestLogListRequest extends ListRequest
{
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'from.date_format' => 'Enter a complete start date.',
            'to.date_format' => 'Enter a complete end date.',
            'to.after_or_equal' => 'The end date must be the same as the start date or later.',
        ];
    }

    protected function filters(): array
    {
        return [
            'website' => ['regex:/\A(deleted|unknown|[1-9][0-9]{0,17})\z/'],
            'result' => [Rule::in(['errors', ...array_keys(ApiRequestResult::options())])],
            'from' => ['date_format:Y-m-d'],
            // A page visit with these dates shows an empty list instead of ignoring the end date.
            'to' => ['date_format:Y-m-d', ...($this->expectsJson() ? ['after_or_equal:from'] : [])],
        ];
    }
}
