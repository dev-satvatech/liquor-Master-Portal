<?php

namespace App\Enums;

use App\Models\ApiRequestLog;
use Illuminate\Database\Eloquent\Builder;

/**
 * What came of an API request. Never stored: it follows from the HTTP status.
 * The values are the error codes of KNOWLEDGE_BASE.md section 12.5; NoAccess covers its three access codes.
 */
enum ApiRequestResult: string
{
    case Successful = 'successful';
    case InvalidKey = 'invalid_key';
    case NoAccess = 'no_access';
    case NotFound = 'not_found';
    case InvalidRequest = 'invalid_request';
    case TooManyRequests = 'too_many_requests';
    case ServerError = 'server_error';

    /** Statuses with a result of their own. Any other 4xx is an invalid request. */
    private const OWN_STATUS = [401, 403, 404, 429];

    public static function fromStatus(int $status): self
    {
        return match (true) {
            $status < 400 => self::Successful,
            $status === 401 => self::InvalidKey,
            $status === 403 => self::NoAccess,
            $status === 404 => self::NotFound,
            $status === 429 => self::TooManyRequests,
            $status < 500 => self::InvalidRequest,
            default => self::ServerError,
        };
    }

    /**
     * Must give the same answer as fromStatus().
     *
     * @param  Builder<ApiRequestLog>  $query
     */
    public function filter(Builder $query): void
    {
        match ($this) {
            self::Successful => $query->where('status', '<', 400),
            self::InvalidKey => $query->where('status', 401),
            self::NoAccess => $query->where('status', 403),
            self::NotFound => $query->where('status', 404),
            self::TooManyRequests => $query->where('status', 429),
            self::InvalidRequest => $query->whereBetween('status', [400, 499])->whereNotIn('status', self::OWN_STATUS),
            self::ServerError => $query->where('status', '>=', 500),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Successful => 'Successful',
            self::InvalidKey => 'Key refused',
            self::NoAccess => 'No access',
            self::NotFound => 'Not found',
            self::InvalidRequest => 'Invalid request',
            self::TooManyRequests => 'Too many requests',
            self::ServerError => 'Server error',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Successful => 'success',
            self::NotFound, self::InvalidRequest => 'neutral',
            self::TooManyRequests => 'warning',
            self::InvalidKey, self::NoAccess, self::ServerError => 'danger',
        };
    }

    /**
     * Choices for a select.
     *
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(fn (self $result): string => $result->label(), self::cases()),
        );
    }
}
