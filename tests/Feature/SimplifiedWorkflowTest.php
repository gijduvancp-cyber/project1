<?php

namespace Tests\Feature;

use App\Domain\Inventory\ReceiveNewProduct;
use App\Domain\Orders\PlaceOrder;
use App\Domain\Pos\Offline\Allocations;
use App\Domain\Storefront\PublicCatalog;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Color;
use App\Models\Order;
use App\Models\PosDevice;
use App\Models\Product;
use App\Models\ProductDiscount;
use App\Models\Size;
use App\Models\StockReceipt;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SimplifiedWorkflowTest extends TestCase
{
    private function input(int $quantity = 2): array
    {
        return [
            'request_id' => (string) Str::uuid(), 'name' => 'Rang qoldig‘i sinovi',
            'category_id' => Category::factory()->create()->id,
            'sizes' => [Size::factory()->create()->id, Size::factory()->create()->id],
            'common_price' => '100000.00',
            'colors' => [['color_id' => Color::factory()->create()->id, 'quantity' => $quantity, 'price' => '120000.00']],
        ];
    }

    private function manager(): User
    {
        $user = User::factory()->create(['password' => 'Example-Strong-Password-42!']);
        $user->assignRole('manager');

        return $user;
    }

    public function test_color_stock_is_shared_and_unknown_cost_is_not_zero(): void
    {
        $actor = $this->manager();
        $data = $this->input();
        $receipt = app(ReceiveNewProduct::class)->post($actor, $data);
        $product = $receipt->items()->firstOrFail()->productVariant->productColor->product;
        $variants = $product->variants()->with('inventory')->get();

        self::assertCount(2, $variants);
        self::assertSame($variants[0]->pool_variant_id, $variants[1]->pool_variant_id);
        self::assertSame(2, $variants[0]->inventory->quantity);
        self::assertSame(2, $variants[1]->inventory->quantity);
        self::assertSame('120000.00', $variants[0]->effective_base_price);
        self::assertNull($variants[0]->inventory->average_cost);
        self::assertNull($receipt->total_cost);
        self::assertNull($receipt->items()->sole()->unit_cost);
        self::assertSame(1, StockReceipt::byUuid($data['request_id'])->count());

        $again = app(ReceiveNewProduct::class)->post($actor, $data);
        self::assertSame($receipt->id, $again->id);
        self::assertSame(1, Product::where('name', $data['name'])->count());
    }

    public function test_common_price_uses_product_fallback_for_each_size(): void
    {
        $data = $this->input();
        unset($data['colors'][0]['price']);
        $receipt = app(ReceiveNewProduct::class)->post($this->manager(), $data);
        $variants = $receipt->items()->firstOrFail()->productVariant->productColor->variants()->with('productColor.product')->get();

        foreach ($variants as $variant) {
            self::assertNull($variant->price_override);
            self::assertSame('100000.00', $variant->effective_base_price);
        }
    }

    public function test_storefront_visibility_uses_one_available_unit_across_sizes(): void
    {
        $receipt = app(ReceiveNewProduct::class)->post($this->manager(), $this->input());
        $product = $receipt->items()->firstOrFail()->productVariant->productColor->product;
        $inventory = $product->variants()->firstOrFail()->inventory;
        foreach ([2 => true, 1 => true, 0 => false] as $available => $visible) {
            $inventory->forceFill(['reserved_quantity' => 2 - $available])->save();
            self::assertSame($visible, PublicCatalog::cards(['q' => $product->name])->whereKey($product->id)->exists());
            self::assertSame($visible, PublicCatalog::cards(['category' => $product->category_id])->whereKey($product->id)->exists());
            self::assertSame($visible, PublicCatalog::products()->whereKey($product->id)->exists());
            $this->get('/products/'.$product->slug)->assertStatus($visible ? 200 : 404);
        }
        $inventory->forceFill(['reserved_quantity' => 0, 'offline_allocated_quantity' => 2])->save();
        self::assertFalse(PublicCatalog::products()->whereKey($product->id)->exists());
    }

    public function test_catalog_search_treats_sql_wildcards_as_literal_text(): void
    {
        $receipt = app(ReceiveNewProduct::class)->post($this->manager(), $this->input());
        $product = $receipt->items()->firstOrFail()->productVariant->productColor->product;

        self::assertFalse(PublicCatalog::cards(['q' => '%'])->whereKey($product->id)->exists());
        self::assertFalse(PublicCatalog::cards(['q' => '_'])->whereKey($product->id)->exists());
        self::assertTrue(PublicCatalog::cards(['q' => 'Rang'])->whereKey($product->id)->exists());
    }

    public function test_catalog_price_projection_uses_current_discount_only(): void
    {
        $receipt = app(ReceiveNewProduct::class)->post($this->manager(), $this->input());
        $product = $receipt->items()->firstOrFail()->productVariant->productColor->product;
        ProductDiscount::create([
            'product_id' => $product->id, 'type' => 2, 'value' => '20000.00',
            'starts_at' => now('UTC')->subDays(3), 'ends_at' => now('UTC')->subDay(), 'is_active' => true,
        ]);
        ProductDiscount::create([
            'product_id' => $product->id, 'type' => 2, 'value' => '10000.00',
            'starts_at' => now('UTC')->subHour(), 'ends_at' => null, 'is_active' => true,
        ]);

        $card = PublicCatalog::cards()->whereKey($product->id)->firstOrFail();
        self::assertSame('120000.00', $card->store_original);
        self::assertSame('110000.00', $card->store_price);
        self::assertTrue(PublicCatalog::cards(['sale' => true])->whereKey($product->id)->exists());
    }

    public function test_catalog_cheapest_price_respects_color_and_price_filters(): void
    {
        $data = $this->input();
        $firstColorId = $data['colors'][0]['color_id'];
        $data['colors'][] = [
            'color_id' => Color::factory()->create()->id, 'quantity' => 2, 'price' => '90000.00',
        ];
        $receipt = app(ReceiveNewProduct::class)->post($this->manager(), $data);
        $product = $receipt->items()->firstOrFail()->productVariant->productColor->product;

        self::assertSame('90000.00', PublicCatalog::cards()->whereKey($product->id)->firstOrFail()->store_price);
        self::assertSame('120000.00', PublicCatalog::cards(['color' => $firstColorId])->whereKey($product->id)->firstOrFail()->store_price);
        self::assertSame('120000.00', PublicCatalog::cards(['min' => '110000.00'])->whereKey($product->id)->firstOrFail()->store_price);
        self::assertFalse(PublicCatalog::cards(['max' => '80000.00'])->whereKey($product->id)->exists());
    }

    public function test_checkout_cannot_reserve_two_sizes_from_one_unit(): void
    {
        $receipt = app(ReceiveNewProduct::class)->post($this->manager(), $this->input(1));
        $variants = $receipt->items()->firstOrFail()->productVariant->productColor->variants()->get();
        $token = (string) Str::uuid();
        $cart = (new Cart)->forceFill(['session_token' => $token]);
        $cart->save();
        foreach ($variants as $variant) {
            $cart->items()->make(['product_variant_id' => $variant->id])->forceFill(['quantity' => 1])->save();
        }
        $ordersBefore = Order::count();
        $contact = ['recipient_name' => 'Test Customer', 'phone' => '+12025550123',
            'region' => 'Test', 'district' => 'Test', 'address' => 'Test address'];
        try {
            app(PlaceOrder::class)->checkout($token, $contact);
            self::fail('Shared color pool should reject the second size.');
        } catch (ValidationException) {
            self::assertSame(1, $variants[0]->inventory()->sole()->quantity);
            self::assertSame(0, $variants[0]->inventory()->sole()->reserved_quantity);
            self::assertSame($ordersBefore, Order::count());
        }
    }

    public function test_pos_sale_and_offline_allocations_share_the_color_limit(): void
    {
        $manager = $this->manager();
        $receipt = app(ReceiveNewProduct::class)->post($manager, $this->input(1));
        $variants = $receipt->items()->firstOrFail()->productVariant->productColor->variants()->get();
        $cashier = User::factory()->create(['password' => 'Example-Strong-Password-42!']);
        $cashier->assignRole('cashier');
        $ordersBefore = Order::count();

        try {
            app(PlaceOrder::class)->sell($cashier, [
                'method' => 1, 'request_id' => (string) Str::uuid(),
                'items' => [
                    ['product_variant_id' => $variants[0]->id, 'quantity' => 1],
                    ['product_variant_id' => $variants[1]->id, 'quantity' => 1],
                ],
            ]);
            self::fail('POS must reject two sizes against one color unit.');
        } catch (ValidationException) {
            self::assertSame($ordersBefore, Order::count());
            self::assertSame(1, $variants[0]->inventory()->sole()->quantity);
        }

        $admin = User::factory()->create(['password' => 'Example-Strong-Password-42!']);
        $admin->assignRole('super_admin');
        $device = PosDevice::factory()->create();
        app(Allocations::class)->add($admin, $device->id, $variants[0]->id, 1);
        try {
            app(Allocations::class)->add($admin, $device->id, $variants[1]->id, 1);
            self::fail('Offline allocation must share the color pool.');
        } catch (ValidationException) {
            self::assertSame(1, $variants[0]->inventory()->sole()->offline_allocated_quantity);
        }
    }

    public function test_invalid_image_cannot_leave_product_or_receipt(): void
    {
        $data = $this->input();
        $data['colors'][0]['images'] = ['catalog/colors/missing.jpg'];
        $before = Product::count();
        $receipts = StockReceipt::count();
        $this->expectException(ValidationException::class);
        try {
            app(ReceiveNewProduct::class)->post($this->manager(), $data);
        } finally {
            self::assertSame($before, Product::count());
            self::assertSame($receipts, StockReceipt::count());
        }
    }

    public function test_cashier_can_enter_admin_but_not_inventory_or_reports(): void
    {
        $cashier = User::factory()->create(['password' => 'Example-Strong-Password-42!']);
        $cashier->assignRole('cashier');
        $this->actingAs($cashier);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        self::assertTrue($cashier->canAccessPanel(Filament::getPanel('admin')));
        $this->get('/admin/sales/create')->assertOk();
        $this->get('/admin/inventory/stock-receipts/create')->assertForbidden();
        $this->get('/admin/management-reports')->assertForbidden();
        $this->get('/admin/returns')->assertForbidden();
    }
}
