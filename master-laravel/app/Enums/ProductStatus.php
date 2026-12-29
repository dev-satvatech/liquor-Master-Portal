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
}
