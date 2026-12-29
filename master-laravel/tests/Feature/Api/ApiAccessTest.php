<?php

namespace Tests\Feature\Api;

use App\Enums\ApiKeyAction;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\Department;
use App\Models\Option;
use App\Models\User;
use App\Services\ApiKeyService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;

class ApiAccessTest extends ApiTestCase
{
    public function test_a_request_without_a_correct_key_is_refused(): void
    {
        $key = app(ApiKeyService::class)->create(ApiClient::factory()->create());
        $refused = ['error' => ['code' => 'invalid_key', 'message' => 'The API key is missing, wrong or cancelled.']];

        foreach (['products', 'products/012345678905', 'brands', 'brands/1', 'departments', 'departments/1', 'categories', 'categories/1', 'other'] as $path) {
            $this->get("/api/v1/{$path}")->assertUnauthorized()->assertExactJson($refused)->assertHeader('WWW-Authenticate', 'Bearer');
        }

        $this->withToken("{$key}x")->get('/api/v1/brands')->assertUnauthorized();
        $this->withToken('')->get('/api/v1/brands')->assertUnauthorized();
        $this->withToken(ApiKey::hash($key))->get('/api/v1/brands')->assertUnauthorized();
        $this->flushHeaders()->get("/api/v1/brands?key={$key}")->assertUnauthorized();
        $this->withBasicAuth('website', $key)->get('/api/v1/brands')->assertUnauthorized();
        $this->assertNull(ApiKey::sole()->last_used_at);
    }

    public function test_a_cancelled_key_stops_working_and_the_other_key_keeps_working(): void
    {
        $client = ApiClient::factory()->create();
        [$old, $new] = [app(ApiKeyService::class)->create($client), app(ApiKeyService::class)->create($client)];
        $this->withToken($old)->get('/api/v1/brands')->assertOk();

        app(ApiKeyService::class)->cancel($client->keys()->oldest('id')->first());

        $this->withToken($old)->get('/api/v1/brands')->assertUnauthorized()->assertJsonPath('error.code', 'invalid_key');
        $this->withToken($new)->get('/api/v1/brands')->assertOk();
    }

    public function test_a_deleted_key_stops_working_and_the_other_keys_keep_working(): void
    {
        $client = ApiClient::factory()->create();
        $keys = array_map(fn (): string => app(ApiKeyService::class)->create($client), range(1, 4));

        foreach ($keys as $key) {
            $this->withToken($key)->get('/api/v1/brands')->assertOk();
        }
        app(ApiKeyService::class)->delete($client->keys()->oldest('id')->first(), User::factory()->create());

        $this->withToken($keys[0])->get('/api/v1/brands')->assertUnauthorized()->assertJsonPath('error.code', 'invalid_key');
        $this->withToken($keys[3])->get('/api/v1/brands')->assertOk();
    }

    public function test_a_paused_key_is_refused_until_it_is_resumed(): void
    {
        Option::store(['cache_enabled' => '1']);
        $client = ApiClient::factory()->create();
        $admin = User::factory()->create();
        [$paused, $other] = [app(ApiKeyService::class)->create($client), app(ApiKeyService::class)->create($client)];
        $key = $client->keys()->oldest('id')->first();

        // Also refused when the key was just used and the response is still in the cache.
        $this->withToken($paused)->get('/api/v1/brands')->assertOk();
        app(ApiKeyService::class)->change($key, ApiKeyAction::Paused, $admin);
        $this->travel(5)->minutes();

        foreach (['products', 'products/012345678905', 'brands', 'brands/1', 'departments', 'departments/1', 'categories', 'categories/1', 'other'] as $path) {
            $this->withToken($paused)->get("/api/v1/{$path}")->assertForbidden()
                ->assertExactJson(['error' => ['code' => 'key_paused', 'message' => 'This API key is paused.']]);
        }
        $this->assertTrue($key->fresh()->last_used_at->lt(now()->subMinute()));
        $this->assertDatabaseHas('api_request_logs', ['api_client_id' => $client->id, 'key_start' => $key->key_start, 'status' => 403]);
        $this->withToken($other)->get('/api/v1/brands')->assertOk();

        app(ApiKeyService::class)->change($key, ApiKeyAction::Resumed, $admin);
        $this->withToken($paused)->get('/api/v1/brands')->assertOk();
    }

    #[TestWith(['suspended', 'access_suspended'])]
    #[TestWith(['expired', 'access_expired'])]
    #[TestWith(['scheduled', 'access_not_started'])]
    public function test_a_website_without_access_today_is_refused(string $state, string $code): void
    {
        $this->actingAsWebsite(ApiClient::factory()->{$state}()->create());

        $this->get('/api/v1/brands')->assertForbidden()->assertJsonPath('error.code', $code);
        $this->assertNull(ApiKey::sole()->last_used_at);
    }

    public function test_access_ends_after_the_last_day_in_the_portal_timezone(): void
    {
        config(['portal.timezone' => 'America/Chicago']);
        $this->actingAsWebsite(ApiClient::factory()->create(['starts_on' => '2026-06-10', 'ends_on' => '2026-06-20']));

        foreach ([
            '2026-06-10 04:59:59' => 'access_not_started',
            '2026-06-10 05:00:00' => null,
            '2026-06-21 04:59:59' => null,
            '2026-06-21 05:00:00' => 'access_expired',
        ] as $utc => $code) {
            Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
            $this->get('/api/v1/brands')->assertStatus($code ? 403 : 200)->assertJsonPath('error.code', $code);
        }
    }

    public function test_the_last_use_of_a_key_is_saved_at_most_once_a_minute(): void
    {
        $this->actingAsWebsite();
        $updatedAt = ApiKey::sole()->updated_at;

        foreach (['2027-01-01 10:00:00' => '10:00:00', '2027-01-01 10:00:59' => '10:00:00', '2027-01-01 10:01:00' => '10:01:00'] as $now => $saved) {
            Carbon::setTestNow($now);
            ApiClient::query()->update(['starts_on' => '2026-01-01', 'ends_on' => '2027-12-31']);
            $this->get('/api/v1/brands')->assertOk();
            $this->assertSame($saved, ApiKey::sole()->last_used_at->format('H:i:s'));
        }
        $this->assertTrue($updatedAt->equalTo(ApiKey::sole()->updated_at));
    }

    public function test_the_request_limit_is_shared_by_the_keys_of_one_website(): void
    {
        config(['portal.api.requests_per_minute' => 2]);
        $client = $this->actingAsWebsite();
        $this->get('/api/v1/brands')->assertOk()->assertHeader('X-RateLimit-Limit', 2);

        $this->actingAsWebsite($client);
        $this->get('/api/v1/departments')->assertOk();
        $response = $this->get('/api/v1/brands')->assertTooManyRequests()->assertJsonPath('error.code', 'too_many_requests');
        $this->assertGreaterThan(0, (int) $response->headers->get('Retry-After'));

        $this->actingAsWebsite();
        $this->get('/api/v1/brands')->assertOk();

        $this->travel(61)->seconds();
        $this->actingAsWebsite($client = ApiClient::factory()->create());
        $this->get('/api/v1/brands')->assertOk();
    }

    public function test_the_approved_limit_is_120_requests_a_minute(): void
    {
        $this->actingAsWebsite();

        $this->get('/api/v1/brands')->assertOk()->assertHeader('X-RateLimit-Limit', 120)->assertHeader('X-RateLimit-Remaining', 119);
    }

    public function test_requests_with_a_wrong_key_are_limited_per_address_and_then_not_logged(): void
    {
        $this->assertSame(60, config('portal.api.wrong_key_requests_per_minute'));
        config(['portal.api.wrong_key_requests_per_minute' => 2]);
        $this->freezeTime();

        $this->getJson('/api/v1/brands')->assertUnauthorized();
        $this->withToken('lmp_wrong')->getJson('/api/v1/brands')->assertUnauthorized();
        $this->getJson('/api/v1/brands')->assertTooManyRequests()
            ->assertHeader('Retry-After', '60')->assertJsonPath('error.code', 'too_many_requests');
        $this->assertDatabaseCount('api_request_logs', 2);

        // Another address, and a correct key from the same address, are not affected.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->getJson('/api/v1/brands')->assertUnauthorized();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->actingAsWebsite();
        $this->getJson('/api/v1/brands')->assertOk();
        $this->assertDatabaseCount('api_request_logs', 4);

        $this->travel(61)->seconds();
        $this->withToken('lmp_wrong')->getJson('/api/v1/brands')->assertUnauthorized();
    }

    public function test_the_api_is_read_only_and_every_error_has_the_same_form(): void
    {
        $this->actingAsWebsite();
        $department = Department::factory()->create();

        foreach (['post', 'put', 'patch', 'delete'] as $method) {
            $this->{$method}("/api/v1/departments/{$department->department_id}")->assertNotFound()->assertJsonPath('error.code', 'not_found');
        }
        $this->get('/api/v1/other/address')->assertNotFound()->assertJsonPath('error.code', 'not_found');
        $this->get('/api/other')->assertNotFound()->assertJsonPath('error.code', 'not_found');
        $this->assertModelExists($department);
    }

    public function test_an_unexpected_error_does_not_show_its_details(): void
    {
        config(['app.debug' => true]);
        Route::get('/api/broken', fn () => throw new RuntimeException('secret detail'));

        $this->get('/api/broken')->assertInternalServerError()
            ->assertExactJson(['error' => ['code' => 'server_error', 'message' => 'Something went wrong on our side. Try again later.']]);
    }

    public function test_web_pages_of_other_sites_cannot_read_the_api(): void
    {
        $this->actingAsWebsite();

        $this->get('/api/v1/brands', ['Origin' => 'https://example.com'])->assertOk()->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_requests_do_not_start_a_session(): void
    {
        $this->actingAsWebsite();

        $this->assertSame([], $this->get('/api/v1/brands')->assertOk()->headers->getCookies());
        $this->assertSame(0, DB::table('sessions')->count());
    }
}
