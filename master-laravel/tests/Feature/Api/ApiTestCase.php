<?php

namespace Tests\Feature\Api;

use App\Models\ApiClient;
use App\Services\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * Sends the following requests as a website with access.
     */
    protected function actingAsWebsite(?ApiClient $client = null): ApiClient
    {
        $client ??= ApiClient::factory()->create();
        $this->withToken(app(ApiKeyService::class)->create($client));

        return $client;
    }
}
