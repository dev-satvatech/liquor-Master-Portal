<?php

namespace App\Providers;

use App\Enums\PortalRole;
use App\Http\Middleware\AuthenticateApiClient;
use App\Models\Brand;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Catalog\CatalogCache;
use App\Support\PortalTimezone;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One instance, because it remembers that a transaction has changed the catalog.
        $this->app->singleton(CatalogCache::class);

        // One instance per request, because it remembers the saved timezone.
        $this->app->scoped(PortalTimezone::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Portal components are used as <x-backend::name>.
        Blade::anonymousComponentPath(resource_path('views/backend/components'), 'backend');

        // Short names in the media table, so moving a model class does not break its images.
        Relation::morphMap([
            'brand' => Brand::class,
            'product_family' => ProductFamily::class,
            'product_item' => ProductItem::class,
        ]);

        foreach (CatalogCache::MODELS as $model) {
            Event::listen(
                ["eloquent.created: {$model}", "eloquent.updated: {$model}", "eloquent.deleted: {$model}"],
                fn () => $this->app->make(CatalogCache::class)->catalogChanged(),
            );
        }

        Gate::before(fn (User $user): ?bool => $user->hasRole(PortalRole::SuperAdmin) ? true : null);

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(config('portal.api.requests_per_minute'))
            ->by($request->attributes->get(AuthenticateApiClient::CLIENT)->id));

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
