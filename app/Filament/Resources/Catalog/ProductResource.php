<?php

namespace App\Filament\Resources\Catalog;

use App\Domain\Catalog\CatalogWriter;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Presentation;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\LazyCollection;

class ProductResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Ombor';

    protected static ?string $navigationLabel = 'Barcha mahsulotlar';

    protected static ?string $model = Product::class;

    protected static ?string $modelLabel = 'mahsulot';

    protected static ?string $pluralModelLabel = 'Mahsulotlar';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Mahsulot ma’lumotlari')->columns(2)->schema([
                TextInput::make('name')->label('Nomi')->required()->maxLength(255),
                TextInput::make('slug')->required()->maxLength(191)->alphaDash()->ascii()->unique(ignoreRecord: true),
                TextInput::make('article')->label('Artikul')->required()->maxLength(64)->ascii()->unique(ignoreRecord: true),
                Select::make('category_id')->label('Kategoriya')->options(fn () => Category::orderBy('name')->pluck('name', 'id'))->searchable()->exists('categories', 'id')->required(),
                Select::make('brand_id')->label('Brend')->options(fn (?Product $record) => Brand::query()->where(fn ($query) => $query->active()->when($record?->brand_id, fn ($query, $brandId) => $query->orWhere('id', $brandId)))->orderBy('name')->pluck('name', 'id'))->searchable()->exists('brands', 'id'),
                Textarea::make('description')->maxLength(16000)->columnSpanFull(),
            ]),
            Section::make('Narx')->schema([CatalogFields::money('base_price')->label('Asosiy narx (UZS)')->required()]),
            Section::make('Rang va razmerlar')->visibleOn('create')->schema(VariantBatch::fields()),
            Section::make('Holat va nashr')->columns(2)->schema([
                Toggle::make('is_active')->label('Faol')->default(true),
                Toggle::make('is_published')->label('Nashr qilingan')->default(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query) => $query->with(['category', 'brand'])
            ->withCount('variants')
            ->addSelect([
                'available_stock' => self::stock(),
                'primary_image_path' => DB::table('product_images')->join('product_colors', 'product_colors.id', '=', 'product_images.product_color_id')
                    ->whereColumn('product_colors.product_id', 'products.id')->where('product_images.is_primary', true)
                    ->orderBy('product_images.id')->limit(1)->select('product_images.path'),
            ]))->columns([
                ImageColumn::make('primary_image_path')->label('Rasm')->disk(config('catalog.image_disk')),
                TextColumn::make('name')->label('Nomi')->searchable()->sortable(),
                TextColumn::make('article')->label('Artikul')->searchable(),
                TextColumn::make('category.name')->label('Kategoriya'),
                TextColumn::make('brand.name')->label('Brend'),
                TextColumn::make('base_price')->label('Narx')->formatStateUsing(fn ($state) => $state === null ? null : Presentation::money($state))->sortable(),
                TextColumn::make('variants_count')->label('Variantlar')->sortable(),
                TextColumn::make('available_stock')->label(__('ui.available', locale: 'uz'))->sortable(),
                TextColumn::make('catalog_visibility')->label('Katalog holati')
                    ->getStateUsing(fn (Product $record): string => match (true) {
                        ! $record->is_active => 'Mahsulot faol emas',
                        ! $record->is_published => 'Nashr qilinmagan',
                        ! $record->category?->is_active => 'Kategoriya faol emas',
                        (int) $record->available_stock < 1 => 'Rang qoldig‘i tugagan',
                        default => 'Ko‘rinadi',
                    })->badge()->color(fn (Product $record): string => $record->is_active && $record->is_published
                        && $record->category?->is_active && (int) $record->available_stock > 0 ? 'success' : 'warning'),
                IconColumn::make('is_active')->label('Faol')->boolean(),
                IconColumn::make('is_published')->label('Nashr')->boolean(),
                TextColumn::make('updated_at')->label('Yangilangan')->dateTime(timezone: 'Asia/Tashkent')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])->filters([
                SelectFilter::make('category')->label('Kategoriya')->relationship('category', 'name')->searchable(),
                SelectFilter::make('brand')->label('Brend')->relationship('brand', 'name')->searchable(),
                TernaryFilter::make('is_active')->label('Faol'),
                TernaryFilter::make('is_published')->label('Nashr qilingan'),
                TernaryFilter::make('stock')->label('Mavjud qoldiq')->queries(
                    true: fn (Builder $query) => $query->where(self::stock(), '>', 0),
                    false: fn (Builder $query) => $query->where(self::stock(), '=', 0),
                ),
            ])->defaultSort('updated_at', 'desc')->recordActions([EditAction::make()->label('Tahrirlash')])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::statusAction('activate', 'Faollashtirish', 'is_active', true),
                    self::statusAction('deactivate', 'Faolsizlantirish', 'is_active', false),
                    self::statusAction('publish', 'Nashr qilish', 'is_published', true),
                    self::statusAction('unpublish', 'Nashrdan olish', 'is_published', false),
                ]),
            ]);
    }

    private static function statusAction(string $name, string $label, string $field, bool $value): BulkAction
    {
        return BulkAction::make($name)->label($label)
            ->requiresConfirmation()->authorizeIndividualRecords('update')
            ->chunkSelectedRecords(100)->deselectRecordsAfterCompletion()
            ->action(function (LazyCollection|Collection $records) use ($field, $value): void {
                foreach ($records as $record) {
                    Gate::authorize('update', $record);
                    app(CatalogWriter::class)->save($record, [$field => $value]);
                }
            });
    }

    private static function stock(): Builder
    {
        return ProductVariant::query()->join('product_colors', 'product_colors.id', '=', 'product_variants.product_color_id')
            ->join('inventory', 'inventory.product_variant_id', '=', 'product_variants.pool_variant_id')
            ->whereColumn('product_colors.product_id', 'products.id')
            ->whereExists(fn ($active) => $active->selectRaw('1')->from('product_variants as active_variant')
                ->whereColumn('active_variant.product_color_id', 'product_colors.id')->where('active_variant.is_active', true))
            ->whereColumn('product_variants.id', 'product_variants.pool_variant_id')
            ->selectRaw('COALESCE(SUM(inventory.quantity - inventory.reserved_quantity - inventory.offline_allocated_quantity), 0)');
    }

    public static function getRelations(): array
    {
        return [ProductColorsManager::class, ProductDiscountsManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListProducts::route('/'), 'create' => CreateProduct::route('/create'), 'edit' => EditProduct::route('/{record}/edit')];
    }
}
