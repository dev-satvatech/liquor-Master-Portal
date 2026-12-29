<?php

namespace Tests\Feature\Portal;

use App\Enums\PortalRole;
use App\Models\ApiClient;
use App\Models\ApiRequestLog;
use App\Models\Brand;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Support\PortalTimezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::SuperAdmin])]
    public function test_managers_see_all_numbers(PortalRole $role): void
    {
        $brand = Brand::factory()->create();
        Brand::factory()->create(['brand_is_active' => false]);
        $family = ProductFamily::factory()->create(['brand_id' => $brand, 'product_family_status' => 'published']);
        ProductFamily::factory()->create(['brand_id' => $brand]);
        ProductItem::factory()->published()->count(2)->create(['product_family_id' => $family]);
        ProductItem::factory()->create(['product_family_id' => $family]);
        ApiClient::factory()->create();
        ApiClient::factory()->suspended()->create();
        ApiClient::factory()->expired()->create();
        ApiClient::factory()->scheduled()->create();

        $this->assertSame([
            'Product families' => [2, '1 published, 1 draft'],
            'Product items' => [3, '2 published, 1 draft'],
            'Brands' => [2, '1 active'],
            'Active client websites' => [1, 'Of 4 in total'],
        ], $this->numbers($this->open($role)));
    }

    public function test_staff_sees_nothing_about_client_websites(): void
    {
        $client = ApiClient::factory()->expired()->create(['name' => 'Secret website']);
        $this->log('/api/v1/secret', ['api_client_id' => $client->id, 'client_name' => $client->name]);

        DB::enableQueryLog();
        $page = $this->open(PortalRole::Staff)
            ->assertDontSee('Secret website')->assertDontSee('/api/v1/secret')
            ->assertDontSee('Recent API requests')->assertDontSee('lient website')
            ->assertSee('Nothing needs attention right now.');

        $this->assertSame(['Product families', 'Product items', 'Brands'], array_keys($this->numbers($page)));
        $this->assertEmpty(array_filter(DB::getQueryLog(), fn (array $query): bool => (bool) preg_match('/api_(clients|request_logs)/', $query['query'])));
    }

    public function test_a_user_without_permissions_sees_an_empty_dashboard(): void
    {
        ProductFamily::factory()->create();
        $user = User::factory()->portal()->create();
        Role::findByName(PortalRole::Staff->value)->syncPermissions([]);

        $this->actingAs($user)->get('/portal')->assertOk()
            ->assertDontSee('Product families')->assertDontSee('Recent API requests')->assertDontSee('Needs attention');
    }

    public function test_an_empty_portal_shows_zeros_and_messages(): void
    {
        $page = $this->open()->assertSee('No requests yet')->assertSee('Nothing needs attention right now.');

        $this->assertSame([0, 0, 0, 0], array_column($this->numbers($page), 0));
    }

    public function test_attention_counts_match_the_linked_lists(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $complete = ProductFamily::factory()->create();
        $complete->addMedia(UploadedFile::fake()->image('a.png', 20, 20))->toMediaCollection('images');
        ProductBarcode::factory()->for(ProductItem::factory()->for($complete, 'family'), 'item')->create();

        // Two items without a barcode count as one product family. An image of an item is not one of the family.
        $incomplete = ProductFamily::factory()->create();
        $items = ProductItem::factory()->count(2)->for($incomplete, 'family')->create();
        $items[0]->addMedia(UploadedFile::fake()->image('b.png', 20, 20))->toMediaCollection('images');
        $withoutItems = ProductFamily::factory()->create();

        $expired = ApiClient::factory()->expired()->count(3)->create();
        $ending = ApiClient::factory()->create(['ends_on' => now()->addDays(10)->toDateString()]);
        ApiClient::factory()->create();

        $page = $this->open();
        $attention = collect($page->viewData('attention'));
        $this->assertSame([3, 1, 2, 1], $attention->pluck('count')->all());

        $expected = [
            ['clients', $expired->modelKeys()],
            ['clients', [$ending->id]],
            ['families', [$incomplete->product_family_id, $withoutItems->product_family_id]],
            ['families', [$incomplete->product_family_id]],
        ];

        foreach ($expected as $index => [$list, $keys]) {
            $page->assertSee($attention[$index]['url']);
            $this->assertEqualsCanonicalizing($keys, $this->get($attention[$index]['url'])->assertOk()->viewData($list)->modelKeys());
        }
    }

    public function test_ending_soon_counts_days_in_the_portal_timezone(): void
    {
        // Still June 30 in Chicago, so the last day that counts is July 30.
        $this->travelTo('2026-07-01 04:30:00');

        foreach (['2026-06-29', '2026-06-30', '2026-07-30', '2026-07-31'] as $day) {
            ApiClient::factory()->create(['name' => $day, 'starts_on' => '2026-01-01', 'ends_on' => $day]);
        }

        ApiClient::factory()->suspended()->create(['starts_on' => '2026-01-01', 'ends_on' => '2026-07-10']);
        ApiClient::factory()->create(['starts_on' => '2026-07-05', 'ends_on' => '2026-07-10']);

        $this->assertSame(['2026-06-30', '2026-07-30'], ApiClient::endingSoon()->orderBy('name')->pluck('name')->all());

        app(PortalTimezone::class)->save('+05:30');
        $this->assertSame(['2026-07-30', '2026-07-31'], ApiClient::endingSoon()->orderBy('name')->pluck('name')->all());
    }

    public function test_the_newest_requests_are_shown_without_counting_the_log(): void
    {
        foreach (range(1, 10) as $number) {
            $this->log("/api/v1/number-{$number}", ['created_at' => "2026-07-01 05:00:{$number}"]);
        }

        DB::enableQueryLog();
        $page = $this->open()->assertSee('Jul 1, 2026 12:00 AM CDT')->assertSee(route('portal.api-logs.index'));

        $this->assertSame(range(10, 3), $page->viewData('requests')->map(fn (ApiRequestLog $log): int => (int) str($log->address)->afterLast('-')->toString())->all());
        $queries = array_filter(array_column(DB::getQueryLog(), 'query'), fn (string $query): bool => str_contains($query, 'api_request_logs'));
        $this->assertCount(1, $queries);
        $this->assertStringContainsString('limit 8', reset($queries));
    }

    private function open(PortalRole $role = PortalRole::Admin): TestResponse
    {
        return $this->actingAs(User::factory()->portal($role)->create())->get('/portal')->assertOk();
    }

    /**
     * @return array<string, array{int, string}> label => [value, note]
     */
    private function numbers(TestResponse $page): array
    {
        $numbers = [];

        foreach ($page->viewData('numbers') as $number) {
            $page->assertSeeInOrder([$number['label'], number_format($number['value']), $number['note']]);
            $numbers[$number['label']] = [$number['value'], $number['note']];
        }

        return $numbers;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function log(string $address, array $values = []): void
    {
        (new ApiRequestLog)->forceFill([
            'method' => 'GET', 'address' => $address, 'status' => 200, 'duration_ms' => 12, 'created_at' => now(), ...$values,
        ])->save();
    }
}
