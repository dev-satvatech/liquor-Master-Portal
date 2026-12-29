<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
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

    public function test_https_only_is_off_until_it_is_set_and_never_sent_without_https(): void
    {
        $this->get('https://localhost/')->assertHeaderMissing('Strict-Transport-Security');

        config(['portal.hsts_seconds' => 31536000]);
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('https://localhost/api/v1/products')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_only_a_trusted_proxy_can_name_the_visitor(): void
    {
        Route::get('/visitor', fn (Request $request): string => $request->ip());
        $headers = ['X-Forwarded-For' => '203.0.113.9'];

        $this->get('/visitor', $headers)->assertContent('127.0.0.1');
        config(['trustedproxy.proxies' => '10.0.0.0/8,127.0.0.1']);
        $this->get('/visitor', $headers)->assertContent('203.0.113.9');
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
