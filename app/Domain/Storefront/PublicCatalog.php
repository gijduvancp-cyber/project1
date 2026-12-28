<?php

namespace App\Domain\Storefront;

use App\Domain\Orders\OrderPricing;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductDiscount;
use App\Models\ProductVariant;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;

final class PublicCatalog
{
    public static function products(): Builder
    {
        return Product::active()->published()->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->whereHas('variants', fn ($query) => $query->active());
    }

    public static function categories(): Builder
    {
        return Category::where('is_active', true)->whereHas('products', fn ($query) => $query->active()->published()->whereHas('variants', fn ($variants) => $variants->active()));
    }

    public static function cards(array $filters = []): Builder
    {
        $discount = ProductDiscount::currentlyActive()->whereColumn('product_id', 'products.id')
            ->orderByDesc('starts_at')->orderByDesc('id')->limit(1)->select('id');
        $variants = ProductVariant::query()->join('product_colors', 'product_colors.id', '=', 'product_variants.product_color_id')
            ->leftJoin('product_discounts as current_discount', fn ($join) => $join->where('current_discount.id', '=', $discount))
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
            $pattern = '%'.$search.'%';
            $query->where(fn ($builder) => $builder->where('name', 'like', $pattern)->orWhere('article', 'like', $pattern)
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
        [$whole, $fraction] = array_pad(explode('.', (string) $value, 2), 2, '');
        $fraction = rtrim($fraction, '0');

        return preg_replace('/\B(?=(\d{3})+(?!\d))/', ' ', $whole).($fraction === '' ? '' : ','.$fraction).' so‘m';
    }

    public static function variantPrice(ProductVariant $variant, ?ProductDiscount $discount, string $base): array
    {
        $price = BigDecimal::of($variant->price_override ?? $base);

        return [(string) $price, (string) $price->minus(OrderPricing::discount($price, 1, $discount))];
    }
}
