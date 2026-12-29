<?php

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
    //
});
