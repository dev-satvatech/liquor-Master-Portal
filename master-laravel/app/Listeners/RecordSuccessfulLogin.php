<?php

namespace App\Listeners;

use App\Enums\LoginResult;
use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;

/**
 * Also runs when "Keep me signed in" starts a new session.
 */
class RecordSuccessfulLogin
{
    public function __construct(private Request $request) {}

    public function handle(Login $event): void
    {
        $user = $event->user;

        // A remembered login of a deactivated account is ended by EnsurePortalAccess.
        if (! $user instanceof User || ! $user->canAccessPortal()) {
            return;
        }

        LoginLog::record($this->request, LoginResult::Success, $user->email, $user);

        $user->forceFill(['last_login_at' => now()])->saveQuietly();
    }
}
