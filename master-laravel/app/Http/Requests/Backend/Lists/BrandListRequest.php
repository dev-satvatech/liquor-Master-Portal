<?php

namespace App\Http\Requests\Backend\Lists;

class BrandListRequest extends ListRequest
{
    protected function filters(): array
    {
        return [
            'status' => [self::ACTIVE],
            'products' => [self::YES_NO],
            'logo' => [self::YES_NO],
        ];
    }
}
