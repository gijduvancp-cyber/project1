<?php

namespace App\Domain\Catalog;

use App\Enums\ProductDiscountType;
use App\Enums\SettingType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductDiscount;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Setting;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CatalogWriter
{
    public function save(Model $record, array $data): Model
    {
        try {
            return DB::transaction(function () use ($record, $data): Model {
                $record->fill($data);

                if ($record instanceof Brand && $record->exists) {
                    Brand::query()->lockForUpdate()->findOrFail($record->getKey());
                }

                if ($record instanceof Product && $record->brand_id && $record->isDirty('brand_id')) {
                    $brand = Brand::query()->lockForUpdate()->findOrFail($record->brand_id);
                    if (Setting::where('key', $brand->inactiveSettingKey())->lockForUpdate()->first()) {
                        throw ValidationException::withMessages(['brand_id' => 'Choose an active brand.']);
                    }
                }

                if ($record instanceof Category) {
                    $this->validateParent($record);
                }

                if ($record instanceof Product || $record instanceof ProductVariant || $record instanceof ProductDiscount) {
                    $this->validatePricing($record);
                }

                if ($record instanceof ProductImage) {
                    $color = ProductColor::query()->lockForUpdate()->findOrFail($record->product_color_id);
                    if ($record->exists) {
                        $record = $color->images()->lockForUpdate()->findOrFail($record->getKey())->fill($data);
                    }
                    if ($record->is_primary) {
                        $color->images()->whereKeyNot($record->getKey() ?? 0)->where('is_primary', true)->update(['is_primary' => false]);
                    }
                }

                $wasNew = ! $record->exists;
                $record->save();
                if ($wasNew && $record instanceof ProductVariant) {
                    $record->inventory()->create();
                }

                if ($record instanceof Brand && array_key_exists('is_active', $data)) {
                    $key = $record->inactiveSettingKey();
                    if ($data['is_active']) {
                        Setting::where('key', $key)->delete();
                    } else {
                        Setting::updateOrCreate(['key' => $key], ['value' => 'true', 'type' => SettingType::Boolean]);
                    }
                }

                return $record;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            foreach ([
                'uq_variant_color_size' => ['size_id', 'This size already exists for this color.'],
                'uq_variant_sku' => ['sku', 'This SKU is already in use.'],
                'uq_variant_barcode' => ['barcode', 'This barcode is already in use.'],
                'uq_product_color' => ['color_id', 'This color is already on the product.'],
                'uq_products_article' => ['article', 'This article is already in use.'],
                'uq_products_slug' => ['slug', 'This slug is already in use.'],
                'uq_categories_slug' => ['slug', 'This slug is already in use.'],
                'uq_brands_slug' => ['slug', 'This slug is already in use.'],
            ] as $index => [$field, $message]) {
                if (str_contains($exception->errorInfo[2] ?? '', $index)) {
                    throw ValidationException::withMessages([$field => $message]);
                }
            }

            throw $exception;
        }
    }

    private function validateParent(Category $category): void
    {
        $parents = Category::query()->orderBy('id')->lockForUpdate()->pluck('parent_id', 'id');
        $seen = [];
        for ($id = $category->parent_id; $id !== null; $id = $parents[$id]) {
            if ($id === $category->getKey() || isset($seen[$id]) || ! $parents->has($id)) {
                throw ValidationException::withMessages(['parent_id' => 'Choose an existing parent that does not create a cycle.']);
            }
            $seen[$id] = true;
        }
    }

    private function validatePricing(Product|ProductVariant|ProductDiscount $record): void
    {
        $productId = match (true) {
            $record instanceof Product => $record->getKey(),
            $record instanceof ProductVariant => $record->productColor()->value('product_id'),
            default => $record->product_id,
        };

        if ($productId === null) {
            return;
        }

        $product = Product::query()->lockForUpdate()->findOrFail($productId);
        if ($record instanceof ProductDiscount) {
            $value = BigDecimal::of($record->value);
            if ($value->isLessThanOrEqualTo(0) ||
                ($record->type === ProductDiscountType::Percentage && $value->isGreaterThan(100))) {
                throw ValidationException::withMessages(['value' => 'Enter a positive discount, up to 100 for a percentage.']);
            }

            if ($record->ends_at && $record->ends_at <= $record->starts_at) {
                throw ValidationException::withMessages(['ends_at' => 'The end must be after the start.']);
            }

            if ($record->is_active && $product->discounts()->whereKeyNot($record->getKey() ?? 0)
                ->where('is_active', true)
                ->when($record->ends_at, fn ($query, $end) => $query->where('starts_at', '<', $end))
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $record->starts_at))
                ->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['starts_at' => 'This schedule overlaps another active discount.']);
            }
        }

        $base = $record instanceof Product ? $record->base_price : $product->base_price;

        if ($record instanceof ProductDiscount && $record->type === ProductDiscountType::FixedAmount) {
            $prices = $product->variants()->whereNotNull('price_override')
                ->lockForUpdate()->pluck('product_variants.price_override')->prepend($base);
            foreach ($prices as $price) {
                if (BigDecimal::of($record->value)->isGreaterThan($price)) {
                    throw ValidationException::withMessages(['value' => 'The fixed discount must fit the base price and every variant override.']);
                }
            }
        }

        if (! $record instanceof ProductDiscount) {
            $price = $record instanceof ProductVariant ? ($record->price_override ?? $base) : $base;
            $maximum = $product->discounts()->where('type', ProductDiscountType::FixedAmount)
                ->orderByDesc('value')->lockForUpdate()->first()?->value;
            if ($maximum !== null && BigDecimal::of($price)->isLessThan($maximum)) {
                $field = $record instanceof ProductVariant ? 'price_override' : 'base_price';
                throw ValidationException::withMessages([$field => 'This price is below an existing fixed discount.']);
            }
        }
    }
}
