<?php

namespace App\Http\Middleware;

use App\Enums\ApiLimit;
use App\Exceptions\ApiException;
use App\Models\ApiKey;
use App\Services\ApiLimits;
use Closure;
use Illuminate\Database\MySqlConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the limits of the API key. Runs after AuthenticateApiClient, so paused keys never get here.
 *
 * Every key has counters of its own, also when keys belong to the same website. They are kept in
 * CACHE_STORE and start again when their minute, hour or day is over. An interval starts with
 * the first request in it.
 */
class EnforceApiLimits
{
    public function __construct(private ApiLimits $limits) {}

    /**
     * @throws ApiException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->attributes->get(AuthenticateApiClient::KEY);
        $limits = $this->limits->for($key);
        $headers = $this->count($key, $limits);

        if ($this->payloadBytes($request) > $limits[ApiLimit::Payload->value] * 1024) {
            throw ApiException::payloadTooLarge($headers);
        }

        $response = $this->withTimeout($limits[ApiLimit::Timeout->value], fn (): Response => $next($request));
        $response->headers->add($headers);

        return $response;
    }

    /**
     * Counts first and checks afterwards, so requests at the same moment cannot pass the limit together.
     * A refused request is taken off again: a higher limit then works immediately.
     *
     * @param  array<string, int>  $limits
     * @return array<string, string> response headers
     *
     * @throws ApiException
     */
    private function count(ApiKey $key, array $limits): array
    {
        $counts = [];
        $wait = 0;

        foreach (ApiLimit::intervals() as $interval) {
            $counter = $this->counter($key, $interval);
            $counts[$interval->value] = RateLimiter::increment($counter, $interval->seconds());

            if ($counts[$interval->value] > $limits[$interval->value]) {
                $wait = max($wait, RateLimiter::availableIn($counter), 1);
            }
        }

        if ($wait > 0) {
            foreach (ApiLimit::intervals() as $interval) {
                RateLimiter::decrement($this->counter($key, $interval), $interval->seconds());
                $counts[$interval->value]--;
            }
        }

        $headers = [];

        foreach (ApiLimit::intervals() as $interval) {
            $limit = $limits[$interval->value];
            $headers["X-RateLimit-Limit{$interval->headerSuffix()}"] = (string) $limit;
            $headers["X-RateLimit-Remaining{$interval->headerSuffix()}"] = (string) max(0, $limit - $counts[$interval->value]);
        }

        if ($wait > 0) {
            throw ApiException::tooManyRequests($wait, [...$headers, 'X-RateLimit-Reset' => (string) (now()->getTimestamp() + $wait)]);
        }

        return $headers;
    }

    private function counter(ApiKey $key, ApiLimit $interval): string
    {
        return "api-key:{$key->id}:{$interval->value}";
    }

    /**
     * The header is checked too, because PHP keeps no raw text of an uploaded form.
     */
    private function payloadBytes(Request $request): int
    {
        return max((int) $request->headers->get('Content-Length'), strlen($request->getContent()));
    }

    /**
     * Stops a request that takes too long: MySQL stops a slow query, no new query starts after the time
     * is over, and PHP stops slow code. PHP on Linux does not count the time it waits, so it needs all three.
     *
     * @param  Closure(): Response  $handle
     */
    private function withTimeout(int $seconds, Closure $handle): Response
    {
        $connection = DB::connection();

        if ($connection instanceof MySqlConnection) {
            // Every request opens its own connection, so this does not reach the portal.
            $connection->statement($connection->isMaria()
                ? "SET SESSION max_statement_time = {$seconds}"
                : 'SET SESSION max_execution_time = '.$seconds * 1000);
        }

        $deadline = hrtime(true) + $seconds * 1_000_000_000;
        $connection->beforeExecuting(function () use (&$deadline): void {
            if ($deadline !== null && hrtime(true) > $deadline) {
                throw ApiException::timeout();
            }
        });

        $phpLimit = (int) ini_get('max_execution_time');
        set_time_limit($seconds);

        try {
            return $handle();
        } finally {
            // The request still has to be logged.
            $deadline = null;
            set_time_limit($phpLimit);
        }
    }
}
