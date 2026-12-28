<?php

use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'catalog'])->name('store.home');
Route::get('/cart', [StoreController::class, 'cart'])->name('store.cart');
Route::post('/cart', [StoreController::class, 'updateCart'])->middleware('throttle:60,1')->name('store.cart.update');
Route::post('/checkout', [StoreController::class, 'checkout'])->middleware('throttle:10,1')->name('store.checkout');
