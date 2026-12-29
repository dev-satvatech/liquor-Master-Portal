<?php

namespace App\Http\Middleware;

use App\Enums\ApiClientState;
use App\Exceptions\ApiException;
use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only a website with an active key and access today gets through.
 */
class AuthenticateApiClient
{
    /** Request attributes, also set for a refused website so that it is in the log. */
    public const CLIENT = 'api_client';

    public const KEY = 'api_key';

    /**
     * @throws ApiException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $key = $token === null || $token === '' ? null : ApiKey::with('client')->firstWhere('key_hash', ApiKey::hash($token));

        if ($key !== null) {
            $request->attributes->add([self::CLIENT => $key->client, self::KEY => $key]);
        }

        if ($key === null || $key->cancelled_at !== null) {
            throw ApiException::invalidKey();
        }

        if ($key->paused_at !== null) {
            throw ApiException::keyPaused();
        }

        $state = $key->client->state();

        if ($state !== ApiClientState::Active) {
            throw ApiException::noAccess($state);
        }

        $this->markAsUsed($key);

        return $next($request);
    }

    /**
     * At most once a minute, so busy websites do not cause a write on every request.
     */
    private function markAsUsed(ApiKey $key): void
    {
        if ($key->last_used_at === null || $key->last_used_at->lte(now()->subMinute())) {
            ApiKey::whereKey($key->id)->toBase()->update(['last_used_at' => now()]);
        }
    }
}
