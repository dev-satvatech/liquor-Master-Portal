<?php

namespace Tests\Feature\Portal;

use App\Enums\PortalRole;
use App\Models\Brand;
use App\Models\ProductFamily;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BrandManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/portal/brands')->assertRedirect('/portal/login');
        $this->post('/portal/brands', $this->data())->assertRedirect('/portal/login');
        $this->assertDatabaseCount('brands', 0);
    }

    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::Staff])]
    public function test_roles_without_catalog_permissions_have_no_access(PortalRole $role): void
    {
        $brand = Brand::factory()->create();
        $this->actingAs(User::factory()->portal($role)->create());
        Role::findByName($role->value)->syncPermissions([]);

        $this->get('/portal')->assertDontSee(route('portal.brands.index'));
        $this->get('/portal/brands')->assertForbidden();
        $this->assertChangesAreForbidden($brand);
    }

    public function test_staff_can_view_but_not_change(): void
    {
        $brand = Brand::factory()->create();
        $this->actingAs(User::factory()->portal()->create());

        $this->get('/portal')->assertSee(route('portal.brands.index'));
        $this->get('/portal/brands')->assertOk()
            ->assertSee($brand->brand_name)
            ->assertDontSee('Add brand')
            ->assertDontSee(route('portal.brands.edit', $brand));
        $this->assertChangesAreForbidden($brand);
    }

    public function test_admin_can_do_every_action(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::Admin)->create());

        $this->get('/portal/brands')->assertOk()->assertSee('Add brand');
        $this->get('/portal/brands/create')->assertOk();
        $this->post('/portal/brands', $this->data())->assertRedirect('/portal/brands');
        $this->assertDatabaseHas('brands', $this->data());

        $url = '/portal/brands/'.Brand::sole()->brand_id;
        $this->get("{$url}/edit")->assertOk()->assertSee('Smith &amp; Sons', false);
        $this->put($url, $this->data(['brand_name' => 'Renamed']))->assertRedirect('/portal/brands');
        $this->assertDatabaseHas('brands', $this->data(['brand_name' => 'Renamed']));
        $this->delete($url)->assertRedirect('/portal/brands');
        $this->assertDatabaseCount('brands', 0);
    }

    public function test_an_empty_slug_is_made_from_the_name_or_kept(): void
    {
        $this->actingAsSuperAdmin();
        $this->post('/portal/brands', $this->data(['brand_slug' => '']))->assertSessionHasNoErrors();

        $brand = Brand::sole();
        $this->assertSame('smith-and-sons', $brand->brand_slug);

        $this->put("/portal/brands/{$brand->brand_id}", $this->data(['brand_name' => 'Renamed', 'brand_slug' => '', 'brand_is_active' => 0]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('brands', ['brand_name' => 'Renamed', 'brand_slug' => 'smith-and-sons', 'brand_is_active' => 0]);
    }

    public function test_optional_fields_can_be_emptied_and_the_logo_column_is_not_changed(): void
    {
        $this->actingAsSuperAdmin();
        $brand = Brand::factory()->create(['brand_logo_img' => 'old-logo.png', 'brand_since' => 1900]);
        $empty = array_fill_keys(['brand_since', 'brand_website', 'brand_short_description', 'brand_description', 'brand_license'], '');

        $this->put("/portal/brands/{$brand->brand_id}", $this->data($empty + ['brand_logo_img' => 'forged.png']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('brands', array_fill_keys(array_keys($empty), null) + ['brand_logo_img' => 'old-logo.png']);
    }

    public function test_brand_data_is_validated(): void
    {
        $this->actingAsSuperAdmin();
        Brand::factory()->create(['brand_slug' => 'corona']);
        $long = str_repeat('a', 10001);

        $this->post('/portal/brands', [
            'brand_name' => '', 'brand_slug' => 'Not a slug', 'brand_since' => 'x', 'brand_website' => 'x',
            'brand_short_description' => str_repeat('a', 501), 'brand_description' => $long, 'brand_license' => $long, 'brand_is_active' => 'x',
        ])->assertSessionHasErrors(array_keys($this->data()));
        $this->post('/portal/brands', $this->data(['brand_slug' => 'corona']))->assertSessionHasErrors('brand_slug');
        $this->post('/portal/brands', $this->data(['brand_name' => 'Corona', 'brand_slug' => '']))->assertSessionHasErrors('brand_slug');
        $this->post('/portal/brands', $this->data(['brand_name' => ['x'], 'brand_slug' => ['x']]))->assertSessionHasErrors(['brand_name', 'brand_slug']);

        foreach ([999, now()->year + 1] as $year) {
            $this->post('/portal/brands', $this->data(['brand_since' => $year]))->assertSessionHasErrors('brand_since');
        }
        foreach (['www.example.com', 'javascript://example.com/%0Aalert(1)', 'ftp://example.com', 'https://example.com/'.str_repeat('a', 255)] as $website) {
            $this->post('/portal/brands', $this->data(['brand_website' => $website]))->assertSessionHasErrors('brand_website');
        }

        $this->assertDatabaseCount('brands', 1);
    }

    public function test_a_brand_in_use_cannot_be_deleted(): void
    {
        $this->actingAsSuperAdmin();
        $brand = Brand::factory()->create();
        ProductFamily::factory()->create(['brand_id' => $brand->brand_id]);
        $url = "/portal/brands/{$brand->brand_id}";

        $this->get("{$url}/edit")->assertSee('cannot be deleted')->assertDontSee('data-confirm', false);
        $this->delete($url)->assertRedirect("{$url}/edit")->assertSessionHas('error');
        $this->assertModelExists($brand);
    }

    public function test_list_is_sorted_searched_filtered_and_paginated(): void
    {
        $this->actingAsSuperAdmin();
        Brand::factory()->create(['brand_name' => 'Zebra', 'brand_website' => 'https://zebra.example/en']);
        Brand::factory()->inactive()->create(['brand_name' => 'Apple', 'brand_slug' => 'fruit']);

        $this->get('/portal/brands')->assertSeeInOrder(['Apple', 'Zebra'])->assertSee('href="https://zebra.example/en"', false);
        $this->get('/portal/brands?q=fruit')->assertSee('Apple')->assertDontSee('Zebra');
        $this->get('/portal/brands?status=active')->assertSee('Zebra')->assertDontSee('Apple');
        $this->get('/portal/brands?q=nothing')->assertSee('No brands found');

        Brand::factory()->count(25)->create();
        $this->get('/portal/brands')->assertSee('Showing 1–25 of 27');
        $this->get('/portal/brands?page=2')->assertSee('Showing 26–27 of 27');
        $this->get('/portal/brands?per_page=10&status=active')->assertSee('Showing 1–10 of 26')->assertSee('per_page=10&amp;status=active&amp;page=2', false);
        $this->get('/portal/brands')->assertSee('Showing 1–10 of 27');
    }

    private function actingAsSuperAdmin(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::SuperAdmin)->create());
    }

    private function assertChangesAreForbidden(Brand $brand): void
    {
        $url = "/portal/brands/{$brand->brand_id}";

        $this->get('/portal/brands/create')->assertForbidden();
        $this->post('/portal/brands', $this->data())->assertForbidden();
        $this->get("{$url}/edit")->assertForbidden();
        $this->put($url, $this->data())->assertForbidden();
        $this->delete($url)->assertForbidden();
        $this->assertDatabaseCount('brands', 1);
        $this->assertDatabaseHas('brands', ['brand_name' => $brand->brand_name]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides = []): array
    {
        return $overrides + [
            'brand_name' => 'Smith & Sons', 'brand_slug' => 'smith-and-sons', 'brand_since' => 1900, 'brand_website' => 'https://example.com',
            'brand_short_description' => 'Short', 'brand_description' => 'Long', 'brand_license' => 'License', 'brand_is_active' => 1,
        ];
    }
}
