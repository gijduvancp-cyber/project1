<?php

namespace Tests\Feature;

use App\Domain\Pos\Offline\Allocations;
use App\Domain\Pos\Offline\DeviceState;
use App\Domain\Pos\Offline\Pairing;
use App\Domain\Pos\Offline\SynchronizeSale;
use App\Domain\Pos\Shifts;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\PosDevice;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OfflinePosTest extends TestCase
{
    public function test_retirement_requires_explicit_reconciliation_and_keeps_physical_stock(): void
    {
        $manager = User::factory()->create(['password' => 'Offline-Manager-Test-42!']);
        $manager->assignRole('super_admin');
        $device = PosDevice::factory()->create();
        $variant = ProductVariant::factory()->create();
        $stock = Inventory::factory()->create(['product_variant_id' => $variant->id, 'quantity' => 5]);
        app(Allocations::class)->add($manager, $device->id, $variant->id, 2);
        $this->artisan('project1:retire-offline', ['--device' => $device->id])->assertFailed();
        self::assertSame(2, $stock->fresh()->offline_allocated_quantity);
        DeviceState::put('lease.'.$device->id, ['actor' => $manager->id]);
        $this->artisan('project1:retire-offline', ['--device' => $device->id,
            '--actor' => $manager->email, '--confirm' => 'RECONCILED-'.$device->id, '--note' => 'Premature'])->assertFailed();
        self::assertSame(2, $stock->fresh()->offline_allocated_quantity);
        DeviceState::delete('lease.'.$device->id);
        $this->artisan('project1:retire-offline', ['--device' => $device->id,
            '--actor' => $manager->email, '--confirm' => 'RECONCILED-'.$device->id, '--note' => 'Device queue and cash verified'])->assertSuccessful();
        self::assertSame(0, $stock->fresh()->offline_allocated_quantity);
        self::assertSame(5, $stock->fresh()->quantity);
        self::assertFalse($device->fresh()->is_active);
    }

    public function test_offline_stock_and_cash_are_posted_once_at_the_frozen_price(): void
    {
        $manager = User::factory()->create(['password' => 'Offline-Manager-Test-42!']);
        $manager->assignRole('super_admin');
        $cashier = User::factory()->create(['password' => 'Offline-Cashier-Test-42!']);
        $cashier->assignRole('cashier');
        $device = PosDevice::factory()->create();
        $shift = app(Shifts::class)->open($cashier, $device->id, '10.00');
        $variant = ProductVariant::factory()->create(['price_override' => '3.00']);
        $balance = Inventory::factory()->create(['product_variant_id' => $variant->id, 'quantity' => 5, 'reserved_quantity' => 1]);

        $this->actingAs($manager, 'web')->get('/pos/offline/manage')->assertStatus(410);
        app(Allocations::class)->add($manager, $device->id, $variant->id, 3);
        self::assertSame(1, $balance->fresh()->available_quantity);
        $secret = str_repeat('a', 64);
        $snapshot = app(Pairing::class)->bootstrap($cashier, $secret);
        $allocation = $snapshot['catalog'][0]['id'];
        $variant->update(['price_override' => '9.00']);

        try {
            app(Shifts::class)->close($cashier, $shift->id, '16.00');
            self::fail('Paired shift must stay open.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('shift', $exception->errors());
        }

        $uuid = (string) Str::uuid();
        $occurred = now()->timestamp;
        $hash = hash('sha256', json_encode([$device->id, $shift->id, $uuid, 1, $occurred, '6.00', [[$allocation, 2]]], JSON_THROW_ON_ERROR));
        $data = [
            'device' => $device->id, 'shift' => $shift->id, 'uuid' => $uuid, 'sequence' => 1, 'occurred' => $occurred,
            'total' => '6.00', 'items' => [['id' => $allocation, 'quantity' => 2]], 'hash' => $hash,
        ];

        $posted = app(SynchronizeSale::class)->run($cashier, $secret, $data);
        self::assertSame('accepted', $posted['state']);
        self::assertSame($posted, app(SynchronizeSale::class)->run($cashier, $secret, $data));
        $order = Order::where('cashier_session_id', $shift->id)->sole();
        self::assertSame($allocation, $order->items()->sole()->offline_allocation_id);
        self::assertSame('6.00', $order->payments()->sole()->amount);
        self::assertSame(3, $balance->fresh()->quantity);
        self::assertSame(1, $balance->fresh()->reserved_quantity);
        self::assertSame(1, $balance->fresh()->offline_allocated_quantity);
        app(Pairing::class)->finish($cashier, $device->id, $shift->id, $secret, 1);
        app(Allocations::class)->release($manager, $allocation);
        app(Shifts::class)->close($cashier, $shift->id, '16.00');
        self::assertSame('16.00', $shift->fresh()->expected_cash);
        self::assertSame(3, $balance->fresh()->quantity);
        self::assertSame(0, $balance->fresh()->offline_allocated_quantity);
    }
}
