<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PortalTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get('/portal/login')
            ->assertOk()
            ->assertSee('Sign in · '.config('app.name'))
            ->assertSee(asset(config('portal.logo')));

        $this->assertFileExists(public_path(config('portal.logo')));
    }

    public function test_guests_are_sent_from_the_dashboard_to_login(): void
    {
        $this->get('/portal')->assertRedirect('/portal/login');
    }

    public function test_signed_in_users_see_the_dashboard_and_skip_login(): void
    {
        $user = User::factory()->portal()->create(['name' => '<b>Dana</b> Reyes']);

        $this->actingAs($user)->get('/portal')
            ->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee('<b>Dana</b> Reyes')
            ->assertDontSee('<b>Dana</b> Reyes', false);

        $this->actingAs($user)->get('/portal/login')->assertRedirect('/portal');
    }

    public function test_menu_entry_becomes_a_link_when_its_route_exists(): void
    {
        // An entry of its own, so the test does not depend on which modules are built.
        config(['portal.navigation' => ['Test' => [['label' => 'Example', 'icon' => 'tag', 'route' => 'portal.example', 'active' => 'portal.example']]]]);
        $this->assertStringContainsString('Soon', Blade::render('<x-backend::sidebar />'));

        Route::get('/portal/example', fn () => '')->name('portal.example');
        Route::getRoutes()->refreshNameLookups();

        $html = Blade::render('<x-backend::sidebar />');
        $this->assertStringContainsString('href="'.url('/portal/example').'"', $html);
        $this->assertStringNotContainsString('Soon', $html);
    }

    public function test_previews_are_hidden_outside_the_local_environment(): void
    {
        $this->get('/portal/preview')->assertNotFound();
        $this->get('/portal/preview/dashboard')->assertNotFound();
    }

    public function test_previews_render_locally_without_signing_anyone_in(): void
    {
        $this->app['env'] = 'local';

        $this->get('/portal/preview/dashboard')->assertOk()->assertSee('Preview User');
        $this->get('/portal/preview?page=2')
            ->assertOk()
            ->assertSee('Showing 6–10 of 23')
            ->assertSee('Demo record 6')
            ->assertSee('This is how a validation message looks.')
            ->assertSee('aria-describedby="demo_slug-hint demo_slug-error"', false);

        $this->app['auth']->forgetGuards();
        $this->get('/portal')->assertRedirect('/portal/login');
    }
}
