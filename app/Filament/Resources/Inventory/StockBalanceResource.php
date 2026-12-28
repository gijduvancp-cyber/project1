<?php

namespace App\Filament\Resources\Inventory;

use App\Domain\Reports\ManagementReport;
use App\Filament\Support\AdminUi;
use App\Models\Category;
use App\Models\Color;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Support\Presentation;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockBalanceResource extends Resource
{
    protected static ?string $model = ProductVariant::class;

    protected static ?string $slug = 'stock-balances';

    protected static string|\UnitEnum|null $navigationGroup = 'Ombor';

    protected static ?string $navigationLabel = 'Ombor qoldig‘i';

    private const AVAILABLE = 'COALESCE(inventory.quantity - inventory.reserved_quantity - inventory.offline_allocated_quantity, 0)';

    public static function canViewAny(): bool
    {
        return AdminUi::allows('inventory.manage');
    }

    public static function table(Table $table): Table
    {
        $costs = AdminUi::allows('finance.view');
        $columns = [
            TextColumn::make('productColor.product.name')->label('Mahsulot')->searchable(),
            TextColumn::make('productColor.color.name')->label('Rang'),
            TextColumn::make('size.name')->label('Razmer'),
            TextColumn::make('sku')->label('SKU')->searchable(),
            TextColumn::make('barcode')->label('Shtrix-kod')->searchable(),
            TextColumn::make('physical')->label(__('ui.physical', locale: 'uz'))->sortable(),
            TextColumn::make('reserved')->label(__('ui.reserved', locale: 'uz'))->sortable(),
            TextColumn::make('offline')->label(__('ui.offline_allocated', locale: 'uz'))->sortable(),
            TextColumn::make('available')->label(__('ui.available', locale: 'uz'))->sortable()->badge()
                ->color(fn ($state) => match (true) {
                    $state == 0 => 'danger',
                    $state <= ManagementReport::LOW_STOCK_LIMIT => 'warning',
                    default => 'success',
                }),
        ];
        if ($costs) {
            $columns[] = TextColumn::make('unit_cost')->label('O‘rtacha tannarx')->formatStateUsing(fn ($state) => $state === null ? null : Presentation::money($state));
            $columns[] = TextColumn::make('valuation')->label('Ombor qiymati')->formatStateUsing(fn ($state) => $state === null ? null : Presentation::money($state));
        }

        return $table->modifyQueryUsing(fn (Builder $query) => $query
            ->leftJoin('inventory', 'inventory.product_variant_id', '=', 'product_variants.id')
            ->select('product_variants.*')
            ->selectRaw('COALESCE(inventory.quantity, 0) AS physical, COALESCE(inventory.reserved_quantity, 0) AS reserved, COALESCE(inventory.offline_allocated_quantity, 0) AS offline')
            ->selectRaw(self::AVAILABLE.' AS available')
            ->when($costs, fn (Builder $query) => $query->selectRaw('inventory.average_cost AS unit_cost, inventory.quantity * inventory.average_cost AS valuation'))
            ->with(['productColor.product', 'productColor.color', 'size']))
            ->columns($columns)->filters([
                SelectFilter::make('category')->label('Kategoriya')->options(fn () => Category::orderBy('name')->pluck('name', 'id'))
                    ->searchable()->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($q, $id) => $q->whereHas('productColor.product', fn ($p) => $p->where('category_id', $id)))),
                SelectFilter::make('color')->label('Rang')->options(fn () => Color::orderBy('name')->pluck('name', 'id'))
                    ->searchable()->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($q, $id) => $q->whereHas('productColor', fn ($p) => $p->where('color_id', $id)))),
                SelectFilter::make('size_id')->label('Razmer')->options(fn () => Size::orderBy('sort_order')->pluck('name', 'id'))->searchable(),
                SelectFilter::make('stock')->label('Qoldiq')->options(['zero' => 'Tugagan', 'low' => 'Kam qolgan', 'ok' => 'Yetarli'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'zero' => $query->whereRaw(self::AVAILABLE.' = 0'),
                        'low' => $query->whereRaw(self::AVAILABLE.' BETWEEN 1 AND ?', [ManagementReport::LOW_STOCK_LIMIT]),
                        'ok' => $query->whereRaw(self::AVAILABLE.' > ?', [ManagementReport::LOW_STOCK_LIMIT]),
                        default => $query,
                    }),
            ])->defaultSort('available');
    }

    public static function getPages(): array
    {
        return ['index' => ListStockBalances::route('/')];
    }
}
