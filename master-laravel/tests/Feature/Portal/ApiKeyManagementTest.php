<?php

namespace Tests\Feature\Portal;

use App\Enums\ApiKeyAction;
use App\Enums\ApiKeyStatus;
use App\Enums\PortalRole;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\ApiKeyEvent;
use App\Models\User;
use App\Services\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiKeyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_staff_have_no_access(): void
    {
        $key = $this->key('Mobile App');
        $url = $this->url($key);
        $requests = [
            ['get', '/portal/api-keys'], ['get', '/portal/api-keys/suggestions'],
            ['put', $url], ['post', "{$url}/pause"], ['post', "{$url}/resume"],
        ];

        foreach ($requests as [$method, $address]) {
            $this->json($method, $address, ['label' => 'Changed'])->assertUnauthorized();
        }

        $this->signIn(PortalRole::Staff);
        $this->get('/portal')->assertDontSee(route('portal.api-keys.index'));

        foreach ($requests as [$method, $address]) {
            $this->json($method, $address, ['label' => 'Changed'])->assertForbidden();
        }

        $this->assertSame(['Mobile App', ApiKeyStatus::Active], [$key->fresh()->label, $key->fresh()->status()]);
        $this->assertDatabaseCount('api_key_events', 0);
    }

    public function test_a_new_key_needs_a_label(): void
    {
        $this->signIn();
        $url = '/portal/api-clients/'.ApiClient::factory()->create()->id;

        foreach (['', '   ', str_repeat('a', 101), ['x']] as $label) {
            $this->post("{$url}/keys", ['label' => $label])->assertSessionHasErrors('label');
        }
        $this->assertDatabaseCount('api_keys', 0);

        $this->post("{$url}/keys", ['label' => ' Mobile App '])->assertSessionHas('new_api_key');
        $this->assertSame('Mobile App', ApiKey::sole()->label);
        $this->get("{$url}/edit")->assertSee('Mobile App')->assertSee(ApiKey::sole()->key_start.'…');
    }

    public function test_a_label_can_be_changed_and_the_key_stays_the_same(): void
    {
        $this->signIn();
        $key = $this->key(null);
        $hash = $key->key_hash;
        $this->get('/portal/api-keys')->assertOk()->assertSee('No label');

        $response = $this->putJson($this->url($key), ['label' => '<b>Third-Party API</b>'])->assertOk()->assertJsonPath('message', 'The label was saved.');
        $this->assertStringContainsString('&lt;b&gt;Third-Party API&lt;/b&gt;', $response->json('cells.label'));
        $this->assertStringNotContainsString('<b>', $response->json('cells.label'));
        $this->assertStringNotContainsString($hash, $response->getContent());
        $this->assertSame([$hash, '<b>Third-Party API</b>'], [$key->fresh()->key_hash, $key->fresh()->label]);

        $this->putJson($this->url($key), ['label' => ''])->assertUnprocessable()->assertJsonValidationErrors('label');
        $this->assertSame('<b>Third-Party API</b>', $key->fresh()->label);
    }

    public function test_a_key_is_paused_and_resumed_and_each_change_is_recorded(): void
    {
        $user = $this->signIn();
        $key = $this->key('Mobile App');
        $before = $key->only(['label', 'key_start', 'key_hash']);

        $this->travelTo('2026-12-29 09:26:02');
        $response = $this->postJson($this->url($key).'/pause')->assertOk()->assertJsonPath('status', 'paused');
        $this->assertStringContainsString('Paused', $response->json('cells.status'));
        $this->assertStringContainsString('Resume key', $response->json('cells.actions'));
        $this->assertStringContainsString($user->email, $response->json('history'));
        $this->assertStringContainsString('3:26:02 AM CST', $response->json('history'));
        $this->assertSame('2026-12-29 09:26:02', $key->fresh()->paused_at->toDateTimeString());

        // A second click, or a second administrator, changes nothing.
        $this->travelTo('2026-12-29 10:00:00');
        $this->postJson($this->url($key).'/pause')->assertOk()->assertJsonPath('status', 'paused');
        $this->assertSame('2026-12-29 09:26:02', $key->fresh()->paused_at->toDateTimeString());
        $this->assertDatabaseCount('api_key_events', 1);

        $response = $this->postJson($this->url($key).'/resume')->assertOk()->assertJsonPath('status', 'active');
        $this->assertStringContainsString('Pause key', $response->json('cells.actions'));
        $this->assertNull($key->fresh()->paused_at);
        $this->assertSame($before, $key->fresh()->only(['label', 'key_start', 'key_hash']));

        $events = ApiKeyEvent::orderBy('id')->get();
        $this->assertSame([ApiKeyAction::Paused, ApiKeyAction::Resumed], $events->pluck('action')->all());
        $this->assertSame([$key->id, $user->id, $user->name, $user->email], array_values($events[1]->only(['api_key_id', 'user_id', 'user_name', 'user_email'])));
        $this->assertSame('2026-12-29 10:00:00', $events[1]->created_at->toDateTimeString());

        $user->update(['name' => 'Renamed']);
        $this->get("/portal/api-clients/{$key->api_client_id}/edit")->assertSeeInOrder(['Pause and resume history', 'Resumed', $events[1]->user_name, 'Paused']);
    }

    public function test_a_cancelled_key_cannot_be_paused_or_resumed(): void
    {
        $this->signIn();
        $key = $this->key('Mobile App');
        app(ApiKeyService::class)->cancel($key);

        foreach (['pause', 'resume'] as $action) {
            $response = $this->postJson($this->url($key)."/{$action}")->assertConflict()->assertJsonPath('status', 'cancelled');
            $this->assertStringNotContainsString('<form', $response->json('cells.actions'));
        }
        $this->assertNull($key->fresh()->paused_at);
        $this->assertDatabaseCount('api_key_events', 0);
    }

    public function test_a_key_is_only_changed_under_its_own_website(): void
    {
        $this->signIn();
        $key = $this->key('Mobile App');
        $url = '/portal/api-clients/'.ApiClient::factory()->create()->id."/keys/{$key->id}";

        $this->putJson($url, ['label' => 'Changed'])->assertNotFound();
        $this->postJson("{$url}/pause")->assertNotFound();
        $this->postJson("{$url}/resume")->assertNotFound();
        $this->assertSame(['Mobile App', null], [$key->fresh()->label, $key->fresh()->paused_at]);
    }

    public function test_a_paused_key_counts_toward_the_limit_and_can_be_cancelled(): void
    {
        $this->signIn();
        $key = $this->key('Old');
        $url = "/portal/api-clients/{$key->api_client_id}/keys";
        $this->post($url, ['label' => 'New'])->assertSessionHas('new_api_key');
        $this->postJson($this->url($key).'/pause')->assertOk();

        $this->post($url, ['label' => 'Third'])->assertSessionHas('error')->assertSessionMissing('new_api_key');

        $this->delete($this->url($key))->assertRedirect();
        $this->assertSame(ApiKeyStatus::Cancelled, $key->fresh()->status());
        $this->post($url, ['label' => 'Third'])->assertSessionHas('new_api_key');
    }

    public function test_keys_of_all_websites_are_searched_and_filtered(): void
    {
        $this->signIn();
        $active = $this->key('Website Integration', 'Corner Store');
        $paused = $this->key('Mobile App', 'Hilltop Wines');
        $cancelled = $this->key('Development', 'Lakeside Liquor');
        app(ApiKeyService::class)->change($paused, ApiKeyAction::Paused, User::first());
        app(ApiKeyService::class)->change($cancelled, ApiKeyAction::Paused, User::first());
        app(ApiKeyService::class)->cancel($cancelled);

        foreach ([
            '' => [$cancelled, $active, $paused],
            '?q=mobile' => [$paused],
            '?q=corner' => [$active],
            "?q={$active->key_start}" => [$active],
            '?status=active' => [$active],
            '?status=paused' => [$paused],
            '?status=cancelled' => [$cancelled],
            '?q=mobile&status=active' => [],
        ] as $query => $keys) {
            $found = $this->get("/portal/api-keys{$query}")->assertOk()->viewData('keys')->pluck('id');
            $this->assertEqualsCanonicalizing(collect($keys)->pluck('id')->all(), $found->all(), $query);
        }

        foreach (ApiKeyStatus::cases() as $status) {
            $this->assertSame($status, ApiKey::inStatus($status)->sole()->status());
        }

        // A paused key does not work, so its website has no active key.
        $this->get('/portal/api-clients?keys=yes')->assertSee('Corner Store')->assertDontSee('Hilltop Wines');
        $this->get('/portal/api-clients?keys=no')->assertSee('Hilltop Wines')->assertDontSee('Corner Store');
    }

    public function test_suggestions_list_each_label_once(): void
    {
        $this->signIn();
        $this->key('Mobile App');
        $this->key('Mobile App');
        $this->key('Mobile test');
        $this->key(null, 'Mobile Store');

        $this->getJson('/portal/api-keys/suggestions?q=mobile')->assertExactJson(['suggestions' => [
            ['text' => 'Mobile App', 'detail' => '2 keys'],
            ['text' => 'Mobile test', 'detail' => '1 key'],
        ]]);
        $this->getJson('/portal/api-keys/suggestions?q=')->assertExactJson(['suggestions' => []]);
    }

    private function signIn(PortalRole $role = PortalRole::Admin): User
    {
        $this->actingAs($user = User::factory()->portal($role)->create());

        return $user;
    }

    private function key(?string $label, string $website = 'Smith & Sons'): ApiKey
    {
        $client = ApiClient::factory()->create(['name' => $website]);
        app(ApiKeyService::class)->create($client, $label);

        return $client->keys()->sole();
    }

    private function url(ApiKey $key): string
    {
        return "/portal/api-clients/{$key->api_client_id}/keys/{$key->id}";
    }
}
