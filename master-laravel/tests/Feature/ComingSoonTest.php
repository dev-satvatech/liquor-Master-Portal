<?php

namespace Tests\Feature;

use Tests\TestCase;

class ComingSoonTest extends TestCase
{
    public function test_home_page_shows_coming_soon_without_linking_to_the_portal(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('frontend.coming-soon')
            ->assertSee('Coming soon')
            ->assertSee(config('app.name'))
            ->assertDontSee(route('portal.login'));
    }
}
