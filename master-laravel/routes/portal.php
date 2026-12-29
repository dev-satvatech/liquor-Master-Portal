<?php

use App\Enums\PortalPermission;
use App\Http\Controllers\Backend\ApiClientController;
use App\Http\Controllers\Backend\ApiKeyController;
use App\Http\Controllers\Backend\ApiRequestLogController;
use App\Http\Controllers\Backend\Auth\ForgotPasswordController;
use App\Http\Controllers\Backend\Auth\LoginController;
use App\Http\Controllers\Backend\Auth\ResetPasswordController;
use App\Http\Controllers\Backend\BrandController;
use App\Http\Controllers\Backend\CategoryController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\DepartmentController;
use App\Http\Controllers\Backend\LoginLogController;
use App\Http\Controllers\Backend\PreviewController;
use App\Http\Controllers\Backend\ProductBarcodeController;
use App\Http\Controllers\Backend\ProductFamilyController;
use App\Http\Controllers\Backend\ProductFamilyImageController;
use App\Http\Controllers\Backend\ProductItemController;
use App\Http\Controllers\Backend\ProductItemImageController;
use App\Http\Controllers\Backend\ProfileController;
use App\Http\Controllers\Backend\SearchController;
use App\Http\Controllers\Backend\SettingsController;
use App\Http\Controllers\Backend\UserController;
use App\Http\Middleware\EnsureLocalEnvironment;
use App\Http\Middleware\EnsurePortalAccess;
use App\Models\ApiClient;
use App\Models\ApiRequestLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Portal routes
|--------------------------------------------------------------------------
|
| Admin portal routes. Uses the "web" middleware group, the "/portal" URL
| prefix and the "portal." route name prefix. Every route except sign-in and
| password reset must require authentication and a permission check.
|
| Controllers: app/Http/Controllers/Backend
| Views:       resources/views/backend
|
*/

Route::prefix('portal')->name('portal.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->name('login.store');

        Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
        Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
        Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
        Route::post('reset-password', [ResetPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.store');
    });

    // "auth.session" signs out other devices after a password change.
    Route::middleware(['auth', 'auth.session', EnsurePortalAccess::class])->group(function (): void {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.password');

        Route::get('search', SearchController::class)->can('viewAny', ProductItem::class)->name('search');

        Route::get('departments', [DepartmentController::class, 'index'])->can('viewAny', Department::class)->name('departments.index');
        Route::get('departments/suggestions', [DepartmentController::class, 'suggestions'])->can('viewAny', Department::class)->name('departments.suggestions');
        Route::get('departments/create', [DepartmentController::class, 'create'])->can('create', Department::class)->name('departments.create');
        Route::post('departments', [DepartmentController::class, 'store'])->can('create', Department::class)->name('departments.store');
        Route::get('departments/{department}/edit', [DepartmentController::class, 'edit'])->can('update', 'department')->name('departments.edit');
        Route::put('departments/{department}', [DepartmentController::class, 'update'])->can('update', 'department')->name('departments.update');
        Route::put('departments/{department}/position', [DepartmentController::class, 'move'])->can('update', 'department')->name('departments.move');
        Route::delete('departments/{department}', [DepartmentController::class, 'destroy'])->can('delete', 'department')->name('departments.destroy');

        Route::get('categories', [CategoryController::class, 'index'])->can('viewAny', Category::class)->name('categories.index');
        Route::get('categories/suggestions', [CategoryController::class, 'suggestions'])->can('viewAny', Category::class)->name('categories.suggestions');
        Route::get('categories/create', [CategoryController::class, 'create'])->can('create', Category::class)->name('categories.create');
        Route::post('categories', [CategoryController::class, 'store'])->can('create', Category::class)->name('categories.store');
        Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])->can('update', 'category')->name('categories.edit');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->can('update', 'category')->name('categories.update');
        Route::put('categories/{category}/position', [CategoryController::class, 'move'])->can('update', 'category')->name('categories.move');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->can('delete', 'category')->name('categories.destroy');

        Route::get('brands', [BrandController::class, 'index'])->can('viewAny', Brand::class)->name('brands.index');
        Route::get('brands/suggestions', [BrandController::class, 'suggestions'])->can('viewAny', Brand::class)->name('brands.suggestions');
        Route::get('brands/create', [BrandController::class, 'create'])->can('create', Brand::class)->name('brands.create');
        Route::post('brands', [BrandController::class, 'store'])->can('create', Brand::class)->name('brands.store');
        Route::get('brands/{brand}/edit', [BrandController::class, 'edit'])->can('update', 'brand')->name('brands.edit');
        Route::put('brands/{brand}', [BrandController::class, 'update'])->can('update', 'brand')->name('brands.update');
        Route::delete('brands/{brand}', [BrandController::class, 'destroy'])->can('delete', 'brand')->name('brands.destroy');

        Route::get('products', [ProductFamilyController::class, 'index'])->can('viewAny', ProductFamily::class)->name('products.index');
        Route::get('products/suggestions', [ProductFamilyController::class, 'suggestions'])->can('viewAny', ProductFamily::class)->name('products.suggestions');
        Route::get('products/create', [ProductFamilyController::class, 'create'])->can('create', ProductFamily::class)->name('products.create');
        Route::post('products', [ProductFamilyController::class, 'store'])->can('create', ProductFamily::class)->name('products.store');
        Route::get('products/{family}', [ProductFamilyController::class, 'show'])->can('viewAny', ProductFamily::class)->name('products.show');
        // Earlier address of the product page.
        Route::get('products/{family}/edit', fn (ProductFamily $family) => redirect()->route('portal.products.show', $family))->can('update', 'family')->name('products.edit');
        Route::put('products/{family}', [ProductFamilyController::class, 'update'])->can('update', 'family')->name('products.update');
        Route::delete('products/{family}', [ProductFamilyController::class, 'destroy'])->can('delete', 'family')->name('products.destroy');

        // An image is only found under its own product family or item.
        Route::prefix('products/{family}/images')->name('products.images.')->scopeBindings()->group(function (): void {
            Route::get('/', [ProductFamilyImageController::class, 'index'])->can('viewAny', ProductFamily::class)->name('index');
            Route::post('/', [ProductFamilyImageController::class, 'store'])->can('update', 'family')->name('store');
            Route::put('{image}/position', [ProductFamilyImageController::class, 'move'])->can('update', 'family')->name('move');
            Route::delete('{image}', [ProductFamilyImageController::class, 'destroy'])->can('update', 'family')->name('destroy');
        });

        // An item is only found under its own product family.
        Route::prefix('products/{family}/items')->name('products.items.')->scopeBindings()->group(function (): void {
            Route::get('/', [ProductItemController::class, 'index'])->can('viewAny', ProductItem::class)->name('index');
            Route::get('create', [ProductItemController::class, 'create'])->can('create', ProductItem::class)->name('create');
            Route::post('/', [ProductItemController::class, 'store'])->can('create', ProductItem::class)->name('store');
            Route::get('{item}/edit', [ProductItemController::class, 'edit'])->can('update', 'item')->name('edit');
            Route::put('{item}', [ProductItemController::class, 'update'])->can('update', 'item')->name('update');
            Route::put('{item}/position', [ProductItemController::class, 'move'])->can('update', 'item')->name('move');
            Route::delete('{item}', [ProductItemController::class, 'destroy'])->can('delete', 'item')->name('destroy');

            Route::prefix('{item}/images')->name('images.')->group(function (): void {
                Route::get('/', [ProductItemImageController::class, 'index'])->can('viewAny', ProductItem::class)->name('index');
                Route::post('/', [ProductItemImageController::class, 'store'])->can('update', 'item')->name('store');
                Route::put('{image}/position', [ProductItemImageController::class, 'move'])->can('update', 'item')->name('move');
                Route::delete('{image}', [ProductItemImageController::class, 'destroy'])->can('update', 'item')->name('destroy');
            });

            // A barcode is only found under its own item.
            Route::prefix('{item}/barcodes')->name('barcodes.')->group(function (): void {
                Route::get('/', [ProductBarcodeController::class, 'index'])->can('viewAny', ProductBarcode::class)->name('index');
                Route::post('/', [ProductBarcodeController::class, 'store'])->can('create', ProductBarcode::class)->name('store');
                Route::get('{barcode}/edit', [ProductBarcodeController::class, 'edit'])->can('update', 'barcode')->name('edit');
                Route::put('{barcode}', [ProductBarcodeController::class, 'update'])->can('update', 'barcode')->name('update');
                Route::delete('{barcode}', [ProductBarcodeController::class, 'destroy'])->can('delete', 'barcode')->name('destroy');
            });
        });

        Route::prefix('api-clients')->name('api-clients.')->scopeBindings()->group(function (): void {
            Route::get('/', [ApiClientController::class, 'index'])->can('viewAny', ApiClient::class)->name('index');
            Route::get('suggestions', [ApiClientController::class, 'suggestions'])->can('viewAny', ApiClient::class)->name('suggestions');
            Route::get('create', [ApiClientController::class, 'create'])->can('create', ApiClient::class)->name('create');
            Route::post('/', [ApiClientController::class, 'store'])->can('create', ApiClient::class)->name('store');
            Route::get('{client}/edit', [ApiClientController::class, 'edit'])->can('update', 'client')->name('edit');
            Route::put('{client}', [ApiClientController::class, 'update'])->can('update', 'client')->name('update');
            Route::delete('{client}', [ApiClientController::class, 'destroy'])->can('delete', 'client')->name('destroy');

            // A key is only found under its own client website.
            Route::post('{client}/keys', [ApiKeyController::class, 'store'])->can('update', 'client')->name('keys.store');
            Route::put('{client}/keys/{key}', [ApiKeyController::class, 'update'])->can('update', 'client')->name('keys.update');
            Route::put('{client}/keys/{key}/limits', [ApiKeyController::class, 'updateLimits'])->can('update', 'client')->name('keys.limits');
            // "reveal" keeps this limit apart from other limits of the same user.
            Route::post('{client}/keys/{key}/reveal', [ApiKeyController::class, 'reveal'])->middleware('throttle:30,1,reveal')->can('update', 'client')->name('keys.reveal');
            Route::post('{client}/keys/{key}/pause', [ApiKeyController::class, 'pause'])->can('update', 'client')->name('keys.pause');
            Route::post('{client}/keys/{key}/resume', [ApiKeyController::class, 'resume'])->can('update', 'client')->name('keys.resume');
            Route::post('{client}/keys/{key}/cancel', [ApiKeyController::class, 'cancel'])->can('update', 'client')->name('keys.cancel');
            Route::delete('{client}/keys/{key}', [ApiKeyController::class, 'destroy'])->can('delete', 'client')->name('keys.destroy');
        });

        // Keys are created and changed under their own website, see above.
        Route::get('api-keys', [ApiKeyController::class, 'index'])->can('viewAny', ApiClient::class)->name('api-keys.index');
        Route::get('api-keys/suggestions', [ApiKeyController::class, 'suggestions'])->can('viewAny', ApiClient::class)->name('api-keys.suggestions');

        Route::get('api-logs', [ApiRequestLogController::class, 'index'])->can('viewAny', ApiRequestLog::class)->name('api-logs.index');
        Route::get('api-logs/suggestions', [ApiRequestLogController::class, 'suggestions'])->can('viewAny', ApiRequestLog::class)->name('api-logs.suggestions');

        Route::middleware(Authorize::using(PortalPermission::ManageSettings))->prefix('settings')->name('settings.')->group(function (): void {
            Route::get('/', [SettingsController::class, 'edit'])->name('edit');
            Route::put('/', [SettingsController::class, 'update'])->name('update');
            Route::put('timezone', [SettingsController::class, 'updateTimezone'])->name('timezone.update');
            Route::put('api-limits', [SettingsController::class, 'updateApiLimits'])->name('api-limits.update');
            Route::put('sign-in-cleanup', [SettingsController::class, 'updateLoginLogCleanup'])->name('login-log-cleanup.update');
            // Only for someone who may also see the logs.
            Route::delete('sign-in-logs', [SettingsController::class, 'flushLoginLogs'])->can('viewAny', User::class)->name('login-logs.flush');
            Route::delete('cache', [SettingsController::class, 'clearCache'])->name('cache.clear');
        });

        Route::get('users/sign-ins', [LoginLogController::class, 'index'])->can('viewAny', User::class)->name('users.sign-ins');
        Route::get('users/sign-ins/suggestions', [LoginLogController::class, 'suggestions'])->can('viewAny', User::class)->name('users.sign-ins.suggestions');
        Route::get('users', [UserController::class, 'index'])->can('viewAny', User::class)->name('users.index');
        Route::get('users/suggestions', [UserController::class, 'suggestions'])->can('viewAny', User::class)->name('users.suggestions');
        Route::get('users/create', [UserController::class, 'create'])->can('create', User::class)->name('users.create');
        Route::post('users', [UserController::class, 'store'])->can('create', User::class)->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->can('update', 'user')->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->can('update', 'user')->name('users.update');
    });

    // Design previews. Return 404 unless APP_ENV is "local".
    Route::middleware(EnsureLocalEnvironment::class)->prefix('preview')->name('preview.')->group(function (): void {
        Route::get('/', [PreviewController::class, 'components'])->name('components');
        Route::get('dashboard', [PreviewController::class, 'dashboard'])->name('dashboard');
    });
});
