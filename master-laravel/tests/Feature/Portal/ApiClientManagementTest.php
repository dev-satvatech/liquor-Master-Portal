<?php

namespace Tests\Feature\Portal;

use App\Enums\ApiClientState;
use App\Enums\PortalRole;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\User;
use App\Services\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApiClientManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/portal/api-clients')->assertRedirect('/portal/login');
        $this->post('/portal/api-clients', $this->data())->assertRedirect('/portal/login');
        $this->assertDatabaseCount('api_clients', 0);
    }

    #[TestWith([PortalRole::Staff, false])]
    #[TestWith([PortalRole::Admin, true])]
    public function test_roles_without_the_permission_have_no_access(PortalRole $role, bool $removePermissions): void
    {
        $client = ApiClient::factory()->create();
        app(ApiKeyService::class)->create($client);
        $url = "/portal/api-clients/{$client->id}";
        $this->actingAs(User::factory()->portal($role)->create());

        if ($removePermissions) {
            Role::findByName($role->value)->syncPermissions([]);
        }

        $this->get('/portal')->assertOk()->assertDontSee('Client websites');
        $this->get('/portal/api-clients')->assertForbidden();
        $this->get('/portal/api-clients/create')->assertForbidden();
        $this->post('/portal/api-clients', $this->data())->assertForbidden();
        $this->get("{$url}/edit")->assertForbidden();
        $this->put($url, $this->data())->assertForbidden();
        $this->delete($url)->assertForbidden();
        $this->post("{$url}/keys", ['label' => 'Mobile App'])->assertForbidden();
        $this->post("{$url}/keys/".ApiKey::sole()->id.'/cancel')->assertForbidden();

        $this->assertDatabaseCount('api_clients', 1);
        $this->assertDatabaseHas('api_clients', ['name' => $client->name]);
        $this->assertDatabaseHas('api_keys', ['cancelled_at' => null]);
        $this->assertDatabaseCount('api_keys', 1);
    }

    public function test_admin_manages_websites_and_keys_but_cannot_delete_a_website(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::Admin)->create());

        $this->get('/portal')->assertSee(route('portal.api-clients.index'));
        $this->get('/portal/api-clients')->assertOk()->assertSee('Add website');
        $this->post('/portal/api-clients', $this->data())->assertSessionHasNoErrors();

        $client = ApiClient::sole();
        $url = "/portal/api-clients/{$client->id}";
        $this->assertSame(['2026-01-01', '2026-12-31'], [$client->starts_on->toDateString(), $client->ends_on->toDateString()]);
        $this->assertDatabaseHas('api_clients', $this->storedData());

        $this->get("{$url}/edit")->assertOk()->assertSee('Smith &amp; Sons', false)->assertSee('No API keys yet')->assertDontSee('Delete website');
        $this->put($url, $this->data(['name' => 'Renamed', 'status' => 'suspended']))->assertRedirect('/portal/api-clients');
        $this->assertDatabaseHas('api_clients', $this->storedData(['name' => 'Renamed', 'status' => 'suspended']));

        $this->post("{$url}/keys", ['label' => 'Mobile App'])->assertRedirect("{$url}/edit")->assertSessionHas('new_api_key');
        $this->post("{$url}/keys/".ApiKey::sole()->id.'/cancel')->assertRedirect("{$url}/edit");
        $this->assertNotNull(ApiKey::sole()->cancelled_at);

        $this->delete($url)->assertForbidden();
        $this->assertModelExists($client);
    }

    public function test_super_admin_can_delete_a_website_whose_key_was_used(): void
    {
        $this->actingAsSuperAdmin();
        $client = ApiClient::factory()->create();
        $other = ApiClient::factory()->create();
        app(ApiKeyService::class)->create($client);
        app(ApiKeyService::class)->create($other);
        $client->keys()->update(['last_used_at' => now()]);

        $this->get("/portal/api-clients/{$client->id}/edit")->assertSee('Delete website')->assertSee('Last API use');
        $this->delete("/portal/api-clients/{$client->id}")->assertRedirect('/portal/api-clients')->assertSessionHas('status');

        $this->assertModelMissing($client);
        $this->assertSame($other->id, ApiKey::sole()->api_client_id);
    }

    public function test_new_websites_start_today_and_end_in_a_year_in_the_portal_timezone(): void
    {
        $this->actingAsSuperAdmin();
        $this->travelTo('2028-03-01 03:00:00'); // Still February 29 in Chicago

        $this->get('/portal/api-clients/create')->assertOk()->assertSee('value="2028-02-29"', false)->assertSee('value="2029-02-28"', false);
    }

    public function test_data_is_validated(): void
    {
        $this->actingAsSuperAdmin();

        $this->post('/portal/api-clients', [])->assertSessionHasErrors(['name', 'website_url', 'starts_on', 'ends_on', 'status']);
        $this->post('/portal/api-clients', $this->data(['ends_on' => '2025-12-31']))->assertSessionHasErrors('ends_on');
        $this->post('/portal/api-clients', $this->data(['starts_on' => '01/02/2026']))->assertSessionHasErrors('starts_on');
        $this->post('/portal/api-clients', $this->data(['ends_on' => '2101-01-01']))->assertSessionHasErrors('ends_on');
        $this->post('/portal/api-clients', $this->data(['status' => 'expired']))->assertSessionHasErrors('status');
        $this->post('/portal/api-clients', $this->data(['contact_email' => 'x']))->assertSessionHasErrors('contact_email');
        $this->post('/portal/api-clients', $this->data(['notes' => str_repeat('a', 5001)]))->assertSessionHasErrors('notes');

        foreach (['www.example.com', 'javascript://example.com/%0Aalert(1)', 'https://example.com/'.str_repeat('a', 255)] as $website) {
            $this->post('/portal/api-clients', $this->data(['website_url' => $website]))->assertSessionHasErrors('website_url');
        }

        $this->assertDatabaseCount('api_clients', 0);

        $this->post('/portal/api-clients', $this->data(['ends_on' => '2026-01-01', 'contact_name' => '', 'contact_email' => '', 'notes' => '']))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('api_clients', 1);
    }

    public function test_access_covers_both_dates_in_the_portal_timezone(): void
    {
        $client = ApiClient::factory()->create(['starts_on' => '2026-06-10', 'ends_on' => '2026-06-20']);

        // Chicago is 5 hours behind UTC in June.
        $states = [
            '2026-06-10 04:59:59' => ApiClientState::Scheduled,
            '2026-06-10 05:00:00' => ApiClientState::Active,
            '2026-06-21 04:59:59' => ApiClientState::Active,
            '2026-06-21 05:00:00' => ApiClientState::Expired,
        ];

        foreach ($states as $time => $state) {
            $this->travelTo($time);
            $this->assertSame($state, $client->fresh()->state(), $time);
            $this->assertSame([$state], $this->matchingStates(), $time);
        }

        $this->travelTo('2026-06-15');
        $client->update(['status' => 'suspended']);
        $this->assertSame(ApiClientState::Suspended, $client->state());
        $this->assertSame([ApiClientState::Suspended], $this->matchingStates());

        config(['portal.timezone' => 'Asia/Tokyo']);
        $client->update(['status' => 'active']);
        $this->travelTo('2026-06-20 15:00:00');
        $this->assertSame(ApiClientState::Expired, $client->state());
    }

    public function test_a_key_is_shown_once_and_only_its_hash_is_stored(): void
    {
        $this->actingAsSuperAdmin();
        $url = '/portal/api-clients/'.ApiClient::factory()->create()->id;

        $response = $this->followingRedirects()->post("{$url}/keys", ['label' => 'Mobile App'])->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame(1, preg_match('/value="(lmp_[A-Za-z0-9]{48})"/', $response->getContent(), $match));

        $key = ApiKey::sole();
        $this->assertSame(hash('sha256', $match[1]), $key->key_hash);
        $this->assertSame(substr($match[1], 0, 10), $key->key_start);
        $this->assertStringNotContainsString($match[1], json_encode(DB::table('api_keys')->get()));
        $this->assertArrayNotHasKey('key_hash', $key->toArray());

        $this->get("{$url}/edit")->assertSee($key->key_start)->assertDontSee($match[1])->assertDontSee('Copy the new API key now');
    }

    public function test_the_key_is_not_readable_in_the_session(): void
    {
        $this->actingAsSuperAdmin();
        $client = ApiClient::factory()->create();

        $this->post("/portal/api-clients/{$client->id}/keys", ['label' => 'Mobile App']);

        $this->assertStringNotContainsString('lmp_', json_encode(session()->all()));
    }

    public function test_a_website_can_have_any_number_of_keys(): void
    {
        $this->actingAsSuperAdmin();
        $client = ApiClient::factory()->create();
        $url = "/portal/api-clients/{$client->id}";

        foreach (range(1, 26) as $number) {
            $this->post("{$url}/keys", ['label' => "Key {$number}"])->assertSessionHas('new_api_key')->assertSessionMissing('error');
        }
        $this->assertSame(26, $client->activeKeys()->count());

        $this->get("{$url}/edit"); // Uses up the flashed key
        $this->get("{$url}/edit")->assertSee('Create key')->assertSee('Key 26')->assertSee('Showing 1–25 of 26');
        $this->get("{$url}/edit?page=2")->assertSee('Showing 26–26 of 26');

        // After the only key of the last page is deleted, the page before it is shown, with the message.
        $this->from("{$url}/edit?page=2")->followingRedirects()->delete("{$url}/keys/".$client->keys()->min('id'))
            ->assertOk()->assertSee('was deleted.')->assertSee('Showing 1–25 of 25');
    }

    public function test_a_key_can_only_be_cancelled_under_its_own_website_and_once(): void
    {
        $this->actingAsSuperAdmin();
        [$client, $other] = ApiClient::factory()->count(2)->create();
        app(ApiKeyService::class)->create($client);
        $id = ApiKey::sole()->id;

        $this->post("/portal/api-clients/{$other->id}/keys/{$id}/cancel")->assertNotFound();
        $this->assertNull(ApiKey::sole()->cancelled_at);

        $this->travelTo('2026-06-01 12:00:00');
        $this->post("/portal/api-clients/{$client->id}/keys/{$id}/cancel")->assertRedirect();
        $this->travelTo('2026-06-02 12:00:00');
        $this->post("/portal/api-clients/{$client->id}/keys/{$id}/cancel")->assertRedirect();
        $this->assertSame('2026-06-01 12:00:00', ApiKey::sole()->cancelled_at->toDateTimeString());
    }

    public function test_list_is_sorted_searched_filtered_and_paginated(): void
    {
        $this->actingAsSuperAdmin();
        ApiClient::factory()->create(['name' => 'Zebra', 'contact_email' => 'zed@example.com']);
        ApiClient::factory()->expired()->create(['name' => 'Apple', 'website_url' => 'https://fruit.example.com']);
        ApiClient::factory()->suspended()->create(['name' => 'Mango']);
        ApiClient::factory()->scheduled()->create(['name' => 'Peach']);

        $this->get('/portal/api-clients')->assertSeeInOrder(['Apple', 'Mango', 'Peach', 'Zebra'])->assertSee('href="https://fruit.example.com"', false);
        $this->get('/portal/api-clients?q=fruit')->assertSee('Apple')->assertDontSee('Zebra');
        $this->get('/portal/api-clients?q=zed')->assertSee('Zebra')->assertDontSee('Apple');
        $this->get('/portal/api-clients?q=nothing')->assertSee('No client websites found');

        foreach (['active' => 'Zebra', 'expired' => 'Apple', 'suspended' => 'Mango', 'scheduled' => 'Peach'] as $status => $name) {
            $response = $this->get("/portal/api-clients?status={$status}")->assertSee($name);
            foreach (array_diff(['Zebra', 'Apple', 'Mango', 'Peach'], [$name]) as $hidden) {
                $response->assertDontSee($hidden);
            }
        }

        ApiClient::factory()->count(22)->create();
        $this->get('/portal/api-clients')->assertSee('Showing 1–25 of 26');
        $this->get('/portal/api-clients?page=2')->assertSee('Showing 26–26 of 26');
    }

    /**
     * @return list<ApiClientState>
     */
    private function matchingStates(): array
    {
        return array_values(array_filter(ApiClientState::cases(), fn (ApiClientState $state): bool => ApiClient::inState($state)->exists()));
    }

    private function actingAsSuperAdmin(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::SuperAdmin)->create());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides = []): array
    {
        return $this->storedData($overrides) + ['starts_on' => '2026-01-01', 'ends_on' => '2026-12-31'];
    }

    /**
     * Without the dates, which SQLite stores with a time.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function storedData(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Smith & Sons', 'website_url' => 'https://example.com', 'contact_name' => 'Sam Smith',
            'contact_email' => 'sam@example.com', 'notes' => 'Pays yearly', 'status' => 'active',
        ];
    }
}
