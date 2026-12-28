<?php

namespace Tests\Feature;

use App\Casts\BinaryUuid;
use App\Enums\OrderStatus;
use App\Models\CashierSession;
use App\Models\CashRegister;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\PosDevice;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use PHPUnit\Framework\TestCase;

class ModelFoundationTest extends TestCase
{
    private ConnectionInterface $db;

    protected function setUp(): void
    {
        parent::setUp();

        if (getenv('APP_ENV') !== 'testing' || ! preg_match('/_(ci|test)$/', (string) getenv('DB_DATABASE'))) {
            self::markTestSkipped('Requires a dedicated testing database.');
        }

        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        $this->db = $app->make('db')->connection();
        $this->db->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            $this->db->rollBack();
            restore_error_handler();
            restore_exception_handler();
        }

        parent::tearDown();
    }

    public function test_seeded_uuid_and_polymorphic_references(): void
    {
        $product = Product::where('article', 'DEMO-TS-001')->firstOrFail();
        $movement = StockMovement::where('reference_type', 'stock_receipt_item')->firstOrFail();
        $uuid = $movement->uuid;

        self::assertSame($movement->id, StockMovement::byUuid($uuid)->firstOrFail()->id);
        self::assertSame('stock_receipt_item', $movement->reference->getMorphClass());
        self::assertSame($product->id, $product->auditLogs()->firstOrFail()->subject->id);
        self::assertSame($product->id, $product->variants()->firstOrFail()->productColor->product_id);
        self::assertSame('user', $product->auditLogs()->firstOrFail()->actor->getMorphClass());
    }

    public function test_available_stock_uses_all_three_quantities(): void
    {
        $variant = ProductVariant::where('sku', 'DEMO-TS-WH-M')->firstOrFail();
        $inventory = $variant->inventory;
        self::assertInstanceOf(Inventory::class, $inventory);
        self::assertSame($inventory->quantity - $inventory->reserved_quantity - $inventory->offline_allocated_quantity, $inventory->available_quantity);

        $inventory->reserved_quantity = $inventory->quantity;
        $inventory->save();
        self::assertFalse(ProductVariant::inStock()->whereKey($variant->id)->exists());
    }

    public function test_order_enum_cast_and_uuid_uniqueness(): void
    {
        $order = Order::where('order_number', 'DEMO-WEB-001')->firstOrFail();
        self::assertSame(OrderStatus::Pending, $order->status);
        self::assertSame($order->id, Order::byUuid($order->uuid)->firstOrFail()->id);
        self::assertSame(16, strlen(BinaryUuid::encode($order->uuid)));
    }

    public function test_generated_uuid_persists_and_duplicate_is_rejected(): void
    {
        $register = CashRegister::factory()->create();
        $explicitUuid = '12345678-1234-5678-9abc-0123456789ab';
        $device = PosDevice::factory()->create(['cash_register_id' => $register->id, 'uuid' => $explicitUuid]);

        self::assertSame($explicitUuid, $device->uuid);
        self::assertSame($device->uuid, PosDevice::byUuid($device->uuid)->firstOrFail()->uuid);

        $this->expectException(QueryException::class);
        PosDevice::factory()->create(['cash_register_id' => $register->id, 'uuid' => $device->uuid]);
    }

    public function test_inventory_primary_key_and_shared_relationship(): void
    {
        $variant = ProductVariant::where('sku', 'DEMO-TS-BK-S')->firstOrFail();
        self::assertSame('product_variant_id', $variant->inventory->getKeyName());
        self::assertFalse($variant->inventory->getIncrementing());
        self::assertSame($variant->id, $variant->inventory->getKey());
    }

    public function test_cashier_session_factory_respects_composite_register_device_key(): void
    {
        $session = CashierSession::factory()->create();

        self::assertSame($session->cash_register_id, $session->posDevice->cash_register_id);
        self::assertSame('0.00', $session->opening_cash);
    }

    public function test_refund_composite_key_rejects_payment_from_another_order(): void
    {
        $sale = Order::where('order_number', 'DEMO-POS-001')->firstOrFail();
        $otherOrder = Order::where('order_number', 'DEMO-WEB-001')->firstOrFail();

        $this->expectException(QueryException::class);
        $this->db->table('refunds')->insert([
            'uuid' => BinaryUuid::encode('12345678-1234-5678-9abc-0123456789ab'),
            'payment_id' => $sale->payments()->firstOrFail()->id,
            'order_id' => $otherOrder->id,
            'amount' => '1.00',
        ]);
    }

    public function test_seeded_spatie_user_alias_resolves_roles_without_admin_access(): void
    {
        $cashier = User::where('email', 'cashier@example.invalid')->firstOrFail();

        self::assertSame('user', $cashier->getMorphClass());
        self::assertTrue($cashier->hasRole('cashier'));
        self::assertFalse($cashier->is_active);
        self::assertFalse($cashier->hasPermissionTo('admin.access', 'web'));
    }

    public function test_order_date_scope_converts_business_timezone_to_utc(): void
    {
        $from = CarbonImmutable::parse('2024-01-01 05:00:00', 'Asia/Tashkent');
        $to = $from->addMinute();

        self::assertSame(
            ['2024-01-01 00:00:00.000000', '2024-01-01 00:01:00.000000'],
            Order::betweenDates($from, $to)->getBindings(),
        );
    }
}
