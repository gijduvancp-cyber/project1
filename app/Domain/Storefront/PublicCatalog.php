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
use Illuminate\Support\Facades\DB;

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
        // Price active, available variants once, then select the cheapest matching
        // variant per product. This avoids two price subqueries per catalog row.
        $discounts = ProductDiscount::currentlyActive()->select(['product_id', 'type', 'value'])
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY product_id ORDER BY starts_at DESC, id DESC) AS discount_rank');
        $variants = ProductVariant::query()->join('product_colors', 'product_colors.id', '=', 'product_variants.product_color_id')
            ->join('products', 'products.id', '=', 'product_colors.product_id')
            ->leftJoinSub($discounts, 'current_discount', fn ($join) => $join
                ->on('current_discount.product_id', '=', 'product_colors.product_id')->where('current_discount.discount_rank', 1))
            ->where('product_variants.is_active', true)->inStock()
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

        $ranked = $variants->select('product_colors.product_id')
            ->selectRaw("$price AS sale_price, $base AS original_price")
            ->selectRaw("ROW_NUMBER() OVER (PARTITION BY product_colors.product_id ORDER BY $price, product_variants.id) AS price_rank");
        $query = self::products()->joinSub($ranked, 'store_variant', fn ($join) => $join
            ->on('store_variant.product_id', '=', 'products.id')->where('store_variant.price_rank', 1))
            ->select('products.*')->addSelect([
                'store_price' => DB::raw('store_variant.sale_price'),
                'store_original' => DB::raw('store_variant.original_price'),
            ])->with(['productColors' => fn ($query) => $query->whereHas('variants', fn ($variants) => $variants->active())
            ->with(['color', 'images' => fn ($images) => $images->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id')->limit(1)])]);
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
