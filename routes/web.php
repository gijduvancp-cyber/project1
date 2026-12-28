<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\StartPaymentController;
use App\Http\Controllers\StoreController;
use App\Http\Middleware\CustomerAccount;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'catalog'])->name('store.home');
Route::get('/cart', [StoreController::class, 'cart'])->name('store.cart');
Route::post('/cart', [StoreController::class, 'updateCart'])->middleware('throttle:60,1')->name('store.cart.update');
Route::post('/checkout', [StoreController::class, 'checkout'])->middleware('throttle:10,1')->name('store.checkout');

Route::get('/customer/register', fn () => view('store.credentials', ['register' => true]))->name('customer.register');
Route::post('/customer/register', [CustomerController::class, 'register'])->middleware('throttle:5,1');
Route::get('/customer/login', fn () => view('store.credentials', ['register' => false]))->name('customer.login');
Route::post('/customer/login', [CustomerController::class, 'login'])->middleware('throttle:5,1');
Route::middleware(CustomerAccount::class)->group(function (): void {
    Route::get('/account', [CustomerController::class, 'account'])->name('customer.account');
    Route::get('/account/orders/{number}', [CustomerController::class, 'order'])->name('customer.order');
    Route::post('/account/orders/{number}/pay/{provider}', StartPaymentController::class)->whereIn('provider', ['payme', 'click'])->middleware('throttle:10,1')->name('customer.payment');
    Route::post('/customer/logout', [CustomerController::class, 'logout'])->name('customer.logout');
});
