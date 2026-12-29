<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\ErrorHandler\Error\FatalError;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Gives every API error the same form. Details of an unexpected error are only in the application log.
 */
class ApiErrorRenderer
{
    /** The errors for a query that took too long: MySQL and MariaDB. */
    private const QUERY_TIMEOUTS = [3024, 1969];

    public function __invoke(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api', 'api/*') || $exception instanceof HttpResponseException) {
            return null;
        }

        $error = match (true) {
            $exception instanceof ApiException => $exception,
            $exception instanceof ValidationException => ApiException::invalidRequest($exception->validator->errors()->first()),
            $this->isTimeout($exception) => ApiException::timeout(),
            $exception instanceof HttpExceptionInterface => $this->fromStatus($exception),
            default => $this->serverError(),
        };

        return new JsonResponse(
            ['error' => ['code' => $error->errorCode, 'message' => $error->getMessage()]],
            $error->getStatusCode(),
            $error->getHeaders(),
        );
    }

    /**
     * Stopped by a limit that EnforceApiLimits sets in the database or in PHP.
     */
    private function isTimeout(Throwable $exception): bool
    {
        return match (true) {
            $exception instanceof QueryException => in_array($exception->errorInfo[1] ?? null, self::QUERY_TIMEOUTS, true),
            $exception instanceof FatalError => str_starts_with($exception->getMessage(), 'Maximum execution time'),
            default => false,
        };
    }

    private function fromStatus(HttpExceptionInterface $exception): ApiException
    {
        $status = $exception->getStatusCode();
        $headers = $exception->getHeaders();

        return match (true) {
            $status === 404 => new ApiException(404, 'not_found', 'This address does not exist.', $headers),
            $status === 413 => ApiException::payloadTooLarge($headers),
            $status === 429 => new ApiException(429, 'too_many_requests', 'Too many requests. Wait before trying again.', $headers),
            $status < 500 => new ApiException($status, 'invalid_request', 'This request cannot be handled.', $headers),
            default => $this->serverError($status, $headers),
        };
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function serverError(int $status = 500, array $headers = []): ApiException
    {
        return new ApiException($status, 'server_error', 'Something went wrong on our side. Try again later.', $headers);
    }
}
