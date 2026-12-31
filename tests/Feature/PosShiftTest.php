<?php

namespace Tests\Feature;

use App\Domain\Orders\PlaceOrder;
use App\Models\CashierSession;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PosShiftTest extends TestCase
{
    public function test_one_online_cashier_flow_posts_multiple_lines_once_without_shift(): void
    {
        $cashier = User::factory()->create(['password' => 'Cashier-Integration-42!']);
        $cashier->assignRole('cashier');
        $this->actingAs($cashier, 'web');
        $this->get('/admin/sales/create')->assertOk();
        $this->get('/admin/inventory/stock-receipts')->assertForbidden();
        $this->get('/pos')->assertRedirect('/admin/sales/create');
        $this->post('/pos/shifts', ['cash' => '5.00'])->assertStatus(410);
        $this->postJson('/pos/sales', [])->assertStatus(410);
        $this->postJson('/pos/offline/sync', [])->assertStatus(410);

        $first = ProductVariant::factory()->create(['barcode' => '000123', 'price_override' => '10.01']);
        $second = ProductVariant::factory()->create(['barcode' => '000124', 'price_override' => '5.00']);
        $firstStock = Inventory::factory()->create(['product_variant_id' => $first->id, 'quantity' => 4]);
        $secondStock = Inventory::factory()->create(['product_variant_id' => $second->id, 'quantity' => 3]);
        $payload = ['request_id' => (string) Str::uuid(), 'method' => 1,
            'items' => [
                ['product_variant_id' => $first->id, 'quantity' => 2],
                ['product_variant_id' => $second->id, 'quantity' => 1],
            ], 'tender' => '30.00'];
        $sale = app(PlaceOrder::class)->sell($cashier, $payload);
        self::assertSame($sale->id, app(PlaceOrder::class)->sell($cashier, $payload)->id);
        self::assertSame(1, Order::where('created_by', $cashier->id)->count());
        self::assertSame('25.02', $sale->total);
        self::assertNull($sale->cashier_session_id);
        self::assertNull($sale->payments()->sole()->cashier_session_id);
        self::assertSame(2, $firstStock->fresh()->quantity);
        self::assertSame(2, $secondStock->fresh()->quantity);
        self::assertSame(2, StockMovement::whereIn('product_variant_id', [$first->id, $second->id])->count());
        $this->withSession(['cashier.sale_request_id' => $payload['request_id']])
            ->get('/admin/sales/create')->assertRedirect('/admin/sales/'.$sale->id);
        $this->get('/admin/sales/create?new=1')->assertOk();
        $this->get(route('pos.receipt', $sale->order_number))->assertOk()->assertSee('Fiskal chek emas.');
    }

    public function test_rejected_stock_or_reused_request_cannot_duplicate_sale(): void
    {
        $cashier = User::factory()->create(['password' => 'Cashier-Integration-42!']);
        $cashier->assignRole('cashier');
        $variant = ProductVariant::factory()->create(['price_override' => '10.00']);
        $stock = Inventory::factory()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);
        $payload = ['request_id' => (string) Str::uuid(), 'method' => 1,
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 1]]];
        $sale = app(PlaceOrder::class)->sell($cashier, $payload);
        try {
            app(PlaceOrder::class)->sell($cashier, array_replace($payload, ['items' => [['product_variant_id' => $variant->id, 'quantity' => 2]]]));
            self::fail('A request ID cannot be reused for a different basket.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('request_id', $exception->errors());
        }
        try {
            app(PlaceOrder::class)->sell($cashier, array_replace($payload, ['request_id' => (string) Str::uuid()]));
            self::fail('Stock must be rechecked for a new sale.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('items.0.quantity', $exception->errors());
        }
        self::assertSame(1, Order::where('created_by', $cashier->id)->count());
        self::assertSame(1, Payment::where('order_id', $sale->id)->count());
        self::assertSame(0, $stock->fresh()->quantity);
    }

    public function test_terminal_sale_requires_confirmed_exact_amount(): void
    {
        $cashier = User::factory()->create(['password' => 'Cashier-Integration-42!']);
        $cashier->assignRole('cashier');
        $variant = ProductVariant::factory()->create(['price_override' => '11.50']);
        $stock = Inventory::factory()->create(['product_variant_id' => $variant->id, 'quantity' => 2]);
        $payload = ['request_id' => (string) Str::uuid(), 'method' => 2,
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 1]], 'expected_total' => '11.50'];
        try {
            app(PlaceOrder::class)->sell($cashier, $payload);
            self::fail('An unconfirmed terminal amount cannot be posted.');
        } catch (ValidationException) {
            self::assertSame(0, Order::where('created_by', $cashier->id)->count());
        }
        try {
            app(PlaceOrder::class)->sell($cashier, [...$payload, 'card_collected' => true, 'expected_total' => '10.00']);
            self::fail('A stale terminal amount cannot be posted.');
        } catch (ValidationException) {
            self::assertSame(2, $stock->fresh()->quantity);
        }
        $sale = app(PlaceOrder::class)->sell($cashier, [...$payload, 'card_collected' => true]);
        self::assertSame('11.50', $sale->payments()->sole()->amount);
        self::assertNull($sale->payments()->sole()->cashier_session_id);
        self::assertSame(1, $stock->fresh()->quantity);
    }

    public function test_historical_sale_keeps_its_shift_link_and_receipt(): void
    {
        $cashier = User::factory()->create(['password' => 'Cashier-Integration-42!']);
        $cashier->assignRole('cashier');
        $shift = CashierSession::factory()->create(['cashier_id' => $cashier->id]);
        $variant = ProductVariant::factory()->create(['price_override' => '10.00']);
        Inventory::factory()->create(['product_variant_id' => $variant->id, 'quantity' => 2]);
        $sale = app(PlaceOrder::class)->sell($cashier, ['request_id' => (string) Str::uuid(), 'method' => 1,
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 1]]]);
        $sale->forceFill(['cashier_session_id' => $shift->id])->save();
        $sale->payments()->sole()->forceFill(['cashier_session_id' => $shift->id])->save();
        $this->actingAs($cashier, 'web')->get(route('pos.receipt', $sale->order_number))->assertOk()->assertSee($shift->cashRegister->name);
    }
}
