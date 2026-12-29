<?php

namespace App\Http\Requests\Backend\Lists;

use App\Enums\ApiClientState;
use App\Models\ApiClient;
use Illuminate\Validation\Rule;

class ApiClientListRequest extends ListRequest
{
    protected function filters(): array
    {
        return [
            'status' => [Rule::in([...array_keys(ApiClientState::options()), ApiClient::ENDING_SOON])],
            'keys' => [self::YES_NO],
        ];
    }
}
