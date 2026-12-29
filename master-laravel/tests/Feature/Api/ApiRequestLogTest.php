<?php

namespace Tests\Feature\Api;

use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\ApiRequestLog;
use App\Services\ApiKeyService;
use Illuminate\Support\Facades\Schema;

class ApiRequestLogTest extends ApiTestCase
{
    public function test_a_request_is_logged(): void
    {
        $client = $this->actingAsWebsite();

        $this->get('/api/v1/brands?page=2&per_page=10')->assertOk();

        $log = ApiRequestLog::sole();
        $this->assertTrue($log->client->is($client));
        $this->assertSame(
            [$client->name, ApiKey::sole()->key_start, 'GET', '/api/v1/brands?page=2&per_page=10', 200, '127.0.0.1'],
            [$log->client_name, $log->key_start, $log->method, $log->address, $log->status, $log->ip_address],
        );
        $this->assertGreaterThanOrEqual(0, $log->duration_ms);
        $this->assertNotNull($log->created_at);
    }

    public function test_refused_requests_are_logged_too(): void
    {
        config(['portal.api.limits.requests_per_minute' => 1]);
        $this->get('/api/v1/brands')->assertUnauthorized();
        $expired = $this->actingAsWebsite(ApiClient::factory()->expired()->create());
        $this->get('/api/v1/brands')->assertForbidden();
        $active = $this->actingAsWebsite();
        $this->post('/api/v1/unknown')->assertNotFound();
        $this->get('/api/v1/brands?page=0')->assertTooManyRequests();

        $this->assertSame(
            [[null, 'GET', 401], [$expired->id, 'GET', 403], [$active->id, 'POST', 404], [$active->id, 'GET', 429]],
            ApiRequestLog::orderBy('id')->get()->map(fn (ApiRequestLog $log): array => [$log->api_client_id, $log->method, $log->status])->all(),
        );
    }

    public function test_a_key_is_never_stored(): void
    {
        $client = $this->actingAsWebsite();
        $key = app(ApiKeyService::class)->create($client);
        $encoded = str_replace('_', '%5F', $key);

        $this->get("/api/v1/brands?key={$key}")->assertOk();
        $this->get("/api/v1/brands?key={$encoded}&page=1")->assertOk();
        $this->get("/api/v1/{$key}")->assertNotFound();
        $this->get('/api/v1/brands?x='.str_repeat('a', 460).$key)->assertOk();

        $logs = ApiRequestLog::orderBy('id')->pluck('address');
        $this->assertSame(['/api/v1/brands?key=[key removed]', '/api/v1/brands?key=[key removed]&page=1', '/api/v1/[key removed]'], $logs->take(3)->all());
        $this->assertStringNotContainsString(substr($key, 4, 8), $logs->join(' '));
    }

    public function test_long_and_unreadable_addresses_do_not_break_the_api(): void
    {
        $this->actingAsWebsite();

        $this->get('/api/v1/brands?x='.str_repeat('é', 900))->assertOk();
        $this->get('/api/v1/brands?x=%FF%FE')->assertOk();

        $this->assertDatabaseCount('api_request_logs', 2);
        $this->assertSame(500, mb_strlen(ApiRequestLog::oldest('id')->first()->address));
    }

    public function test_the_api_still_answers_when_the_log_cannot_be_written(): void
    {
        $this->actingAsWebsite();
        Schema::drop('api_request_logs');

        $this->get('/api/v1/brands')->assertOk();
    }

    public function test_the_log_stays_when_its_website_is_deleted(): void
    {
        $client = $this->actingAsWebsite();
        $this->get('/api/v1/brands')->assertOk();

        $client->delete();

        $this->assertDatabaseHas('api_request_logs', ['api_client_id' => null, 'client_name' => $client->name]);
        $this->get('/api/v1/brands')->assertUnauthorized();
    }

    public function test_the_daily_cleanup_deletes_logs_after_90_days(): void
    {
        $this->actingAsWebsite();
        $this->get('/api/v1/brands?old=1');
        $this->get('/api/v1/brands?old=0');
        ApiRequestLog::where('address', 'like', '%old=1')->update(['created_at' => now()->subDays(91)]);
        ApiRequestLog::where('address', 'like', '%old=0')->update(['created_at' => now()->subDays(89)]);

        $this->artisan('schedule:list')->expectsOutputToContain('model:prune')->assertSuccessful();
        $this->artisan('model:prune', ['--model' => [ApiRequestLog::class]])->assertSuccessful();

        $this->assertSame('/api/v1/brands?old=0', ApiRequestLog::sole()->address);
    }
}
