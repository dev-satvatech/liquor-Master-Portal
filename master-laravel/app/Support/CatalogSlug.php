<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * One rule for every catalog slug, so "Soda & Water" is always "soda-and-water".
 */
class CatalogSlug
{
    public static function from(string $name): string
    {
        return Str::slug($name, dictionary: ['@' => 'at', '&' => 'and']);
    }
}
