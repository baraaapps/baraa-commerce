<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('store.home');
Route::get('/products/{slug}', [StorefrontController::class, 'product'])->name('store.product');
Route::get('/category/{slug}', [StorefrontController::class, 'category'])->name('store.category');
Route::get('/search', [StorefrontController::class, 'search'])->name('store.search');

Route::get('/cart', [CartController::class, 'show'])->name('store.cart');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');

Route::get('/wishlist', [WishlistController::class, 'index'])->name('store.wishlist');
Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
