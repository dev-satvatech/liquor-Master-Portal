<?php

namespace Tests\Feature\Portal;

use App\Enums\PortalRole;
use App\Models\User;
use App\Services\Catalog\CatalogCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/portal/settings')->assertRedirect('/portal/login');
        $this->put('/portal/settings', ['cache_enabled' => '1'])->assertRedirect('/portal/login');
        $this->delete('/portal/settings/cache')->assertRedirect('/portal/login');
        $this->assertFalse(app(CatalogCache::class)->isEnabled());
    }

    #[TestWith([PortalRole::Staff, false])]
    #[TestWith([PortalRole::Admin, true])]
    public function test_roles_without_the_permission_have_no_access(PortalRole $role, bool $removePermissions): void
    {
        $this->signIn($role);

        if ($removePermissions) {
            Role::findByName($role->value)->syncPermissions([]);
        }

        $this->get('/portal')->assertOk()->assertDontSee('Settings');
        $this->get('/portal/settings')->assertForbidden();
        $this->put('/portal/settings', ['cache_enabled' => '1'])->assertForbidden();
        $this->delete('/portal/settings/cache')->assertForbidden();
        $this->assertFalse(app(CatalogCache::class)->isEnabled());
    }

    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::SuperAdmin])]
    public function test_the_cache_is_turned_on_and_off(PortalRole $role): void
    {
        $this->signIn($role);
        $this->get('/portal')->assertSee(route('portal.settings.edit'));
        $this->get('/portal/settings')->assertOk()->assertSee('Clear cache')->assertSee('The cache is off now');

        $this->put('/portal/settings', ['cache_enabled' => '1'])->assertRedirect('/portal/settings');
        $this->assertTrue(app(CatalogCache::class)->isEnabled());
        $this->get('/portal/settings')->assertSee('The settings were saved.')->assertSee('Clear cache')->assertDontSee('The cache is off now');

        $this->put('/portal/settings', ['cache_enabled' => '0'])->assertRedirect('/portal/settings');
        $this->assertFalse(app(CatalogCache::class)->isEnabled());
    }

    public function test_a_wrong_value_changes_nothing(): void
    {
        $this->signIn();
        app(CatalogCache::class)->setEnabled(true);

        $this->put('/portal/settings', ['cache_enabled' => 'maybe'])->assertSessionHasErrors('cache_enabled');
        $this->put('/portal/settings')->assertSessionHasErrors('cache_enabled');
        $this->assertTrue(app(CatalogCache::class)->isEnabled());
    }

    public function test_the_cache_can_be_cleared(): void
    {
        $this->signIn();
        $cache = app(CatalogCache::class);
        $cache->setEnabled(true);
        $cache->remember(['key'], fn (): string => 'old');
        $this->assertSame('old', $cache->remember(['key'], fn (): string => 'new'));

        $this->delete('/portal/settings/cache')->assertRedirect('/portal/settings')->assertSessionHas('status', 'The cache was cleared.');

        $this->assertTrue($cache->isEnabled());
        $this->assertSame('new', $cache->remember(['key'], fn (): string => 'new'));
    }

    public function test_clearing_the_cache_while_it_is_off_does_not_turn_it_on(): void
    {
        $this->signIn();

        $this->delete('/portal/settings/cache')->assertRedirect('/portal/settings')->assertSessionHas('status', 'The cache was cleared.');

        $this->assertFalse(app(CatalogCache::class)->isEnabled());
    }

    private function signIn(PortalRole $role = PortalRole::Admin): void
    {
        $this->actingAs(User::factory()->portal($role)->create());
    }
}
