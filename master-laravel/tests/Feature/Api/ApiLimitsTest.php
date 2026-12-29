<?php

namespace Tests\Feature\Api;

use App\Enums\ApiKeyAction;
use App\Exceptions\ApiErrorRenderer;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\User;
use App\Services\ApiKeyService;
use App\Services\ApiLimits;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PDOException;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\ErrorHandler\Error\FatalError;
use Throwable;

class ApiLimitsTest extends ApiTestCase
{
    public function test_every_key_has_its_own_count_also_within_one_website(): void
    {
        $this->defaults(['requests_per_minute' => 2]);
        $website = ApiClient::factory()->create();
        $keys = [$this->newKey($website), $this->newKey($website), $this->newKey(ApiClient::factory()->create())];

        foreach ($keys as $key) {
            $this->brands($key)->assertOk()->assertHeader('X-RateLimit-Limit', 2)->assertHeader('X-RateLimit-Remaining', 1);
        }
        foreach ($keys as $key) {
            $this->brands($key)->assertOk()->assertHeader('X-RateLimit-Remaining', 0);
        }
        foreach ($keys as $key) {
            $this->brands($key)->assertTooManyRequests()->assertJsonPath('error.code', 'too_many_requests');
        }
    }

    public function test_the_defaults_without_any_setting(): void
    {
        $this->brands($this->newKey())->assertOk()
            ->assertHeader('X-RateLimit-Limit', 120)->assertHeader('X-RateLimit-Remaining', 119)
            ->assertHeader('X-RateLimit-Limit-Hour', 7200)->assertHeader('X-RateLimit-Remaining-Hour', 7199)
            ->assertHeader('X-RateLimit-Limit-Day', 172800)->assertHeader('X-RateLimit-Remaining-Day', 172799);
    }

    #[TestWith(['requests_per_minute', 60])]
    #[TestWith(['requests_per_hour', 3600])]
    #[TestWith(['requests_per_day', 86400])]
    public function test_a_count_starts_again_after_its_interval(string $limit, int $seconds): void
    {
        $this->freezeSecond();
        $this->defaults([$limit => 1]);
        $key = $this->newKey();
        $this->brands($key)->assertOk();

        $this->travel($seconds - 5)->seconds();
        $this->brands($key)->assertTooManyRequests()
            ->assertHeader('Retry-After', 5)
            ->assertHeader('X-RateLimit-Reset', now()->addSeconds(5)->getTimestamp());

        $this->travel(6)->seconds();
        $this->brands($key)->assertOk();
    }

    public function test_a_custom_limit_counts_for_that_key_only(): void
    {
        $this->defaults(['requests_per_minute' => 2]);
        $website = ApiClient::factory()->create();
        [$custom, $default] = [$this->newKey($website), $this->newKey($website)];
        $this->model($custom)->update(['requests_per_minute' => 5]);

        $this->brands($custom)->assertHeader('X-RateLimit-Limit', 5)->assertHeader('X-RateLimit-Limit-Hour', 7200);
        $this->brands($default)->assertHeader('X-RateLimit-Limit', 2);

        // A new default changes only the key without a custom limit.
        $this->defaults(['requests_per_minute' => 9]);
        $this->brands($custom)->assertHeader('X-RateLimit-Limit', 5);
        $this->brands($default)->assertHeader('X-RateLimit-Limit', 9);
    }

    public function test_a_change_counts_from_the_next_request_and_refused_requests_do_not_use_it_up(): void
    {
        $this->defaults(['requests_per_minute' => 1]);
        $key = $this->newKey();
        $this->brands($key)->assertOk();

        foreach (range(1, 5) as $ignored) {
            $this->brands($key)->assertTooManyRequests()->assertHeader('X-RateLimit-Remaining', 0)->assertHeader('X-RateLimit-Remaining-Hour', 7199);
        }

        $this->defaults(['requests_per_minute' => 3]);
        $this->brands($key)->assertOk()->assertHeader('X-RateLimit-Remaining', 1);
        $this->defaults(['requests_per_minute' => 2]);
        $this->brands($key)->assertTooManyRequests();
    }

    public function test_a_paused_key_is_refused_whatever_its_limits_are_and_is_not_counted(): void
    {
        $key = $this->newKey();
        $this->model($key)->update(['requests_per_minute' => 100000]);
        app(ApiKeyService::class)->change($this->model($key), ApiKeyAction::Paused, $user = User::factory()->create());

        $this->brands($key)->assertForbidden()->assertJsonPath('error.code', 'key_paused')->assertHeaderMissing('X-RateLimit-Limit');

        app(ApiKeyService::class)->change($this->model($key), ApiKeyAction::Resumed, $user);
        $this->brands($key)->assertOk()->assertHeader('X-RateLimit-Remaining', 99999);
    }

    public function test_a_payload_above_the_limit_of_the_key_is_refused(): void
    {
        $key = $this->newKey();
        $this->model($key)->update(['max_payload_kb' => 1]);
        $send = fn (string $key, int $bytes, array $server = []) => $this->withToken($key)
            ->call('GET', '/api/v1/brands', server: $this->transformHeadersToServerVars($this->defaultHeaders) + $server, content: str_repeat('a', $bytes));

        $send($key, 1024)->assertOk();
        $send($key, 1025)->assertStatus(413)->assertJsonPath('error.code', 'payload_too_large')->assertHeader('X-RateLimit-Remaining', 118);
        $send($key, 0, ['CONTENT_LENGTH' => '5000'])->assertStatus(413);
        $send($this->newKey(), 1025)->assertOk();
    }

    public function test_a_request_that_takes_too_long_is_stopped_before_its_next_query(): void
    {
        Route::middleware('api')->get('api/slow', function (): string {
            usleep(1_100_000);
            DB::table('brands')->count();

            return 'done';
        });
        $key = $this->newKey();
        $this->withToken($key)->get('/api/slow')->assertOk();
        $this->model($key)->update(['timeout_seconds' => 1]);

        $this->withToken($key)->get('/api/slow')->assertStatus(504)->assertJsonPath('error.code', 'timeout')->assertHeader('X-RateLimit-Remaining', 118);
        $this->assertDatabaseHas('api_request_logs', ['status' => 504]);
        $this->brands($key)->assertOk();
    }

    public function test_mysql_stops_a_slow_query(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Only MySQL can stop a query.');
        }

        Route::middleware('api')->get('api/slow', fn () => DB::select('select count(*) from information_schema.columns a, information_schema.columns b, information_schema.columns c'));
        $key = $this->newKey();
        $this->model($key)->update(['timeout_seconds' => 1]);

        $this->withToken($key)->get('/api/slow')->assertStatus(504)->assertJsonPath('error.code', 'timeout');
    }

    public function test_time_limits_of_the_database_and_php_give_the_same_error(): void
    {
        $request = Request::create('/api/v1/brands');
        $query = function (int $code): QueryException {
            $previous = new PDOException('Stopped');
            $previous->errorInfo = ['HY000', $code, 'Stopped'];

            return new QueryException('mysql', 'select 1', [], $previous);
        };
        $status = fn (Throwable $exception): int => (new ApiErrorRenderer)($exception, $request)->getStatusCode();

        $this->assertSame([504, 504, 500], array_map(fn (int $code): int => $status($query($code)), [3024, 1969, 1064]));
        $this->assertSame(504, $status(new FatalError('Maximum execution time of 1 second exceeded', 0, ['type' => E_ERROR, 'message' => '', 'file' => '', 'line' => 0])));
        $this->assertSame(500, $status(new FatalError('Allowed memory size exhausted', 0, ['type' => E_ERROR, 'message' => '', 'file' => '', 'line' => 0])));
    }

    /**
     * @param  array<string, int>  $changes
     */
    private function defaults(array $changes): void
    {
        $limits = app(ApiLimits::class);
        $limits->saveDefaults([...$limits->defaults(), ...$changes]);
    }

    private function newKey(?ApiClient $client = null): string
    {
        return app(ApiKeyService::class)->create($client ?? ApiClient::factory()->create());
    }

    private function model(string $key): ApiKey
    {
        return ApiKey::firstWhere('key_hash', ApiKey::hash($key));
    }

    private function brands(string $key): TestResponse
    {
        return $this->withToken($key)->get('/api/v1/brands');
    }
}
