<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteRegistrationTest extends TestCase
{
    public function test_frontend_routes_use_the_web_middleware(): void
    {
        $route = Route::getRoutes()->getByName('frontend.home');

        $this->assertNotNull($route);
        $this->assertSame('/', $route->uri());
        $this->assertContains('web', $route->gatherMiddleware());
    }

    public function test_unknown_api_urls_return_json(): void
    {
        $this->get('/api/unknown')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }
}
