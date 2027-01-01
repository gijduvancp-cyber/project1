<?php

namespace App\Domain\Inventory;

use App\Domain\Catalog\CatalogWriter;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\StockReceipt;
use App\Models\User;
use App\Support\CatalogImagePath;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ReceiveNewProduct
{
    public function __construct(private readonly PostStockReceipt $receipts, private readonly CatalogWriter $catalog) {}

    public function post(User $actor, array $input): StockReceipt
    {
        Gate::forUser($actor)->authorize('create', StockReceipt::class);

        $data = Validator::make($input, [
            'request_id' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'sizes' => ['required', 'array', 'min:1', 'max:30'],
            'sizes.*' => ['required', 'integer', 'distinct', 'exists:sizes,id'],
            'common_price' => ['nullable', 'regex:/\A[0-9]{1,16}(?:\.[0-9]{1,2})?\z/'],
            'colors' => ['required', 'array', 'min:1', 'max:30'],
            'colors.*.color_id' => ['required', 'integer', 'distinct', 'exists:colors,id'],
            'colors.*.quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'colors.*.price' => ['nullable', 'regex:/\A[0-9]{1,16}(?:\.[0-9]{1,2})?\z/'],
            'colors.*.images' => ['nullable', 'array', 'max:6'],
            'colors.*.images.*' => ['required', 'string', 'max:512'],
        ])->validate();

        $data['colors'] = array_values($data['colors']);
        $data['sizes'] = array_values($data['sizes']);

        foreach ($data['colors'] as $key => $color) {
            if (! isset($color['price']) && ! isset($data['common_price'])) {
                throw ValidationException::withMessages(["colors.{$key}.price" => 'Umumiy yoki rang narxini kiriting.']);
            }
            foreach ($color['images'] ?? [] as $path) {
                $disk = Storage::disk(config('catalog.image_disk'));
                if (! CatalogImagePath::valid($path) || ! $disk->exists($path)
                    || $disk->size($path) > 5 * 1024 * 1024
                    || ! in_array($disk->mimeType($path), ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    throw ValidationException::withMessages(["colors.{$key}.images" => 'Rasm yuklanmagan yoki formati mos emas.']);
                }
            }
        }

        $hash = hash('sha256', json_encode(collect($data)->except('request_id')->all(), JSON_THROW_ON_ERROR), true);

        return DB::transaction(function () use ($actor, $data, $hash): StockReceipt {
            User::query()->lockForUpdate()->findOrFail($actor->id);
            $existing = StockReceipt::byUuid($data['request_id'])->lockForUpdate()->first();
            if ($existing) {
                if ($existing->intake_hash === $hash) {
                    return $existing;
                }
                throw ValidationException::withMessages(['request_id' => 'Bu so‘rov raqami boshqa kirimga tegishli.']);
            }

            $identifier = (string) Str::ulid();
            $base = $data['common_price'] ?? $data['colors'][array_key_first($data['colors'])]['price'];
            $product = $this->catalog->save(new Product, [
                'name' => $data['name'], 'category_id' => $data['category_id'],
                'brand_id' => $data['brand_id'] ?? null, 'slug' => 'adet-'.strtolower($identifier),
                'article' => 'AD-'.$identifier, 'base_price' => $base,
                'is_active' => true, 'is_published' => true,
            ]);
            $lines = [];
            foreach ($data['colors'] as $position => $color) {
                $productColor = $product->productColors()->create([
                    'color_id' => $color['color_id'], 'sort_order' => $position,
                ]);
                foreach (array_values($color['images'] ?? []) as $imagePosition => $path) {
                    ProductImage::create([
                        'product_color_id' => $productColor->id, 'path' => $path,
                        'sort_order' => $imagePosition, 'is_primary' => $imagePosition === 0,
                    ]);
                }
                $first = null;
                $colorPrice = $color['price'] ?? $data['common_price'] ?? null;
                $override = BigDecimal::of($colorPrice)->isEqualTo($base) ? null : $colorPrice;
                foreach ($data['sizes'] as $sizeId) {
                    $variantId = (string) Str::ulid();
                    $variant = $this->catalog->save(new ProductVariant, [
                        'product_color_id' => $productColor->id, 'size_id' => $sizeId,
                        'sku' => 'AD-'.$variantId, 'barcode' => 'AD'.$variantId,
                        'price_override' => $override,
                        'is_active' => true,
                    ]);
                    $first ??= $variant;
                }
                $lines[] = ['product_variant_id' => $first->id, 'quantity' => $color['quantity'], 'unit_cost' => null];
            }
            $receipt = $this->receipts->post($actor, [
                'request_id' => $data['request_id'], 'received_at' => now('UTC')->format('Y-m-d H:i:s'),
                'items' => $lines,
            ]);
            $receipt->forceFill(['intake_hash' => $hash])->save();

            return $receipt;
        }, 3);
    }
}
