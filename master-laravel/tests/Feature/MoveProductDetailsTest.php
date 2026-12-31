<?php

namespace Tests\Feature;

use App\Models\ProductFamily;
use App\Models\ProductItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Moves details from items to families in the tables as they were before 2026-12-31.
 */
class MoveProductDetailsTest extends TestCase
{
    // Not RefreshDatabase: MySQL commits its transaction when a table is changed.
    use DatabaseMigrations;

    private ProductFamily $same;

    private ProductFamily $different;

    /** @var array<string, ProductItem> */
    private array $items;

    protected function setUp(): void
    {
        parent::setUp();

        $this->same = ProductFamily::factory()->create(['product_family_name' => 'Same']);
        $this->different = ProductFamily::factory()->create(['product_family_name' => 'Different', 'product_family_updated_at' => '2026-01-01 00:00:00']);
        ProductFamily::factory()->create(['product_family_name' => 'Without items']);
        $item = fn (ProductFamily $family, int $sort, string $status): ProductItem => ProductItem::factory()->for($family, 'family')
            ->create(['product_item_sort_order' => $sort, 'product_item_status' => $status]);
        $this->items = [
            'same 1' => $item($this->same, 10, 'published'),
            'same 2' => $item($this->same, 20, 'draft'),
            'draft' => $item($this->different, 10, 'draft'),
            'second' => $item($this->different, 30, 'published'),
            'first' => $item($this->different, 20, 'published'),
        ];

        foreach (array_reverse($this->migrations()) as $migration) {
            $migration->down();
        }

        $all = ['product_item_abv' => 40, 'product_item_ibu' => 5.5, 'product_item_thc_mg' => 2.25, 'product_item_country' => 'MX', 'product_item_state' => 'Jalisco',
            'product_item_region' => 'West', 'product_item_varietal' => 'Agave', 'product_item_style' => 'Añejo', 'product_item_origin' => 'Imported',
            'product_item_brewery' => 'Brewery', 'product_item_subtype' => 'Type', 'product_item_age_years' => 0];
        $this->fill('same 1', $all, [['flavor', '"Oak"'], ['flavor', '"Oak"'], ['note', '{"a": 1.0}']]);
        $this->fill('same 2', $all, [['flavor', '"Oak"'], ['flavor', '"Oak"'], ['note', '{"a": 1.0}']]);
        $this->fill('draft', ['product_item_abv' => 50, 'product_item_state' => 'Texas', 'product_item_web_title' => 'My <title> é'], [['flavor', '"oak"'], ['draft_only', null]]);
        $this->fill('first', ['product_item_abv' => 40, 'product_item_style' => 'Rye'], [['flavor', '"Oak"']]);
        $this->fill('second', ['product_item_abv' => 45, 'product_item_country' => 'US', 'product_item_style' => 'rye'], [['flavor', '"Oak"'], ['flavor', '"Oak"']]);
    }

    public function test_every_value_is_moved_or_archived_and_can_be_restored(): void
    {
        $items = DB::table('product_items')->orderBy('product_item_id')->get()->toArray();
        $meta = $this->itemMeta();

        $this->move();

        $this->assertFalse(Schema::hasTable('product_item_meta'));
        $this->assertSame([], array_values(preg_grep('/web_title|abv|ibu|thc|country|state|region|varietal|style|origin|brewery|subtype|age/', Schema::getColumnListing('product_items'))));
        $this->assertDatabaseCount('product_items', 5);

        // The same in every item: moved, and nothing to archive.
        $this->assertDatabaseHas('product_families', ['product_family_id' => $this->same->product_family_id, 'product_family_abv' => 40, 'product_family_ibu' => 5.5,
            'product_family_thc_mg' => 2.25, 'product_family_country' => 'MX', 'product_family_state' => 'Jalisco', 'product_family_region' => 'West',
            'product_family_varietal' => 'Agave', 'product_family_style' => 'Añejo', 'product_family_origin' => 'Imported', 'product_family_brewery' => 'Brewery',
            'product_family_subtype' => 'Type', 'product_family_age_years' => 0, 'product_family_locked_fields' => null]);
        $this->assertSame([['flavor', '"Oak"'], ['flavor', '"Oak"'], ['note', '{"a": 1.0}']], $this->familyMeta($this->same));
        $this->assertDatabaseMissing('product_item_details_archive', ['product_family_id' => $this->same->product_family_id]);

        // The first published item counts, and the others fill what it does not have.
        $this->assertDatabaseHas('product_families', ['product_family_id' => $this->different->product_family_id, 'product_family_abv' => 40, 'product_family_country' => 'US',
            'product_family_state' => 'Texas', 'product_family_style' => 'Rye', 'product_family_updated_at' => '2026-01-01 00:00:00']);
        $this->assertSame([['flavor', '"Oak"'], ['flavor', '"Oak"'], ['flavor', '"oak"'], ['draft_only', null]], $this->familyMeta($this->different));
        $this->assertDatabaseCount('product_item_details_archive', 3);

        foreach (array_reverse($this->migrations()) as $migration) {
            $migration->down();
        }

        $this->assertEquals($items, DB::table('product_items')->orderBy('product_item_id')->get()->toArray());
        $this->assertSame($meta, $this->itemMeta());
        // For the end of the test, which undoes every migration.
        $this->move();
    }

    public function test_it_continues_after_a_run_that_stopped_halfway(): void
    {
        $this->move();
        $moved = [$this->familyMeta($this->different), DB::table('product_item_details_archive')->orderBy('product_item_id')->get()->toArray()];

        $this->migrations()[2]->up();

        $this->assertEquals($moved, [$this->familyMeta($this->different), DB::table('product_item_details_archive')->orderBy('product_item_id')->get()->toArray()]);
    }

    public function test_the_changed_details_can_be_listed(): void
    {
        $this->move();

        $this->artisan('portal:list-changed-details')
            ->expectsOutputToContain('My <title> é')
            ->expectsOutputToContain('50')
            ->assertSuccessful();
    }

    /**
     * @return list<Migration>
     */
    private function migrations(): array
    {
        return array_map(fn (string $name): Migration => require database_path("migrations/2026_12_31_{$name}.php"), [
            '000100_add_product_details_to_product_families_table',
            '000110_create_product_family_meta_table',
            '000120_move_product_details_from_items_to_families',
        ]);
    }

    private function move(): void
    {
        foreach ($this->migrations() as $migration) {
            $migration->up();
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  list<array{string, ?string}>  $meta
     */
    private function fill(string $item, array $values, array $meta): void
    {
        $id = $this->items[$item]->product_item_id;
        DB::table('product_items')->where('product_item_id', $id)->update($values);

        foreach ($meta as [$key, $value]) {
            DB::table('product_item_meta')->insert(['product_item_id' => $id, 'product_item_meta_key' => $key, 'product_item_meta_value' => $value]);
        }
    }

    /**
     * @return list<array{string, ?string}>
     */
    private function familyMeta(ProductFamily $family): array
    {
        return DB::table('product_family_meta')->where('product_family_id', $family->product_family_id)->orderBy('product_family_meta_id')->get()
            ->map(fn (object $row): array => [$row->product_family_meta_key, $row->product_family_meta_value])->all();
    }

    /**
     * @return list<array{int, string, ?string}>
     */
    private function itemMeta(): array
    {
        return DB::table('product_item_meta')->orderBy('product_item_id')->orderBy('product_item_meta_id')->get()
            ->map(fn (object $row): array => [$row->product_item_id, $row->product_item_meta_key, $row->product_item_meta_value])->all();
    }
}
