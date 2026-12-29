<?php

namespace App\Providers;

use App\Enums\PortalRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Portal components are used as <x-backend::name>.
        Blade::anonymousComponentPath(resource_path('views/backend/components'), 'backend');

        Gate::before(fn (User $user): ?bool => $user->hasRole(PortalRole::SuperAdmin) ? true : null);

        // bcrypt ignores everything after 72 bytes.
        Password::defaults(fn (): Password => Password::min(12)->max(72));

        // Built from APP_URL, because the request's Host header can be forged.
        ResetPassword::createUrlUsing(fn (User $user, string $token): string => rtrim(config('app.url'), '/').route(
            'portal.password.reset',
            ['token' => $token, 'email' => $user->email],
            absolute: false,
        ));
    }
}
