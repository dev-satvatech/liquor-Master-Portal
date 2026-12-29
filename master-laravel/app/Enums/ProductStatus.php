<?php

namespace App\Enums;

/**
 * Status of a product family or product item. Only published records may be
 * given to client websites.
 */
enum ProductStatus: string
{
    case Draft = 'draft';
    case Published = 'published';

    /**
     * Choices for a select.
     *
     * @return array<string, string> value => name
     */
    public static function options(): array
    {
        return array_column(self::cases(), 'name', 'value');
    }
}
