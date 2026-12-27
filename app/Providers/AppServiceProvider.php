<?php

namespace App\Providers;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockReceiptItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(app()->isLocal() || app()->runningUnitTests());

        Relation::enforceMorphMap([
            'user' => User::class,
            'product' => Product::class,
            'order_item' => OrderItem::class,
            'stock_receipt_item' => StockReceiptItem::class,
        ]);
    }
}
