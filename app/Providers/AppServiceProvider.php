<?php

namespace App\Providers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\OrderItem;
use App\Models\PosDevice;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductDiscount;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\ReturnItem;
use App\Models\SalesReturn;
use App\Models\Setting;
use App\Models\Size;
use App\Models\StockReceiptItem;
use App\Models\User;
use App\Policies\CatalogPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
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

        foreach ([Brand::class, Category::class, Color::class, Product::class, ProductColor::class, ProductDiscount::class, ProductImage::class, ProductVariant::class, Size::class] as $model) {
            Gate::policy($model, CatalogPolicy::class);
        }

        Relation::enforceMorphMap([
            'user' => User::class,
            'setting' => Setting::class,
            'variant' => ProductVariant::class,
            'pos_device' => PosDevice::class,
            'refund' => Refund::class,
            'sales_return' => SalesReturn::class,
            'expense' => Expense::class,
            'expense_category' => ExpenseCategory::class,
            'product' => Product::class,
            'order_item' => OrderItem::class,
            'return_item' => ReturnItem::class,
            'stock_receipt_item' => StockReceiptItem::class,
        ]);
    }
}
