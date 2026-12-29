<?php

namespace App\Http\Requests\Backend\Lists;

use App\Enums\ApiKeyStatus;
use Illuminate\Validation\Rule;

class ApiKeyListRequest extends ListRequest
{
    protected function filters(): array
    {
        return ['status' => [Rule::enum(ApiKeyStatus::class)]];
    }
}
