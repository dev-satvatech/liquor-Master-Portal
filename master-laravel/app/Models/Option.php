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

    /**
     * Reads the options in one query. An option that was never saved is left out.
     *
     * @param  list<string>  $keys
     * @return array<string, ?string>
     */
    public static function values(array $keys): array
    {
        return self::whereIn('option_key', $keys)->pluck('option_value', 'option_key')->all();
    }

    /**
     * Saves the options in one statement, so they always change together.
     *
     * @param  array<string, ?string>  $values
     */
    public static function store(array $values): void
    {
        self::upsert(
            array_map(fn (string $key, ?string $value): array => ['option_key' => $key, 'option_value' => $value], array_keys($values), $values),
            uniqueBy: ['option_key'],
            update: ['option_value'],
        );
    }
}
