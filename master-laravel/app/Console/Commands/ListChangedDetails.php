<?php

namespace App\Console\Commands;

use App\Models\ProductItem;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reads product_item_details_archive, which the move of the product details from the
 * items to their families filled on 2026-12-31. It only reads.
 */
#[Signature('portal:list-changed-details')]
#[Description('List the sizes that had other details or another title than their product has now')]
class ListChangedDetails extends Command
{
    public function handle(): int
    {
        $rows = [];

        DB::table('product_item_details_archive')->chunkById(500, function (Collection $archived) use (&$rows): void {
            $items = ProductItem::with('family')->findMany($archived->pluck('product_item_id'))->keyBy('product_item_id');

            foreach ($archived as $record) {
                // A deleted size has nothing left to compare or correct.
                if ($item = $items->get($record->product_item_id)) {
                    array_push($rows, ...$this->differences($item, json_decode($record->product_item_details, true, flags: JSON_THROW_ON_ERROR)));
                }
            }
        }, 'product_item_id');

        if ($rows === []) {
            $this->info('Every size has the same details as its product.');

            return self::SUCCESS;
        }

        $this->table(['Product', 'Size', 'Detail', 'Before', 'Now'], $rows);
        $this->line('To correct one, open the product in the portal. The details of a product are the same for every size.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $before
     * @return list<list<string>>
     */
    private function differences(ProductItem $item, array $before): array
    {
        $rows = [];

        foreach ($before as $field => $value) {
            [$label, $value, $now] = match ($field) {
                'web_title' => ['Web title', $value, $item->title()],
                'meta' => ['Extra details', implode(', ', array_column($value, 0)), 'those of all sizes together'],
                default => [Str::headline($field), $value, $item->family->getRawOriginal("product_family_{$field}")],
            };

            // An empty value was only filled in from another size.
            if ((string) $value !== '' && (string) $value !== (string) $now) {
                $rows[] = [$item->family->product_family_name, $item->sizeName(), $label, (string) $value, (string) $now];
            }
        }

        return $rows;
    }
}
