<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use Illuminate\Support\Facades\Route;

// Admin catalog routes (worker 1). The `role` middleware alias is owned by
// worker 5; use it when registered, otherwise fall back to `auth` alone.
$middleware = ['auth'];
if (array_key_exists('role', app('router')->getMiddleware())) {
    $middleware[] = 'role:admin';
}

Route::middleware($middleware)->prefix('admin')->name('admin.')->group(function () {
    Route::resource('products', ProductController::class)->except(['show']);
    Route::resource('categories', CategoryController::class)->except(['show']);
});
