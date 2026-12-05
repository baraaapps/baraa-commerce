<?php

use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VendorDashboardController;
use Illuminate\Support\Facades\Route;

// The `role` middleware alias is owned by worker 5 (RoleMiddleware). The
// alias is registered on the router only when the HTTP kernel boots, so it
// cannot be detected from the router at route-load time; instead detect
// whether worker 5's middleware class exists yet and trust the alias to be
// registered alongside it. Until then, guard with `auth` only.
$hasRoleMiddleware = class_exists(\App\Http\Middleware\RoleMiddleware::class);

$vendorMiddleware = $hasRoleMiddleware ? ['auth', 'role:vendor'] : ['auth'];
$adminMiddleware = $hasRoleMiddleware ? ['auth', 'role:admin'] : ['auth'];

// Vendor registration (any logged-in user may request a vendor account).
Route::middleware('auth')->group(function () {
    Route::get('/vendor/register', [VendorController::class, 'showRegisterForm'])->name('vendor.register.show');
    Route::post('/vendor/register', [VendorController::class, 'register'])->name('vendor.register');
});

// Vendor dashboard area.
Route::middleware($vendorMiddleware)->group(function () {
    Route::get('/vendor', [VendorDashboardController::class, 'dashboard'])->name('vendor.dashboard');
    Route::get('/vendor/products', [VendorDashboardController::class, 'products'])->name('vendor.products');
    Route::get('/vendor/orders', [VendorDashboardController::class, 'orders'])->name('vendor.orders');
    Route::get('/vendor/payouts', [VendorDashboardController::class, 'payouts'])->name('vendor.payouts');
});

// Admin coupon management.
Route::middleware($adminMiddleware)->prefix('admin')->name('admin.')->group(function () {
    Route::get('/coupons', [CouponController::class, 'index'])->name('coupons');
    Route::get('/coupons/create', [CouponController::class, 'create'])->name('coupons.create');
    Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
    Route::get('/coupons/{coupon}/edit', [CouponController::class, 'edit'])->name('coupons.edit');
    Route::put('/coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
    Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');
});
