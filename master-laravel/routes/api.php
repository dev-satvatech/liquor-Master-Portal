<?php

use App\Exceptions\ApiException;
use App\Http\Controllers\Api\V1\BrandController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DepartmentController;
use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes
|--------------------------------------------------------------------------
|
| For client websites. The "api" middleware group (bootstrap/app.php) logs
| the request, checks the key and applies the limits of the key. The addresses
| and responses are an approved contract, see KNOWLEDGE_BASE.md section 12:
| fields may be added, but removing or renaming one needs a version 2.
|
*/

// An id has at most 18 digits, which always fits in the database column.
Route::prefix('v1')->name('api.v1.')->where(['id' => '[1-9][0-9]{0,17}'])->group(function (): void {
    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('products/{code}', [ProductController::class, 'show'])->name('products.show');

    Route::get('brands', [BrandController::class, 'index'])->name('brands.index');
    Route::get('brands/{id}', [BrandController::class, 'show'])->name('brands.show');
    Route::get('departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::get('departments/{id}', [DepartmentController::class, 'show'])->name('departments.show');
    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('categories/{id}', [CategoryController::class, 'show'])->name('categories.show');

    // Any other address or method, so that it is checked and logged as well.
    Route::any('{path}', fn () => throw ApiException::notFound())->where('path', '.*')->fallback()->name('unknown');
});
