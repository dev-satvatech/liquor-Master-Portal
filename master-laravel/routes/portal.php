<?php

use App\Http\Controllers\Backend\Auth\LoginController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\PreviewController;
use App\Http\Middleware\EnsureLocalEnvironment;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Portal routes
|--------------------------------------------------------------------------
|
| Admin portal routes. Uses the "web" middleware group, the "/admin" URL
| prefix and the "portal." route name prefix. Every route except sign-in and
| password reset must require authentication and a permission check.
|
| Controllers: app/Http/Controllers/Backend
| Views:       resources/views/backend
|
*/

Route::prefix('admin')->name('portal.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        // The form submission is added with module 4 (Authentication).
        Route::get('login', [LoginController::class, 'create'])->name('login');
    });

    Route::middleware('auth')->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
    });

    // Design previews. Return 404 unless APP_ENV is "local".
    Route::middleware(EnsureLocalEnvironment::class)->prefix('preview')->name('preview.')->group(function (): void {
        Route::get('/', [PreviewController::class, 'components'])->name('components');
        Route::get('dashboard', [PreviewController::class, 'dashboard'])->name('dashboard');
    });
});
