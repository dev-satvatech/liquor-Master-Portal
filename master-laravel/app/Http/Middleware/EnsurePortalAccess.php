<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the session of a user who was deactivated or lost their role.
 */
class EnsurePortalAccess
{
    public const MESSAGE = 'This account has no portal access. Contact an administrator.';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->canAccessPortal()) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login')->withErrors(['email' => self::MESSAGE]);
    }
}
