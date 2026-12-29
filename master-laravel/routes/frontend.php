<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Frontend routes
|--------------------------------------------------------------------------
|
| Public website routes. The frontend is not in scope yet, so only a
| Coming Soon page is served. Uses the "web" middleware group.
|
| Controllers: app/Http/Controllers/Frontend
| Views:       resources/views/frontend
|
*/

Route::view('/', 'frontend.coming-soon')->name('frontend.home');
