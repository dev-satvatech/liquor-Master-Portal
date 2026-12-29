<?php

use App\Exceptions\ApiErrorRenderer;
use App\Http\Middleware\AuthenticateApiClient;
use App\Http\Middleware\EnforceApiLimits;
use App\Http\Middleware\LogApiRequest;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/portal.php',
            __DIR__.'/../routes/frontend.php',
        ],
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('portal.login'));
        $middleware->redirectUsersTo(fn () => route('portal.dashboard'));

        // Every response, also error pages.
        $middleware->append(SecurityHeaders::class);

        // In this order: refused requests are logged too, and the limits belong to the key.
        $middleware->group('api', [LogApiRequest::class, AuthenticateApiClient::class, EnforceApiLimits::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(new ApiErrorRenderer);
    })->create();
