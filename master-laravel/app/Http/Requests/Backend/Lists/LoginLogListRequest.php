<?php

namespace App\Http\Requests\Backend\Lists;

use App\Enums\LoginResult;
use Illuminate\Validation\Rule;

class LoginLogListRequest extends ListRequest
{
    protected function filters(): array
    {
        return [
            'result' => [Rule::enum(LoginResult::class)],
        ];
    }
}
