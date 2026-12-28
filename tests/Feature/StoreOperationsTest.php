<?php

namespace Tests\Feature;

use App\Domain\Operations\Drawer;
use App\Domain\Operations\Settlements;
use App\Domain\Orders\PlaceOrder;
use App\Domain\Returns\PostSalesReturn;
use App\Enums\OrderPaymentStatus;
use App\Models\CashierSession;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StoreOperationsTest extends TestCase
{
    public function test_partial_cash_refund_is_bounded_and_counted_once(): void
    {
        $manager = User::factory()->create(['password' => 'Ops-CI-Password-42!']);
        $manager->assignRole('super_admin');
        $this->actingAs($manager, 'web')->get('/admin/store-operations/expenses')->assertOk();
        $shift = CashierSession::factory()->create(['cashier_id' => $manager->id, 'opening_cash' => '50.00']);
        $variant = ProductVariant::factory()->create(['price_override' => '10.00']);
        Inventory::factory()->create(['product_variant_id' => $variant->id, 'quantity' => 3]);

        $order = app(PlaceOrder::class)->sell($manager, [
            'shift_id' => $shift->id, 'request_id' => (string) Str::uuid(), 'method' => 1,
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 2]],
        ]);
        $return = app(PostSalesReturn::class)->post($manager, [
            'uuid' => (string) Str::uuid(), 'order_id' => $order->id, 'type' => 1, 'reason' => 'Fixture',
            'items' => [['order_item_id' => $order->items()->sole()->id, 'quantity' => 1, 'condition' => 1]],
        ]);
        $service = app(Settlements::class);
        $data = ['payment' => $order->payments()->sole()->id, 'request_id' => (string) Str::uuid(),
            'amount' => '7.50', 'confirmed' => true, 'shift' => $shift->id];
        $service->refund($manager, $return->id, $data);
        $service->refund($manager, $return->id, $data);
        self::assertSame(1, $return->refunds()->count());
        self::assertSame('62.50', (string) Drawer::expected($shift));
        self::assertSame(OrderPaymentStatus::PartiallyRefunded, $order->fresh()->payment_status);
        $this->expectException(ValidationException::class);
        $service->refund($manager, $return->id, array_replace($data, ['request_id' => (string) Str::uuid(), 'amount' => '2.51']));
    }
}
