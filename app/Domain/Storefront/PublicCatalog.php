<?php

namespace App\Domain\Storefront;

use App\Domain\Orders\OrderPricing;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductDiscount;
use App\Models\ProductVariant;
use App\Support\Presentation;
use App\Support\SqlLike;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;

final class PublicCatalog
{
    public static function products(): Builder
    {
        return Product::active()->published()->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->whereHas('variants', fn ($query) => $query->active()->inStock());
    }

    public static function categories(): Builder
    {
        return Category::where('is_active', true)->whereHas('products', fn ($query) => $query->active()->published()->whereHas('variants', fn ($variants) => $variants->active()->inStock()));
    }

    public static function cards(array $filters = []): Builder
    {
        // Materialize active discounts once instead of finding the same discount for
        // every variant inside each of the two correlated price expressions.
        $discounts = ProductDiscount::currentlyActive()->select(['product_id', 'type', 'value'])
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY product_id ORDER BY starts_at DESC, id DESC) AS discount_rank');
        $variants = ProductVariant::query()->join('product_colors', 'product_colors.id', '=', 'product_variants.product_color_id')
            ->leftJoinSub($discounts, 'current_discount', fn ($join) => $join
                ->on('current_discount.product_id', '=', 'product_colors.product_id')->where('current_discount.discount_rank', 1))
            ->whereColumn('product_colors.product_id', 'products.id')->where('product_variants.is_active', true)->inStock()
            ->when($filters['color'] ?? null, fn ($query, $id) => $query->where('product_colors.color_id', $id))
            ->when($filters['size'] ?? null, fn ($query, $id) => $query->where('product_variants.size_id', $id));
        $base = 'COALESCE(product_variants.price_override, products.base_price)';
        $price = OrderPricing::unitPriceSql($base, 'current_discount');
        if (isset($filters['min'])) {
            $variants->whereRaw("($price) >= ?", [$filters['min']]);
        }
        if (isset($filters['max'])) {
            $variants->whereRaw("($price) <= ?", [$filters['max']]);
        }
        if (($filters['sale'] ?? false)) {
            $variants->whereRaw("($price) < ($base)");
        }

        $cheapest = (clone $variants)->orderByRaw($price)->orderBy('product_variants.id')->limit(1);
        $query = self::products()->addSelect([
            'store_price' => (clone $cheapest)->selectRaw($price),
            'store_original' => (clone $cheapest)->selectRaw($base),
        ])->with(['productColors' => fn ($query) => $query->whereHas('variants', fn ($variants) => $variants->active())
            ->with(['color', 'images' => fn ($images) => $images->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id')->limit(1)])]);
        if (array_intersect_key(array_filter($filters, fn ($value) => $value !== false && $value !== null), array_flip(['color', 'size', 'min', 'max', 'stock', 'sale']))) {
            $query->whereExists((clone $variants)->selectRaw('1'));
        }
        foreach (['category', 'brand'] as $filter) {
            $query->when($filters[$filter] ?? null, fn ($builder, $id) => $builder->where($filter.'_id', $id));
        }
        if (filled($search = $filters['q'] ?? null)) {
            $pattern = SqlLike::contains($search);
            $query->where(fn ($builder) => $builder->where('name', 'like', $pattern)
                ->when(mb_check_encoding($search, 'ASCII'), fn ($query) => $query->orWhere('article', 'like', $pattern))
                ->orWhereHas('category', fn ($category) => $category->where('name', 'like', $pattern))
                ->orWhereHas('brand', fn ($brand) => $brand->where('name', 'like', $pattern)));
        }
        if (in_array($filters['sort'] ?? null, ['low', 'high'], true)) {
            $query->orderByRaw('store_price IS NULL')->orderBy('store_price', $filters['sort'] === 'low' ? 'asc' : 'desc');
        }

        return $query->orderByDesc('products.created_at')->orderByDesc('products.id');
    }

    public static function money(string|int $value): string
    {
        return Presentation::money($value);
    }

    public static function variantPrice(ProductVariant $variant, ?ProductDiscount $discount, string $base): array
    {
        $price = BigDecimal::of($variant->price_override ?? $base);

        return [(string) $price, (string) $price->minus(OrderPricing::discount($price, 1, $discount))];
    }
}
