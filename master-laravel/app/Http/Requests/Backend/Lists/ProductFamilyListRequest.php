<?php

namespace App\Http\Requests\Backend\Lists;

use App\Enums\ProductStatus;
use Illuminate\Validation\Rule;

class ProductFamilyListRequest extends ListRequest
{
    protected function filters(): array
    {
        return [
            'department' => [self::ID],
            'category' => [self::ID_OR_NONE],
            'brand' => [self::ID_OR_NONE],
            'status' => [Rule::enum(ProductStatus::class)],
            'missing' => ['in:image,barcode'],
        ];
    }
}
