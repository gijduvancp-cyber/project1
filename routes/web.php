<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\OfflinePosController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\StartPaymentController;
use App\Http\Controllers\StoreController;
use App\Http\Middleware\CustomerAccount;
use App\Http\Middleware\RequirePosStaff;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'home'])->name('store.home');
Route::get('/catalog', [CatalogController::class, 'index'])->name('store.catalog');
Route::get('/catalog/suggestions', [CatalogController::class, 'suggestions'])->middleware('throttle:60,1')->name('store.suggestions');
Route::get('/products/{slug}', [CatalogController::class, 'show'])->name('store.product');
Route::get('/wishlist', [CatalogController::class, 'wishlist'])->name('store.wishlist');
Route::get('/sitemap.xml', [CatalogController::class, 'sitemap']);
Route::get('/info/{page}', function (string $page) {
    $content = config('storefront.information')[$page] ?? null;
    abort_unless(filled($content['body'] ?? null) && filled($content['title'] ?? null), 404);

    return view('store.info', compact('content'));
})->whereIn('page', ['about', 'contact', 'delivery', 'returns', 'privacy', 'terms'])->name('store.info');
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

Route::prefix('pos')->name('pos.')->group(function (): void {
    Route::get('/login', fn () => view('pos.login'))->name('login');
    Route::post('/login', [PosController::class, 'login'])->middleware('throttle:5,1');
    Route::middleware([RequirePosStaff::class, 'auth.session'])->group(function (): void {
        Route::get('/', [PosController::class, 'index'])->name('home');
        Route::post('/logout', [PosController::class, 'logout'])->name('logout');
        Route::get('/history', [PosController::class, 'history'])->name('history');
        Route::post('/registers', [PosController::class, 'provision'])->name('provision');
        Route::post('/shifts', [PosController::class, 'open'])->name('open');
        Route::post('/shifts/{id}/close', [PosController::class, 'close'])->whereNumber('id')->name('close');
        Route::post('/shifts/{id}/movements', [PosController::class, 'movement'])->whereNumber('id')->name('movement');
        Route::get('/variants', [PosController::class, 'lookup'])->middleware('throttle:240,1')->name('lookup');
        Route::post('/quote', [PosController::class, 'quote'])->middleware('throttle:240,1')->name('quote');
        Route::post('/sales', [PosController::class, 'postSale'])->middleware('throttle:60,1')->name('sale');
        Route::get('/receipts/{number}', [PosController::class, 'receipt'])->name('receipt');
        Route::get('/labels', [PosController::class, 'labels'])->name('labels');
        Route::post('/labels', [PosController::class, 'printLabels'])->name('print-labels');
    });
});

Route::prefix('pos/offline')->name('pos.offline.')->middleware([RequirePosStaff::class, 'auth.session'])->group(function (): void {
    Route::get('token', [OfflinePosController::class, 'token'])->middleware('throttle:120,1');
    Route::post('bootstrap', [OfflinePosController::class, 'bootstrap'])->middleware('throttle:30,1');
    Route::post('sync', [OfflinePosController::class, 'sync'])->middleware('throttle:240,1');
    Route::post('finish', [OfflinePosController::class, 'finish'])->middleware('throttle:30,1');
    Route::get('manage', [OfflinePosController::class, 'manage'])->name('manage');
    Route::post('allocate', [OfflinePosController::class, 'allocate'])->name('allocate');
    Route::post('allocations/{id}/release', [OfflinePosController::class, 'release'])->whereNumber('id')->name('release');
    Route::post('operations/{id}/review', [OfflinePosController::class, 'review'])->whereNumber('id')->name('review');
    Route::post('devices/{id}/abandon', [OfflinePosController::class, 'abandon'])->whereNumber('id')->name('abandon');
});

Route::prefix('admin/store-operations')->middleware('auth.session')->group(function (): void {
    Route::get('{section}', [OperationsController::class, 'index'])
        ->whereIn('section', ['staff', 'settings', 'stock', 'settlements', 'expenses', 'audit'])->name('operations.index');
    Route::post('{section}', [OperationsController::class, 'write'])->middleware('throttle:30,1')
        ->whereIn('section', ['staff', 'settings', 'stock', 'settlements', 'expenses'])->name('operations.write');
});
