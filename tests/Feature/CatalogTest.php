<?php

namespace Tests\Feature;

use App\Domain\Catalog\CatalogWriter;
use App\Domain\Inventory\ReceiveNewProduct;
use App\Filament\Resources\Catalog\ColorImagesManager;
use App\Filament\Resources\Catalog\ColorVariantsManager;
use App\Filament\Resources\Catalog\EditProduct;
use App\Filament\Resources\Catalog\EditProductColor;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductDiscount;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    private function signIn(string $role): User
    {
        $user = User::factory()->create(['password' => 'Example-Catalog-Password-1!']);
        $user->assignRole($role);
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return $user;
    }

    public function test_manager_can_open_resources_and_create_unbranded_product(): void
    {
        $this->signIn('manager');
        foreach (['categories', 'brands', 'products'] as $resource) {
            $this->get('/admin/catalog/'.$resource)->assertOk();
        }

        $category = Category::factory()->create();
        $data = [
            'request_id' => (string) Str::uuid(),
            'name' => 'Catalog test product',
            'common_price' => '123.45',
            'category_id' => 99999999,
            'brand_id' => null,
            'sizes' => [Size::factory()->create()->id],
            'colors' => [['color_id' => Color::factory()->create()->id, 'quantity' => 2]],
        ];
        $this->rejects('category_id', fn () => app(ReceiveNewProduct::class)->post(auth()->user(), $data));
        $data['category_id'] = $category->id;
        app(ReceiveNewProduct::class)->post(auth()->user(), $data);

        $product = Product::where('name', 'Catalog test product')->firstOrFail();
        self::assertNull($product->brand_id);
        self::assertSame('123.45', $product->base_price);
        $this->get('/admin/catalog/products/'.$product->id.'/edit')->assertOk();
        $color = ProductColor::factory()->for($product)->create();
        $this->get('/admin/catalog/product-colors/'.$color->id.'/edit')->assertOk();
        Livewire::test(EditProduct::class, ['record' => $product->id])->assertOk();
    }

    public function test_color_forms_save_a_variant_and_upload_an_image(): void
    {
        $this->signIn('manager');
        $disk = config('catalog.image_disk');
        Storage::fake($disk);
        $color = ProductColor::factory()->create();
        $size = Size::factory()->create();
        $context = ['ownerRecord' => $color, 'pageClass' => EditProductColor::class];

        $variantForm = Livewire::test(ColorVariantsManager::class, $context);
        $variantForm->callAction(TestAction::make('create')->table(), data: [
            'size_id' => $size->id, 'sku' => 'UI-SKU', 'barcode' => 'UI-BAR', 'is_active' => true,
        ])->assertHasNoActionErrors();
        self::assertSame('UI-SKU', $color->variants()->sole()->sku);

        $variantForm->callAction(TestAction::make('create')->table(), data: [
            'size_id' => $size->id, 'sku' => 'UI-SKU-2', 'barcode' => 'UI-BAR-2', 'is_active' => true,
        ])->assertHasActionErrors(['size_id']);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jC1sAAAAASUVORK5CYII=');
        Livewire::test(ColorImagesManager::class, $context)
            ->callAction(TestAction::make('create')->table(), data: [
                'path' => [UploadedFile::fake()->createWithContent('catalog.png', $png)],
                'is_primary' => true, 'sort_order' => 0,
            ])->assertHasNoActionErrors();
        $image = $color->images()->sole();
        Storage::disk($disk)->assertExists($image->path);
        self::assertStringStartsWith('catalog/colors/', $image->path);
    }

    public function test_accountant_cannot_manage_catalog(): void
    {
        $user = $this->signIn('accountant');
        $product = Product::factory()->create();
        $this->get('/admin/catalog/products/create')->assertForbidden();
        $this->get('/admin/catalog/products/'.$product->id.'/edit')->assertForbidden();
        self::assertFalse($user->can('delete', $product));
        self::assertFalse($user->can('delete', new ProductImage));
    }

    public function test_deactivated_brand_keeps_existing_products_and_blocks_new_assignments(): void
    {
        $brand = Brand::factory()->create();
        $product = Product::factory()->for($brand)->create();
        $writer = app(CatalogWriter::class);
        $writer->save($brand, ['is_active' => false]);

        self::assertFalse(Brand::active()->whereKey($brand->id)->exists());
        self::assertSame($brand->id, $product->fresh()->brand_id);
        $other = Product::factory()->create();
        $this->rejects('brand_id', fn () => $writer->save($other, ['brand_id' => $brand->id]));

        $writer->save($brand, ['is_active' => true]);
        $writer->save($other, ['brand_id' => $brand->id]);
        self::assertSame($brand->id, $other->fresh()->brand_id);
    }

    public function test_category_cycles_are_rejected(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        $this->rejects('parent_id', fn () => app(CatalogWriter::class)->save($parent, ['parent_id' => $child->id]));
        self::assertNull($parent->fresh()->parent_id);
    }

    public function test_color_size_and_identifier_duplicates_return_field_errors(): void
    {
        $variant = ProductVariant::factory()->create();
        $color = $variant->productColor;
        $writer = app(CatalogWriter::class);
        $this->rejects('color_id', fn () => $writer->save(new ProductColor, $color->only('product_id', 'color_id')));
        foreach (['size_id', 'sku', 'barcode'] as $field) {
            $other = ProductVariant::factory()->make(['product_color_id' => $color->id]);
            $this->rejects($field, fn () => $writer->save($other, [$field => $variant->$field]));
        }
        self::assertSame($color->product->base_price, $variant->effective_base_price);
        $writer->save($variant, ['price_override' => '0.00']);
        self::assertSame('0.00', $variant->effective_base_price);
    }

    public function test_schedule_enforces_half_open_ranges_and_exact_price_limits(): void
    {
        $product = Product::factory()->create(['base_price' => '100.01']);
        ProductVariant::factory()->create([
            'product_color_id' => ProductColor::factory()->for($product)->create()->id,
            'price_override' => '50.01',
        ]);
        $writer = app(CatalogWriter::class);
        $data = ['product_id' => $product->id, 'type' => 1, 'value' => '100.00',
            'starts_at' => '2030-01-01 00:00:00', 'ends_at' => '2030-01-02 00:00:00', 'is_active' => true];
        $writer->save(new ProductDiscount, $data);
        $this->rejects('starts_at', fn () => $writer->save(new ProductDiscount, $data));
        $this->rejects('ends_at', fn () => $writer->save(new ProductDiscount, [...$data, 'ends_at' => $data['starts_at']]));
        $this->rejects('value', fn () => $writer->save(new ProductDiscount, [...$data, 'value' => '100.01']));
        $this->rejects('value', fn () => $writer->save(new ProductDiscount, [...$data, 'type' => 2, 'value' => '50.02', 'is_active' => false]));
        $writer->save(new ProductDiscount, [...$data, 'is_active' => false]);
        $writer->save(new ProductDiscount, [...$data, 'type' => 2, 'value' => '50.01', 'starts_at' => $data['ends_at'], 'ends_at' => null]);
        self::assertSame(3, $product->discounts()->count());
    }

    public function test_image_paths_cannot_escape_the_catalog_directory(): void
    {
        $color = ProductColor::factory()->create();
        $writer = app(CatalogWriter::class);
        foreach (['catalog/colors/../../private/secret.png', 'catalog/colors/other/secret.png', 'catalog/colors/file.svg'] as $path) {
            $this->rejects('path', fn () => $writer->save(new ProductImage, [
                'product_color_id' => $color->id, 'path' => $path,
            ]));
        }

        self::assertSame(0, $color->images()->count());
    }

    public function test_images_store_paths_and_primary_selection_is_unique(): void
    {
        Storage::fake(config('catalog.image_disk'));
        $color = ProductColor::factory()->create();
        $writer = app(CatalogWriter::class);
        foreach (['first', 'second'] as $name) {
            $path = 'catalog/colors/'.$name.'.png';
            Storage::disk(config('catalog.image_disk'))->put($path, 'test file');
            $writer->save(new ProductImage, ['product_color_id' => $color->id, 'path' => $path, 'is_primary' => true]);
        }
        self::assertSame('catalog/colors/second.png', $color->images()->where('is_primary', true)->sole()->path);
        self::assertSame(2, $color->images()->count());
    }

    public function test_catalog_never_offers_deletion_of_stocked_variants_or_colors(): void
    {
        $user = $this->signIn('manager');
        $variant = ProductVariant::factory()->create();
        Inventory::factory()->create(['product_variant_id' => $variant->id]);
        self::assertFalse($user->can('delete', $variant));
        self::assertFalse($user->can('delete', $variant->productColor));
    }

    private function rejects(string $field, callable $write): void
    {
        try {
            $write();
            self::fail('Expected a validation error for '.$field);
        } catch (ValidationException $exception) {
            self::assertArrayHasKey($field, $exception->errors());
        }
    }
}
