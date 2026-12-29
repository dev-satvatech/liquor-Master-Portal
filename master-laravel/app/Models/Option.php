<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A setting changed in the portal, such as the cache switch or the display timezone.
 */
#[Fillable([
    'option_key',
    'option_value',
])]
class Option extends Model
{
    public const CREATED_AT = 'option_created_at';

    public const UPDATED_AT = 'option_updated_at';

    protected $table = 'options';

    protected $primaryKey = 'option_id';
}
