<?php

namespace App\Http\Requests\Backend\Lists;

class DepartmentListRequest extends ListRequest
{
    protected function filters(): array
    {
        return [
            'status' => [self::ACTIVE],
            'products' => [self::YES_NO],
        ];
    }
}
