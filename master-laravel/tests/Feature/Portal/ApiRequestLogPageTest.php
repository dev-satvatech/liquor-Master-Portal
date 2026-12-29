<?php

namespace Tests\Feature\Portal;

use App\Enums\ApiRequestResult;
use App\Enums\PortalRole;
use App\Models\ApiClient;
use App\Models\ApiRequestLog;
use App\Models\User;
use App\Support\PortalTimezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApiRequestLogPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/portal/api-logs')->assertRedirect('/portal/login');
    }

    #[TestWith([PortalRole::Staff, false])]
    #[TestWith([PortalRole::Admin, true])]
    public function test_roles_without_the_permission_have_no_access(PortalRole $role, bool $removePermissions): void
    {
        $this->actingAs(User::factory()->portal($role)->create());

        if ($removePermissions) {
            Role::findByName($role->value)->syncPermissions([]);
        }

        $this->get('/portal')->assertOk()->assertDontSee('Request log');
        $this->get('/portal/api-logs')->assertForbidden();
    }

    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::SuperAdmin])]
    public function test_the_log_is_shown_newest_first_in_the_portal_timezone(PortalRole $role): void
    {
        $this->signIn($role);
        $client = ApiClient::factory()->create(['name' => 'Smith & Sons']);
        $this->log('/api/v1/older', ['created_at' => '2026-07-01 04:59:58']);
        $this->log('/api/v1/<b>newer</b>', [
            'api_client_id' => $client->id, 'client_name' => 'Earlier name', 'key_start' => 'lmp_abcd',
            'status' => 429, 'duration_ms' => 1234, 'ip_address' => '203.0.113.9', 'created_at' => '2026-07-01 05:00:01',
        ]);

        $this->get('/portal')->assertSee(route('portal.api-logs.index'));
        $this->get('/portal/api-logs')->assertOk()
            ->assertSeeInOrder([
                'Jul 1, 2026', '12:00:01 AM CDT', 'Smith & Sons', 'Key lmp_abcd…', 'GET /api/v1/<b>newer</b>', '429 Too many requests', '1,234 ms', '203.0.113.9',
                'Jun 30, 2026', '11:59:58 PM CDT', 'Unknown', 'No valid key', 'GET /api/v1/older', '200 Successful',
            ])
            ->assertDontSee('Earlier name')
            ->assertSee(route('portal.api-clients.edit', $client));
    }

    public function test_the_log_can_be_empty(): void
    {
        $this->signIn();

        $this->get('/portal/api-logs')->assertOk()->assertSee('Requests appear here when a client website uses the API.');
        $this->get('/portal/api-logs?result=errors')->assertOk()->assertSee('Change the search or filters.');
    }

    public function test_filter_by_website(): void
    {
        $this->signIn();
        [$one, $two, $gone] = ApiClient::factory()->count(3)->create()->all();
        $this->log('/one', ['api_client_id' => $one->id, 'client_name' => $one->name]);
        $this->log('/two', ['api_client_id' => $two->id, 'client_name' => $two->name]);
        $this->log('/gone', ['api_client_id' => $gone->id, 'client_name' => $gone->name]);
        $this->log('/unknown');
        $gone->delete();

        $this->assertListed(['/one'], ['website' => $one->id]);
        $this->assertListed(['/gone'], ['website' => 'deleted']);
        $this->assertListed(['/unknown'], ['website' => 'unknown']);
        $this->assertListed(['/unknown', '/gone', '/two', '/one'], ['website' => 'other']);
        $this->get('/portal/api-logs')->assertSee("{$gone->name} (deleted)");
        $this->get("/portal/api-clients/{$two->id}/edit")->assertSee("/portal/api-logs?website={$two->id}");
    }

    public function test_filter_by_result(): void
    {
        $this->signIn();
        $statuses = [200, 304, 400, 401, 403, 404, 405, 422, 429, 500, 503];

        foreach ($statuses as $status) {
            $this->log("/{$status}", ['status' => $status]);
        }

        foreach (ApiRequestResult::cases() as $result) {
            $expected = array_filter($statuses, fn (int $status): bool => ApiRequestResult::fromStatus($status) === $result);
            $this->assertNotEmpty($expected);
            $this->assertListed(array_map(fn (int $status): string => "/{$status}", array_reverse($expected)), ['result' => $result->value]);
        }

        $this->assertListed(['/503', '/500', '/429', '/422', '/405', '/404', '/403', '/401', '/400'], ['result' => 'errors']);
    }

    public function test_filter_by_day_uses_the_portal_timezone(): void
    {
        $this->signIn();
        // The clocks change on November 1, 2026, so that day has 25 hours.
        $this->log('/before', ['created_at' => '2026-11-01 04:59:59']);
        $this->log('/first', ['created_at' => '2026-11-01 05:00:00']);
        $this->log('/last', ['created_at' => '2026-11-02 05:59:59']);
        $this->log('/after', ['created_at' => '2026-11-02 06:00:00']);

        $this->assertListed(['/last', '/first'], ['from' => '2026-11-01', 'to' => '2026-11-01']);
        $this->assertListed(['/after', '/last', '/first'], ['from' => '2026-11-01']);
        $this->assertListed(['/last', '/first', '/before'], ['to' => '2026-11-01']);
        $this->assertListed([], ['from' => '2026-11-02', 'to' => '2026-10-31']);
        $this->assertListed(['/after', '/last', '/first', '/before'], ['from' => '2026-02-31', 'to' => 'today']);
    }

    public function test_search_by_address_key_and_ip(): void
    {
        $this->signIn();
        $this->log('/api/v1/products/012345678905');
        $this->log('/api/v1/brands', ['key_start' => 'lmp_wxyz']);
        $this->log('/api/v1/departments', ['ip_address' => '203.0.113.9', 'status' => 404]);

        $this->assertListed(['/api/v1/products/012345678905'], ['q' => ' 0123456 ']);
        $this->assertListed(['/api/v1/brands'], ['q' => 'wxyz']);
        $this->assertListed(['/api/v1/departments'], ['q' => '203.0.113']);
        $this->assertListed([], ['q' => '203.0.113', 'result' => 'successful']);
    }

    public function test_pages_keep_the_filters_and_do_not_count_the_log(): void
    {
        $this->signIn();
        $client = ApiClient::factory()->create();

        foreach (range(1, 5) as $number) {
            $this->log("/{$number}", ['status' => 404, 'api_client_id' => $client->id, 'client_name' => $client->name]);
        }

        DB::enableQueryLog();
        $this->get('/portal/api-logs?result=not_found&per_page=custom&per_page_custom=2')->assertOk()
            ->assertSee('Showing 1–2')->assertDontSee('Showing 1–2 of')->assertSee('result=not_found')->assertSee('page=2');
        $queries = collect(DB::getQueryLog())->pluck('query')->filter(fn (string $query): bool => str_contains($query, 'api_request_logs'));
        $this->assertCount(1, $queries);
        $this->assertStringNotContainsString('count(', $queries->first());

        $this->assertListed(['/3', '/2'], ['page' => 2, 'result' => 'not_found', 'per_page' => 'custom', 'per_page_custom' => 2]);
        $this->get('/portal/api-logs?page=3')->assertOk()->assertSee('Showing 5–5');
    }

    private function signIn(PortalRole $role = PortalRole::Admin): void
    {
        $this->actingAs(User::factory()->portal($role)->create());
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

    public function test_the_time_is_below_the_date_in_the_portal_timezone(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::SuperAdmin)->create());
        (new ApiRequestLog)->forceFill(['method' => 'GET', 'address' => '/api/v1/brands', 'status' => 200, 'duration_ms' => 1, 'created_at' => '2026-12-30 05:26:02'])->save();

        $this->get('/portal/api-logs')->assertOk()->assertSee('<th scope="col">Date</th>', false)->assertDontSee('<th scope="col">Time</th>', false)
            ->assertSee('<span class="cell-strong">Dec 29, 2026</span> <small>11:26:02 PM CST</small>', false);

        app(PortalTimezone::class)->save('+05:30');
        $this->get('/portal/api-logs')->assertSee('<span class="cell-strong">Dec 30, 2026</span> <small>10:56:02 AM UTC+05:30</small>', false);
    }

    /**
     * @param  list<string>  $addresses  newest first
     * @param  array<string, mixed>  $filters
     */
    private function assertListed(array $addresses, array $filters): void
    {
        $logs = $this->get('/portal/api-logs?'.http_build_query($filters))->assertOk()->viewData('logs');

        $this->assertSame($addresses, $logs->pluck('address')->all());
    }
}
