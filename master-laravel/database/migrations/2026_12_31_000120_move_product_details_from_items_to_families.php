<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Step 3 of 3: copies the details, checks the copy, and only then removes the old
 * columns and table.
 *
 * A family gets the first value found in its items: published items before drafts,
 * then in the order of the list. It gets every extra detail of its items, and one
 * that several items share only once.
 *
 * product_item_details_archive keeps what the family does not show: the web title,
 * a value that differs from the one of the family (null when the item had none),
 * and the extra details of an item when they are not the same as those of the family.
 */
return new class extends Migration
{
    private const FIELDS = [
        'abv', 'ibu', 'thc_mg', 'country', 'state', 'region', 'varietal', 'style', 'origin', 'brewery', 'subtype', 'age_years',
    ];

    public function up(): void
    {
        // Already moved, but an earlier run stopped while it removed the old columns or table.
        if (Schema::hasColumn('product_items', 'product_item_web_title')) {
            DB::transaction(function (): void {
                DB::table('product_family_meta')->delete();
                DB::table('product_item_details_archive')->delete();

                DB::table('product_families')->select('product_family_id')->chunkById(500, function (Collection $families): void {
                    $this->moveToFamilies($families->pluck('product_family_id')->all());
                }, 'product_family_id');

                $this->checkCopy();

                if (DB::table('product_items')->exists()) {
                    $this->clearCatalogCache();
                }
            });

            // One statement on MySQL, so either every column is removed or none.
            Schema::table('product_items', function (Blueprint $table): void {
                $table->dropColumn(['product_item_web_title', ...array_map($this->itemColumn(...), self::FIELDS)]);
            });
        }

        Schema::dropIfExists('product_item_meta');
    }

    /**
     * Gives every item the details of its family again, and then what the archive has of the item.
     */
    public function down(): void
    {
        Schema::table('product_items', function (Blueprint $table): void {
            $table->string('product_item_web_title')->nullable()->after('product_item_gtin');
            $table->decimal('product_item_abv', 5, 2)->nullable()->after('product_item_container');
            $table->decimal('product_item_ibu', 5, 1)->nullable()->after('product_item_abv');
            $table->decimal('product_item_thc_mg', 7, 2)->nullable()->after('product_item_ibu');
            $previous = 'product_item_thc_mg';

            foreach (['country', 'state', 'region', 'varietal', 'style', 'origin', 'brewery', 'subtype'] as $field) {
                $table->string($this->itemColumn($field), 100)->nullable()->after($previous);
                $previous = $this->itemColumn($field);
            }

            $table->unsignedSmallInteger('product_item_age_years')->nullable()->after($previous);
        });

        (require __DIR__.'/2026_12_29_000470_create_product_item_meta_table.php')->up();

        DB::transaction(function (): void {
            DB::table('product_items')->select(['product_item_id', 'product_family_id'])->chunkById(500, function (Collection $items): void {
                $familyIds = $items->pluck('product_family_id')->unique()->all();
                $families = DB::table('product_families')->whereIn('product_family_id', $familyIds)->get()->keyBy('product_family_id');
                $familyMeta = DB::table('product_family_meta')->whereIn('product_family_id', $familyIds)->orderBy('product_family_meta_id')->get()->groupBy('product_family_id');
                $archive = DB::table('product_item_details_archive')->whereIn('product_item_id', $items->pluck('product_item_id'))->pluck('product_item_details', 'product_item_id');

                foreach ($items as $item) {
                    $own = json_decode($archive[$item->product_item_id] ?? '{}', true, flags: JSON_THROW_ON_ERROR);
                    $values = [];

                    foreach (self::FIELDS as $field) {
                        $values[$this->itemColumn($field)] = array_key_exists($field, $own)
                            ? $own[$field]
                            : $families[$item->product_family_id]->{$this->familyColumn($field)};
                    }

                    DB::table('product_items')->where('product_item_id', $item->product_item_id)
                        ->update($values + ['product_item_web_title' => $own['web_title'] ?? null]);

                    $meta = $own['meta'] ?? $familyMeta->get($item->product_family_id, collect())
                        ->map(fn (object $row): array => [$row->product_family_meta_key, $row->product_family_meta_value])->all();

                    DB::table('product_item_meta')->insert(array_map(fn (array $row): array => [
                        'product_item_id' => $item->product_item_id,
                        'product_item_meta_key' => $row[0],
                        'product_item_meta_value' => $row[1],
                    ], $meta));
                }
            }, 'product_item_id');

            $this->clearCatalogCache();
        });
    }

    /**
     * @param  list<int>  $familyIds
     */
    private function moveToFamilies(array $familyIds): void
    {
        $itemsOfFamilies = DB::table('product_items')->whereIn('product_family_id', $familyIds)
            ->orderByRaw("case when product_item_status = 'published' then 0 else 1 end")
            ->orderBy('product_item_sort_order')->orderBy('product_item_id')
            ->get()->groupBy('product_family_id');
        $metaOfItems = DB::table('product_item_meta')
            ->whereIn('product_item_id', $itemsOfFamilies->flatten(1)->pluck('product_item_id'))
            ->orderBy('product_item_meta_id')->get()
            ->groupBy('product_item_id')
            ->map(fn (Collection $rows): array => $rows->map(fn (object $row): array => [$row->product_item_meta_key, $row->product_item_meta_value])->all());

        foreach ($itemsOfFamilies as $familyId => $items) {
            $values = [];

            foreach (self::FIELDS as $field) {
                $values[$field] = $items->pluck($this->itemColumn($field))->first(fn (mixed $value): bool => $value !== null && $value !== '');
            }

            $found = array_filter($values, fn (mixed $value): bool => $value !== null);

            if ($found !== []) {
                // Without the "last changed" time: nobody edited the product.
                DB::table('product_families')->where('product_family_id', $familyId)
                    ->update(array_combine(array_map($this->familyColumn(...), array_keys($found)), $found));
            }

            $meta = $this->combine($items->map(fn (object $item): array => $metaOfItems->get($item->product_item_id, []))->all());

            foreach (array_chunk($meta, 500) as $rows) {
                DB::table('product_family_meta')->insert(array_map(fn (array $row): array => [
                    'product_family_id' => $familyId,
                    'product_family_meta_key' => $row[0],
                    'product_family_meta_value' => $row[1],
                ], $rows));
            }

            $this->archive($items, $values, $meta, $metaOfItems);
        }
    }

    /**
     * Every extra detail of the items. One that is in several items is kept once, but
     * one that is in the same item twice is kept twice.
     *
     * @param  array<int, list<array{string, ?string}>>  $metaByItem
     * @return list<array{string, ?string}>
     */
    private function combine(array $metaByItem): array
    {
        $combined = [];
        $kept = [];

        foreach ($metaByItem as $rows) {
            $seen = [];

            foreach ($rows as $row) {
                $id = serialize($row);
                $seen[$id] = ($seen[$id] ?? 0) + 1;

                if ($seen[$id] > ($kept[$id] ?? 0)) {
                    $kept[$id] = $seen[$id];
                    $combined[] = $row;
                }
            }
        }

        return $combined;
    }

    /**
     * @param  Collection<int, object>  $items
     * @param  array<string, mixed>  $values  what the family got
     * @param  list<array{string, ?string}>  $meta  what the family got
     * @param  Collection<int, list<array{string, ?string}>>  $metaOfItems
     */
    private function archive(Collection $items, array $values, array $meta, Collection $metaOfItems): void
    {
        $rows = [];

        foreach ($items as $item) {
            $own = [];

            if ($item->product_item_web_title !== null) {
                $own['web_title'] = $item->product_item_web_title;
            }

            foreach ($values as $field => $value) {
                if ($item->{$this->itemColumn($field)} !== $value) {
                    $own[$field] = $item->{$this->itemColumn($field)};
                }
            }

            $itemMeta = $metaOfItems->get($item->product_item_id, []);

            if ($itemMeta !== $meta) {
                $own['meta'] = $itemMeta;
            }

            if ($own !== []) {
                $rows[] = [
                    'product_item_id' => $item->product_item_id,
                    'product_family_id' => $item->product_family_id,
                    'product_item_details' => json_encode($own, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION),
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('product_item_details_archive')->insert($chunk);
        }
    }

    /**
     * Compares every old value with what was stored, before anything is removed. A value
     * must be in the family or in the archive. An exception here undoes the copy.
     */
    private function checkCopy(): void
    {
        DB::table('product_items')->chunkById(500, function (Collection $items): void {
            $familyIds = $items->pluck('product_family_id')->unique()->all();
            $itemIds = $items->pluck('product_item_id')->all();
            $families = DB::table('product_families')->whereIn('product_family_id', $familyIds)->get()->keyBy('product_family_id');
            $archive = DB::table('product_item_details_archive')->whereIn('product_item_id', $itemIds)->pluck('product_item_details', 'product_item_id');
            $familyMeta = DB::table('product_family_meta')->whereIn('product_family_id', $familyIds)->get()->groupBy('product_family_id');
            $itemMeta = DB::table('product_item_meta')->whereIn('product_item_id', $itemIds)->get()->groupBy('product_item_id');

            foreach ($items as $item) {
                $own = json_decode($archive[$item->product_item_id] ?? '{}', true, flags: JSON_THROW_ON_ERROR);
                $isComplete = ($own['web_title'] ?? null) === $item->product_item_web_title;

                foreach (self::FIELDS as $field) {
                    $kept = array_key_exists($field, $own) ? $own[$field] : $families[$item->product_family_id]->{$this->familyColumn($field)};
                    $isComplete = $isComplete && $kept === $item->{$this->itemColumn($field)};
                }

                $inFamily = $familyMeta->get($item->product_family_id, collect())
                    ->countBy(fn (object $row): string => serialize([$row->product_family_meta_key, $row->product_family_meta_value]));
                $inItem = $itemMeta->get($item->product_item_id, collect())
                    ->countBy(fn (object $row): string => serialize([$row->product_item_meta_key, $row->product_item_meta_value]));

                if (! $isComplete || $inItem->contains(fn (int $count, string $row): bool => $count > $inFamily->get($row, 0))) {
                    throw new RuntimeException("The details of product item {$item->product_item_id} were not copied completely. Nothing was removed.");
                }
            }
        }, 'product_item_id');
    }

    /**
     * Same as CatalogCache::clear(), without depending on how the application changes later.
     */
    private function clearCatalogCache(): void
    {
        DB::table('options')->updateOrInsert(['option_key' => 'cache_version'], ['option_value' => Str::random(16)]);
    }

    private function itemColumn(string $field): string
    {
        return "product_item_{$field}";
    }

    private function familyColumn(string $field): string
    {
        return "product_family_{$field}";
    }
};
