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
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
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
            ['put', $url], ['post', "{$url}/reveal"], ['post', "{$url}/pause"], ['post', "{$url}/resume"],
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

        $this->post("{$url}/keys", ['label' => ' Mobile App '])->assertSessionHas('status');
        $this->assertSame('Mobile App', ApiKey::sole()->label);
        $this->get("{$url}/edit")->assertSee('Mobile App')->assertSee(ApiKey::sole()->key_start.'••••••••');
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
        $this->get("/portal/api-clients/{$key->api_client_id}/edit")->assertSeeInOrder(['Key history', 'Resumed', $events[1]->user_name, 'Paused']);
    }

    public function test_a_cancelled_key_cannot_be_paused_or_resumed(): void
    {
        $this->signIn();
        $key = $this->key('Mobile App');
        app(ApiKeyService::class)->cancel($key);

        foreach (['pause', 'resume'] as $action) {
            $response = $this->postJson($this->url($key)."/{$action}")->assertConflict()->assertJsonPath('status', 'cancelled');
            $this->assertStringNotContainsString('data-key-form', $response->json('cells.actions'));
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
        $this->postJson("{$url}/reveal")->assertNotFound();
        $this->postJson("{$url}/resume")->assertNotFound();
        $this->assertSame(['Mobile App', null], [$key->fresh()->label, $key->fresh()->paused_at]);
    }

    public function test_the_full_key_is_only_in_the_answer_of_reveal(): void
    {
        $user = $this->signIn();
        $client = ApiClient::factory()->create();
        $full = app(ApiKeyService::class)->create($client, 'Mobile App');
        $key = $client->keys()->sole();

        foreach (["/portal/api-clients/{$client->id}/edit", '/portal/api-keys', "/portal/api-keys?q={$key->key_start}"] as $url) {
            $this->get($url)->assertOk()->assertSee($key->key_start.'••••••••')->assertDontSee($full)->assertDontSee($key->key_encrypted);
        }
        foreach ([$this->putJson($this->url($key), ['label' => 'Mobile']), $this->postJson($this->url($key).'/pause')] as $response) {
            $this->assertStringNotContainsString($full, $response->assertOk()->getContent());
        }
        $this->get($this->url($key).'/reveal')->assertStatus(405);

        // A paused key can be viewed too.
        $response = $this->postJson($this->url($key).'/reveal')->assertOk()->assertJsonPath('key', $full);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString($full, $response->json('history'));
        $this->assertDatabaseHas('api_key_events', ['api_key_id' => $key->id, 'user_email' => $user->email, 'action' => 'viewed']);
    }

    public function test_a_new_key_is_stored_encrypted_and_is_not_in_the_page_or_session(): void
    {
        $this->signIn();
        $client = ApiClient::factory()->create();

        $response = $this->followingRedirects()->post("/portal/api-clients/{$client->id}/keys", ['label' => 'Mobile App'])->assertOk()->assertSee('The key was created.');
        $key = $client->keys()->sole();
        $full = $key->fullKey();

        $this->assertMatchesRegularExpression('/^lmp_[A-Za-z0-9]{48}$/', $full);
        $this->assertSame([hash('sha256', $full), substr($full, 0, 10)], [$key->key_hash, $key->key_start]);
        foreach ([$response->getContent(), json_encode(session()->all()), json_encode(DB::table('api_keys')->get()), json_encode($key)] as $text) {
            $this->assertStringNotContainsString($full, $text);
        }
        $this->assertSame([], array_intersect(['key_hash', 'key_encrypted'], array_keys($key->toArray())));
    }

    public function test_a_key_that_is_not_stored_or_cannot_be_decrypted_gives_a_clear_answer(): void
    {
        $this->signIn();
        $client = ApiClient::factory()->create();
        $full = app(ApiKeyService::class)->create($client, 'Mobile App');
        $key = $client->keys()->sole();
        $url = $this->url($key).'/reveal';

        // Encrypted with another APP_KEY. API requests only need the hash.
        $key->update(['key_encrypted' => (new Encrypter(random_bytes(32), 'AES-256-CBC'))->encryptString($full)]);
        $this->assertStringContainsString('APP_KEY', $this->postJson($url)->assertConflict()->json('message'));
        $this->get("/portal/api-clients/{$client->id}/edit")->assertOk()->assertSee('Mobile App');
        $this->withToken($full)->get('/api/v1/brands')->assertOk();

        // The encrypted text of another key
        $key->update(['key_encrypted' => Crypt::encryptString('lmp_other')]);
        $this->postJson($url)->assertConflict();

        // From before keys were stored
        $key->update(['key_encrypted' => null]);
        $this->assertStringContainsString('not stored', $this->postJson($url)->assertConflict()->json('message'));
        $this->get("/portal/api-clients/{$client->id}/edit")->assertSee('Older key, cannot be shown')->assertDontSee('Show key');
        $this->withToken($full)->get('/api/v1/brands')->assertOk();
        $this->assertDatabaseCount('api_key_events', 0);
    }

    public function test_the_encrypted_copy_is_removed_when_a_key_is_cancelled(): void
    {
        $this->signIn();
        $key = $this->key('Mobile App');
        $this->post($this->url($key).'/cancel')->assertRedirect();

        $this->assertNull($key->fresh()->key_encrypted);
        $this->postJson($this->url($key).'/reveal')->assertConflict();
    }

    public function test_viewing_keys_has_its_own_limit(): void
    {
        $this->signIn();
        $url = $this->url($this->key('Mobile App')).'/reveal';

        foreach (range(1, 30) as $ignored) {
            $this->postJson($url)->assertOk();
        }
        $this->postJson($url)->assertTooManyRequests();
        $this->put('/portal/profile/password', [])->assertSessionHasErrors();
    }

    public function test_only_a_super_admin_deletes_a_key_and_the_history_keeps_it(): void
    {
        $key = $this->key('Mobile App');
        $other = $this->key('Other');
        $edit = "/portal/api-clients/{$key->api_client_id}/edit";

        $this->signIn();
        $this->postJson($this->url($key).'/pause')->assertOk();
        $this->get($edit)->assertSee('Cancel key')->assertDontSee('Delete key');
        $this->delete($this->url($key))->assertForbidden();
        $this->assertModelExists($key);

        $user = $this->signIn(PortalRole::SuperAdmin);
        $this->get($edit)->assertSee('Delete key');
        $this->delete("/portal/api-clients/{$other->api_client_id}/keys/{$key->id}")->assertNotFound();
        $this->from('/portal/api-keys?status=paused')->delete($this->url($key))
            ->assertRedirect('/portal/api-keys?status=paused')->assertSessionHas('status', "The key {$key->key_start}… was deleted.");

        $this->assertModelMissing($key);
        $this->assertModelExists($other);
        $this->assertDatabaseHas('api_key_events', [
            'api_client_id' => $key->api_client_id, 'api_key_id' => null, 'key_label' => 'Mobile App', 'key_start' => $key->key_start,
            'user_email' => $user->email, 'action' => 'deleted',
        ]);
        $this->get($edit)->assertSeeInOrder(['Key history', 'Mobile App', 'Deleted', $user->email, 'Mobile App', 'Paused']);
        $this->delete($this->url($key))->assertNotFound();
        $this->assertDatabaseCount('api_key_events', 2);
    }

    public function test_a_cancelled_key_can_be_deleted_and_a_paused_key_cancelled(): void
    {
        $user = $this->signIn(PortalRole::SuperAdmin);
        $key = $this->key('Old');
        app(ApiKeyService::class)->change($key, ApiKeyAction::Paused, $user);

        $this->post($this->url($key).'/cancel')->assertRedirect();
        $this->assertSame(ApiKeyStatus::Cancelled, $key->fresh()->status());
        $this->delete($this->url($key))->assertRedirect();
        $this->assertModelMissing($key);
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
