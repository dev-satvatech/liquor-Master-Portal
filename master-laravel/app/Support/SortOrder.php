<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Moves one record to another place among the records it is sorted with.
 */
class SortOrder
{
    public const MAX = 65535;

    /**
     * Numbers the records again with gaps of 10 and saves the ones that changed.
     * Call it in a transaction that locks the records.
     *
     * @param  Collection<int, covariant Model>  $records  in their current order
     * @param  int|null  $after  ID of the record that comes right before the new place
     * @param  int|null  $before  ID of the record that comes right after it, used when there is no $after
     * @return array<int, int> record ID => sort order, for every record
     *
     * @throws ValidationException
     */
    public static function move(Collection $records, string $column, int $id, ?int $after, ?int $before): array
    {
        $records = $records->keyBy(fn (Model $record): int => $record->getKey());
        $ids = $records->keys()->reject(fn (int $key): bool => $key === $id)->values();
        $index = $ids->search($after ?? $before, strict: true);

        if (! $records->has($id) || $index === false) {
            throw ValidationException::withMessages(['position' => 'The list has changed. Reload the page and try again.']);
        }

        $ids->splice($after === null ? $index : $index + 1, 0, [$id]);
        $gap = max(1, min(10, intdiv(self::MAX, $ids->count())));

        return $ids->mapWithKeys(function (int $key, int $position) use ($records, $column, $gap): array {
            $order = min(self::MAX, ($position + 1) * $gap);
            $records[$key]->update([$column => $order]);

            return [$key => $order];
        })->all();
    }
}
