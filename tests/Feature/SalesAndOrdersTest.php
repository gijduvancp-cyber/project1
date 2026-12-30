<?php

namespace Tests\Feature;

use App\Domain\Orders\PlaceOrder;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockReservationStatus;
use App\Filament\Resources\Sales\CreateSale;
use App\Models\CashierSession;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class SalesAndOrdersTest extends TestCase
{
    public function test_authorized_staff_posts_a_sale_from_filament(): void
    {
        $actor = $this->actor('super_admin');
        $this->actingAs($actor);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $variant = $this->variant();
        $variant->productColor->product->discounts()->create([
            'type' => 1, 'value' => '12.50', 'starts_at' => now()->subDay(), 'is_active' => true,
        ]);
        $this->get('/admin/sales')->assertOk();
        $this->get('/admin/sales/create')->assertOk();
        $restore = Repeater::fake();
        try {
            Livewire::test(CreateSale::class)->fillForm($this->sale($actor, $variant, 2))
                ->call('create')->assertHasNoFormErrors();
        } finally {
            $restore();
        }

        $order = Order::where('created_by', $actor->id)->sole();
        self::assertSame(OrderStatus::Completed, $order->status);
        self::assertSame('17.55', $order->total);
        self::assertSame('2.51', $order->items()->sole()->discount_amount);
        self::assertSame(PaymentStatus::Succeeded, $order->payments()->sole()->status);
        self::assertSame(3, $variant->inventory()->sole()->quantity);
        self::assertSame(-2, $order->items()->sole()->stockMovements()->sole()->quantity_change);
        $this->get('/admin/sales/'.$order->id)->assertOk();
        self::assertFalse($actor->can('delete', $order));
    }

    public function test_staff_needs_pos_permission_and_panel_access(): void
    {
        $this->actingAs($this->actor('manager'))->get('/admin/sales/create')->assertForbidden();
        $cashier = $this->actor('cashier');
        self::assertTrue($cashier->can('pos.sell'));
        self::assertTrue($cashier->can('create', Order::class));
        $this->actingAs($cashier)->get('/admin/sales/create')->assertOk();
    }

    public function test_guest_checkout_and_expiry_protect_stock_from_competing_sales(): void
    {
        $variant = $this->variant();
        $this->get('/')->assertOk()->assertSee($variant->productColor->product->name);
        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 4])->assertRedirect('/cart');
        $this->get('/cart')->assertOk();
        $contact = [
            'recipient_name' => 'Guest Shopper', 'phone' => '+998900000000',
            'region' => 'Tashkent', 'district' => 'Test District', 'address' => 'Test address',
        ];
        $this->post('/checkout', $contact)->assertRedirect('/cart')->assertSessionHas('order_confirmation');
        $order = Order::whereHas('delivery', fn ($query) => $query->where('recipient_name', 'Guest Shopper'))->sole();
        self::assertNull($order->customer_id);
        self::assertSame(OrderPaymentStatus::Pending, $order->payment_status);
        self::assertSame($contact['phone'], $order->delivery->phone);
        $this->post('/checkout', $contact)->assertSessionHasErrors('items');
        $inventory = $variant->inventory()->sole();
        self::assertSame(5, $inventory->quantity);
        self::assertSame(4, $inventory->reserved_quantity);

        $actor = $this->actor('super_admin');
        try {
            app(PlaceOrder::class)->sell($actor, $this->sale($actor, $variant, 2));
            self::fail('Reserved units must be unavailable to a sale.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('items.0.quantity', $exception->errors());
        }

        $reservation = $order->items()->sole()->reservations()->sole();
        $reservation->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->artisan('project1:expire-reservations')->assertSuccessful();
        $this->artisan('project1:expire-reservations')->assertSuccessful();
        self::assertSame(StockReservationStatus::Expired, $reservation->fresh()->status);
        self::assertSame(0, $inventory->fresh()->reserved_quantity);
        self::assertSame(5, $inventory->fresh()->quantity);
        app(PlaceOrder::class)->sell($actor, $this->sale($actor, $variant, 2));
        self::assertSame(3, $inventory->fresh()->quantity);
    }

    public function test_failed_payment_write_rolls_back_order_movements_and_stock(): void
    {
        $variant = $this->variant();
        $actor = $this->actor('super_admin');
        $movements = StockMovement::count();
        // Fail after the order, lines, movements and stock updates have been written.
        Payment::creating(function (): void {
            throw new \RuntimeException('Payment write interrupted.');
        });

        try {
            app(PlaceOrder::class)->sell($actor, $this->sale($actor, $variant, 1));
            self::fail('Expected the payment write to fail.');
        } catch (\RuntimeException $exception) {
            self::assertSame('Payment write interrupted.', $exception->getMessage());
        }

        self::assertSame(5, $variant->inventory()->sole()->quantity);
        self::assertSame($movements, StockMovement::count());
        self::assertFalse(Order::where('created_by', $actor->id)->exists());
    }

    private function actor(string $role): User
    {
        $user = User::factory()->create(['password' => 'Demo-Sales-Test-42!']);
        $user->assignRole($role);
        if ($role === 'super_admin') {
            CashierSession::factory()->create(['cashier_id' => $user->id]);
        }

        return $user;
    }

    private function variant(): ProductVariant
    {
        $variant = ProductVariant::factory()->create(['price_override' => '10.03']);
        $variant->productColor->product->update(['is_published' => true]);
        Inventory::factory()->create(['product_variant_id' => $variant->id, 'quantity' => 5, 'average_cost' => '3.50']);

        return $variant;
    }

    private function sale(User $actor, ProductVariant $variant, int $quantity): array
    {
        return ['method' => 1, 'request_id' => (string) Str::uuid(),
            'shift_id' => $actor->cashierSessions()->open()->value('id'),
            'items' => [['product_variant_id' => $variant->id, 'quantity' => $quantity]]];
    }
}
