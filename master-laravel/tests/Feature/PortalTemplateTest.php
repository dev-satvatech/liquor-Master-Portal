<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PortalTemplateTest extends TestCase
{
    public function test_login_page_renders_and_cannot_be_submitted_before_sign_in_exists(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Sign in · '.config('app.name'))
            ->assertSee(asset(config('portal.logo')))
            ->assertSee('Sign-in is not connected yet.');

        $this->assertFileExists(public_path(config('portal.logo')));
        $this->post('/admin/login')->assertMethodNotAllowed();
    }

    public function test_guests_are_sent_from_the_dashboard_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_signed_in_users_see_the_dashboard_and_skip_login(): void
    {
        $user = User::factory()->make(['id' => 1, 'name' => '<b>Dana</b> Reyes']);

        $this->actingAs($user)->get('/admin')
            ->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee('<b>Dana</b> Reyes')
            ->assertDontSee('<b>Dana</b> Reyes', false);

        $this->actingAs($user)->get('/admin/login')->assertRedirect('/admin');
    }

    public function test_menu_entry_becomes_a_link_when_its_route_exists(): void
    {
        $this->assertStringContainsString('Soon', Blade::render('<x-backend::sidebar />'));

        Route::get('/admin/brands', fn () => '')->name('portal.brands.index');
        Route::getRoutes()->refreshNameLookups();

        $this->assertStringContainsString('href="'.url('/admin/brands').'"', Blade::render('<x-backend::sidebar />'));
    }

    public function test_previews_are_hidden_outside_the_local_environment(): void
    {
        $this->get('/admin/preview')->assertNotFound();
        $this->get('/admin/preview/dashboard')->assertNotFound();
    }

    public function test_previews_render_locally_without_signing_anyone_in(): void
    {
        $this->app['env'] = 'local';

        $this->get('/admin/preview/dashboard')->assertOk()->assertSee('Preview User');
        $this->get('/admin/preview?page=2')
            ->assertOk()
            ->assertSee('Showing 6–10 of 23')
            ->assertSee('Demo record 6')
            ->assertSee('This is how a validation message looks.')
            ->assertSee('aria-describedby="demo_slug-hint demo_slug-error"', false);

        $this->app['auth']->forgetGuards();
        $this->get('/admin')->assertRedirect('/admin/login');
    }
}
