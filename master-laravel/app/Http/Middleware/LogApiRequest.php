<?php

namespace App\Http\Middleware;

use App\Models\ApiRequestLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs every API request, also a refused one, after the response was sent. The only
 * exception is too many requests with a wrong key, see AuthenticateApiClient.
 */
class LogApiRequest
{
    /** Request attribute that keeps a request out of the log. */
    public const SKIP = 'api_log_skip';

    private const DURATION = 'api_duration_ms';

    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = hrtime(true);

        $response = $next($request);

        $request->attributes->set(
            self::DURATION,
            intdiv(hrtime(true) - $startedAt, 1_000_000),
        );

        return $response;
    }

    public function terminate(Request $request, Response $response): void
    {
        if ($request->attributes->get(self::SKIP)) {
            return;
        }

        // A log that cannot be written must not break the API. The error is reported.
        rescue(fn () => ApiRequestLog::record(
            $request,
            $response->getStatusCode(),
            $request->attributes->get(self::DURATION, 0),
            $request->attributes->get(AuthenticateApiClient::CLIENT),
            $request->attributes->get(AuthenticateApiClient::KEY),
        ));
    }
}
