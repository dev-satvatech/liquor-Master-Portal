<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells browsers to refuse scripts, frames and forms that are not from this application.
 *
 * All scripts are files in public/js, so inline scripts and onclick attributes do not work.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Only for this address, not for other subdomains, which may not have HTTPS.
        if ($request->isSecure() && config('portal.hsts_seconds') > 0) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.config('portal.hsts_seconds'));
        }

        // The API sends JSON to servers. The rest is only for pages in a browser.
        if ($request->is('api', 'api/*')) {
            return $response;
        }

        $response->headers->add([
            'X-Frame-Options' => 'DENY',
            // The address of the password reset page contains its token.
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), geolocation=(), microphone=()',
        ]);

        // Laravel's error page for developers needs inline scripts. It is never shown when debug is off.
        if (! (config('app.debug') && $response->isServerError())) {
            $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        return implode('; ', [
            "default-src 'self'",
            // Laravel's own error pages, such as 404, have inline styles.
            "style-src 'self' 'unsafe-inline'",
            trim("img-src 'self' data: ".$this->imageOrigin()),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }

    /**
     * Product images can be on another address: APP_URL, or a storage service (MEDIA_DISK).
     */
    private function imageOrigin(): string
    {
        $url = parse_url(Storage::disk(config('media-library.disk_name'))->url('x'));

        return isset($url['scheme'], $url['host'])
            ? "{$url['scheme']}://{$url['host']}".(isset($url['port']) ? ":{$url['port']}" : '')
            : '';
    }
}
