<?php

namespace App\Http\Requests\Backend\Lists;

use App\Enums\PortalRole;
use Illuminate\Validation\Rule;

class UserListRequest extends ListRequest
{
    protected function filters(): array
    {
        return [
            'role' => [Rule::enum(PortalRole::class)],
            'status' => [self::ACTIVE],
            'signed_in' => [self::YES_NO],
        ];
    }
}
