<?php

namespace Tests\Feature;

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
        $variant = ProductVariant::factory()->create(['price_override' => '10.00']);
        Inventory::factory()->create(['product_variant_id' => $variant->id, 'quantity' => 3]);

        $order = app(PlaceOrder::class)->sell($manager, [
            'request_id' => (string) Str::uuid(), 'method' => 1,
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 2]],
        ]);
        $return = app(PostSalesReturn::class)->post($manager, [
            'uuid' => (string) Str::uuid(), 'order_id' => $order->id, 'type' => 1, 'reason' => 'Fixture',
            'items' => [['order_item_id' => $order->items()->sole()->id, 'quantity' => 1, 'condition' => 1]],
        ]);
        $service = app(Settlements::class);
        $data = ['payment' => $order->payments()->sole()->id, 'request_id' => (string) Str::uuid(),
            'amount' => '7.50', 'confirmed' => true];
        $service->refund($manager, $return->id, $data);
        $service->refund($manager, $return->id, $data);
        self::assertSame(1, $return->refunds()->count());
        self::assertNull($return->refunds()->sole()->cashier_session_id);
        $historicalShift = CashierSession::factory()->create(['cashier_id' => $manager->id]);
        $return->refunds()->sole()->forceFill(['cashier_session_id' => $historicalShift->id])->save();
        $service->refund($manager, $return->id, $data);
        self::assertSame($historicalShift->id, $return->refunds()->sole()->cashier_session_id);
        self::assertSame(OrderPaymentStatus::PartiallyRefunded, $order->fresh()->payment_status);
        $this->expectException(ValidationException::class);
        $service->refund($manager, $return->id, array_replace($data, ['request_id' => (string) Str::uuid(), 'amount' => '2.51']));
    }
}
