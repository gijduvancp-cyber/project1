<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CustomerController;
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

// One cashier entry point. Historical receipt and label printing remain available.
Route::get('/pos', fn () => redirect('/admin/sales/create'));
Route::get('/pos/login', fn () => redirect('/admin/login'));
Route::get('/pos/history', fn () => redirect('/admin/sales'));
Route::prefix('pos')->name('pos.')->middleware([RequirePosStaff::class, 'auth.session'])->group(function (): void {
    Route::get('/receipts/{number}', [PosController::class, 'receipt'])->name('receipt');
    Route::get('/labels', [PosController::class, 'labels'])->name('labels');
    Route::post('/labels', [PosController::class, 'printLabels'])->name('print-labels');
});
Route::any('/pos/{retired}', fn () => abort(410, 'Bu kassa amali tugatilgan. /admin/sales/create sahifasidan foydalaning.'))
    ->where('retired', '.*');

Route::prefix('admin/store-operations')->middleware('auth.session')->group(function (): void {
    Route::get('{section}', [OperationsController::class, 'index'])
        ->whereIn('section', ['staff', 'settings', 'stock', 'settlements', 'expenses', 'audit'])->name('operations.index');
    Route::post('{section}', [OperationsController::class, 'write'])->middleware('throttle:30,1')
        ->whereIn('section', ['staff', 'settings', 'stock', 'settlements', 'expenses'])->name('operations.write');
});
