<?php

namespace Tests\Feature\Portal;

use App\Enums\PortalRole;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\Option;
use App\Models\User;
use App\Services\ApiKeyService;
use App\Services\ApiLimits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiLimitsSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const LIMITS = [
        'requests_per_minute' => 60, 'requests_per_hour' => 1000, 'requests_per_day' => 10000,
        'timeout_seconds' => 20, 'max_payload_kb' => 512,
    ];

    private const EMPTY = [
        'requests_per_minute' => '', 'requests_per_hour' => '', 'requests_per_day' => '',
        'timeout_seconds' => '', 'max_payload_kb' => '',
    ];

    public function test_guests_and_staff_change_nothing(): void
    {
        $url = $this->url($key = $this->key());

        $this->putJson('/portal/settings/api-limits', self::LIMITS)->assertUnauthorized();
        $this->putJson($url, self::LIMITS)->assertUnauthorized();
        $this->signIn(PortalRole::Staff);
        $this->putJson('/portal/settings/api-limits', self::LIMITS)->assertForbidden();
        $this->putJson($url, self::LIMITS)->assertForbidden();

        $this->assertDatabaseCount('options', 0);
        $this->assertSame([], $key->fresh()->customLimits());
    }

    public function test_the_defaults_are_saved_in_the_options_table(): void
    {
        $this->signIn();
        $this->get('/portal/settings')->assertOk()->assertSee('API Rules &amp; Limits', false)->assertSee('value="172800"', false);

        $this->putJson('/portal/settings/api-limits', self::LIMITS)->assertOk()->assertJsonPath('message', 'The default API limits were saved.');

        $this->assertSame(self::LIMITS, app(ApiLimits::class)->defaults());
        $this->assertSame('60', Option::firstWhere('option_key', 'api_requests_per_minute')->option_value);
        $this->get('/portal/settings')->assertSee('value="10000"', false);
        $this->put('/portal/settings/api-limits', self::LIMITS)->assertRedirect('/portal/settings');
    }

    public function test_wrong_limits_are_refused(): void
    {
        $this->signIn();
        $url = $this->url($key = $this->key());

        foreach (['0', '-1', '1.5', 'abc', '100001'] as $value) {
            $this->putJson('/portal/settings/api-limits', ['requests_per_minute' => $value] + self::LIMITS)->assertJsonValidationErrorFor('requests_per_minute');
            $this->putJson($url, ['requests_per_minute' => $value] + self::EMPTY)->assertJsonValidationErrorFor('requests_per_minute');
        }
        $this->putJson('/portal/settings/api-limits', self::EMPTY)->assertJsonValidationErrors(array_keys(self::LIMITS));
        $this->putJson($url, [])->assertJsonValidationErrors(array_keys(self::LIMITS));

        $this->assertDatabaseCount('options', 0);
        $this->assertSame([], $key->fresh()->customLimits());
    }

    public function test_a_key_gets_custom_limits_and_goes_back_to_the_defaults(): void
    {
        $this->signIn();
        $key = $this->key();
        $other = $this->key($key->client);
        $page = "/portal/api-clients/{$key->api_client_id}/edit";
        $this->get($page)->assertOk()->assertSee('Default limits')->assertDontSee('Custom limits');

        $response = $this->putJson($this->url($key), ['requests_per_minute' => '300'] + self::EMPTY)->assertOk();
        $this->assertStringContainsString('Custom limits', $response->json('cells.limits'));
        $this->assertStringContainsString('300 / minute', $response->json('cells.limits'));
        $this->assertStringContainsString('7,200 / hour', $response->json('cells.limits'));
        $this->assertSame(['requests_per_minute' => 300], $key->fresh()->customLimits());
        $this->assertSame([], $other->fresh()->customLimits());

        foreach ([$page, '/portal/api-keys'] as $address) {
            $this->get($address)->assertSee('Custom limits')->assertSee('Default limits');
        }

        $response = $this->putJson($this->url($key), self::EMPTY)->assertOk()->assertJsonPath('message', 'The key uses the default limits.');
        $this->assertStringContainsString('Default limits', $response->json('cells.limits'));
        $this->assertSame([], $key->fresh()->customLimits());
    }

    public function test_a_key_is_only_found_under_its_own_website(): void
    {
        $this->signIn();
        $key = $this->key();
        $other = ApiClient::factory()->create();

        $this->putJson("/portal/api-clients/{$other->id}/keys/{$key->id}/limits", self::LIMITS)->assertNotFound();
        $this->assertSame([], $key->fresh()->customLimits());
    }

    private function signIn(PortalRole $role = PortalRole::Admin): void
    {
        $this->actingAs(User::factory()->portal($role)->create());
    }

    private function key(?ApiClient $client = null): ApiKey
    {
        return ApiKey::firstWhere('key_hash', ApiKey::hash(app(ApiKeyService::class)->create($client ?? ApiClient::factory()->create(), 'Mobile App')));
    }

    private function url(ApiKey $key): string
    {
        return "/portal/api-clients/{$key->api_client_id}/keys/{$key->id}/limits";
    }
}
