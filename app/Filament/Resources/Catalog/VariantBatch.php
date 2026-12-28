<?php

namespace App\Filament\Resources\Catalog;

use App\Domain\Catalog\CatalogWriter;
use App\Models\Product;
use App\Models\ProductVariant;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class VariantBatch
{
    public static function fields(): array
    {
        return [
            CatalogFields::money('common_price')->label('Umumiy variant narxi (UZS)'),
            Repeater::make('variant_rows')->label('Rang va razmer kombinatsiyalari')
                ->helperText('Faqat kerakli kombinatsiyalarni qo‘shing. SKU yoki shtrix-kodni bo‘sh qoldirsangiz, tizim yaratadi.')
                ->defaultItems(0)->maxItems(100)->columns(3)->columnSpanFull()->schema([
                    CatalogFields::color()->label('Rang'), CatalogFields::size()->label('Razmer'),
                    TextInput::make('sku')->label('SKU')->ascii()->maxLength(64),
                    TextInput::make('barcode')->label('Shtrix-kod')->regex('/\A[ -~]+\z/')->maxLength(64),
                    CatalogFields::money('price_override')->label('Variant narxi (UZS)'),
                ]),
        ];
    }

    /** The caller owns the transaction for the entire batch. */
    public static function save(Product $product, array $data, string $path): void
    {
        $rows = $data['variant_rows'] ?? [];
        if ($rows === []) {
            return;
        }

        Gate::authorize('update', $product);
        Gate::authorize('create', ProductVariant::class);
        $product = Product::query()->lockForUpdate()->findOrFail($product->id);
        $writer = app(CatalogWriter::class);

        foreach ($rows as $key => $row) {
            $color = $product->productColors()->firstOrCreate(['color_id' => $row['color_id']]);
            try {
                $writer->save(new ProductVariant, [
                    'product_color_id' => $color->id,
                    'size_id' => $row['size_id'],
                    'sku' => filled($row['sku'] ?? null) ? $row['sku'] : 'SKU-'.Str::ulid(),
                    'barcode' => filled($row['barcode'] ?? null) ? $row['barcode'] : 'P1'.Str::ulid(),
                    'price_override' => $row['price_override'] ?? $data['common_price'] ?? null,
                    'is_active' => true,
                ]);
            } catch (ValidationException $exception) {
                $errors = [];
                foreach ($exception->errors() as $field => $messages) {
                    $errors["{$path}.variant_rows.{$key}.{$field}"] = $messages;
                }
                throw ValidationException::withMessages($errors);
            }
        }
    }
}
