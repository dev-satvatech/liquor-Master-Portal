<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    #[TestWith(['/', 200])]
    #[TestWith(['/portal/login', 200])]
    #[TestWith(['/portal/reset-password/token', 200])]
    #[TestWith(['/portal/unknown', 404])]
    public function test_pages_tell_browsers_what_to_refuse(string $address, int $status): void
    {
        $response = $this->get($address)->assertStatus($status)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'same-origin');
        $policy = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $policy);
        $this->assertStringContainsString("frame-ancestors 'none'", $policy);
        $this->assertStringNotContainsString('script-src', $policy);
    }

    public function test_images_from_the_configured_disk_are_allowed(): void
    {
        config([
            'filesystems.disks.cdn' => ['driver' => 'local', 'root' => storage_path('framework/testing'), 'url' => 'https://images.example.com:8443/files'],
            'media-library.disk_name' => 'cdn',
        ]);

        $this->assertStringContainsString("img-src 'self' data: https://images.example.com:8443;", $this->get('/')->headers->get('Content-Security-Policy'));
    }

    public function test_the_error_page_for_developers_keeps_its_scripts(): void
    {
        Route::get('/fails', fn () => throw new RuntimeException('Test'));

        config(['app.debug' => true]);
        $this->get('/fails')->assertServerError()->assertHeaderMissing('Content-Security-Policy');
        config(['app.debug' => false]);
        $this->get('/fails')->assertServerError()->assertHeader('Content-Security-Policy')->assertDontSee('RuntimeException');
    }

    public function test_the_api_only_gets_the_header_that_applies_to_json(): void
    {
        $this->get('/api/v1/products')->assertUnauthorized()
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeaderMissing('Content-Security-Policy');
    }

    /**
     * The policy blocks them, so they would silently do nothing.
     */
    public function test_views_have_no_inline_scripts(): void
    {
        foreach (Finder::create()->files()->in(resource_path('views'))->name('*.blade.php') as $view) {
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)|\son[a-z]+\s*=\s*"|javascript:/i', $view->getContents(), $view->getRelativePathname());
        }
    }
}
