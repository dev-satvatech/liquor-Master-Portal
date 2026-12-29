<?php

namespace App\Exceptions;

use App\Enums\ApiClientState;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * A refused API request. The code is part of the API contract, so websites can rely on it.
 */
class ApiException extends HttpException
{
    /**
     * @param  array<string, string>  $headers
     */
    public function __construct(int $status, public readonly string $errorCode, string $message, array $headers = [])
    {
        parent::__construct($status, $message, headers: $headers);
    }

    public static function invalidKey(): self
    {
        return new self(401, 'invalid_key', 'The API key is missing, wrong or cancelled.', ['WWW-Authenticate' => 'Bearer']);
    }

    public static function tooManyRequests(int $seconds): self
    {
        return new self(429, 'too_many_requests', 'Too many requests. Wait before trying again.', ['Retry-After' => (string) $seconds]);
    }

    /**
     * Not 401, because the key is correct and works again after it is resumed.
     */
    public static function keyPaused(): self
    {
        return new self(403, 'key_paused', 'This API key is paused.');
    }

    public static function noAccess(ApiClientState $state): self
    {
        return match ($state) {
            ApiClientState::Expired => new self(403, 'access_expired', 'Access for this website has expired.'),
            ApiClientState::Scheduled => new self(403, 'access_not_started', 'Access for this website has not started yet.'),
            default => new self(403, 'access_suspended', 'Access for this website is suspended.'),
        };
    }

    public static function invalidRequest(string $message): self
    {
        return new self(422, 'invalid_request', $message);
    }

    public static function notFound(): self
    {
        return new self(404, 'not_found', 'This record does not exist or is not published.');
    }
}
