<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Frontend routes
|--------------------------------------------------------------------------
|
| Public website routes. The frontend is not in scope yet, so only the
| default Laravel page is served. Uses the "web" middleware group.
|
| Controllers: app/Http/Controllers/Frontend
| Views:       resources/views/frontend
|
*/

Route::view('/', 'welcome')->name('frontend.home');
