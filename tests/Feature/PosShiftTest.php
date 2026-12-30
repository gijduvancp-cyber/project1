<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\PosDevice;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class PosShiftTest extends TestCase
{
    public function test_cashier_owns_shift_and_replay_after_close_reuses_original_sale(): void
    {
        $cashier = User::factory()->create(['password' => 'Cashier-Integration-42!']);
        $cashier->assignRole('cashier');
        $this->actingAs($cashier, 'web');
        $this->get('/admin')->assertOk();
        $this->get('/admin/inventory/stock-receipts')->assertForbidden();
        $this->get('/pos')->assertOk();

        $device = PosDevice::factory()->create();
        $this->post('/pos/shifts', ['device' => $device->id, 'cash' => '5.00'])->assertRedirect('/pos');
        $shift = $cashier->cashierSessions()->sole();
        $variant = ProductVariant::factory()->create(['barcode' => '000123', 'price_override' => '10.01']);
        $stock = Inventory::factory()->create(['product_variant_id' => $variant->id, 'quantity' => 4]);
        $this->getJson('/pos/variants?q=000123&exact=1')->assertOk()->assertJsonPath('0.id', $variant->id);
        $this->getJson('/pos/variants?q=123&exact=1')->assertExactJson([]);
        $payload = [
            'shift_id' => $shift->id, 'request_id' => (string) Str::uuid(), 'method' => 1,
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 2]],
            'expected_total' => '20.02', 'tender' => '30.00',
        ];
        $posted = $this->postJson('/pos/sales', $payload)->assertOk();
        $this->post("/pos/shifts/{$shift->id}/close", ['cash' => '25.02'])->assertRedirect('/pos/history');
        $this->postJson('/pos/sales', $payload)->assertExactJson($posted->json());
        $this->postJson('/pos/sales', array_replace($payload, ['request_id' => (string) Str::uuid()]))
            ->assertUnprocessable()->assertJsonValidationErrors('shift_id');

        $order = Order::where('created_by', $cashier->id)->sole();
        self::assertSame($shift->id, $order->payments()->sole()->cashier_session_id);
        self::assertSame(2, $stock->fresh()->quantity);
        self::assertSame('25.02', $shift->fresh()->expected_cash);
        $this->get($posted->json('receipt'))->assertOk()->assertSee('Fiskal chek emas.');
    }
}
