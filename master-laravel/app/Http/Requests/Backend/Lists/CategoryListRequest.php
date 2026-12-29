<?php

namespace App\Http\Requests\Backend\Lists;

class CategoryListRequest extends ListRequest
{
    protected function filters(): array
    {
        return [
            'department' => [self::ID],
            'parent' => [self::ID_OR_NONE],
            'status' => [self::ACTIVE],
            'products' => [self::YES_NO],
        ];
    }
}
