<?php

namespace Tests\Feature;

use App\Domain\Orders\FulfillOrder;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\StockReservationStatus;
use App\Filament\Resources\Fulfillment\ViewWebOrder;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerFulfillmentTest extends TestCase
{
    public function test_registration_normalizes_phone_and_login_is_separate_from_staff(): void
    {
        $data = [
            'name' => 'Customer Example', 'phone' => '+998 (90) 000-00-42',
            'password' => 'CustomerPass-123!', 'password_confirmation' => 'CustomerPass-123!',
            'is_active' => false, 'role' => 'super_admin',
        ];
        $this->post('/customer/register', $data)->assertRedirect('/account');
        $user = User::where('phone', '+998900000042')->sole();
        self::assertTrue($user->hasRole('customer'));
        self::assertFalse($user->hasRole('super_admin'));
        self::assertTrue(Hash::check($data['password'], $user->password));
        $this->assertAuthenticatedAs($user, 'customer');
        $this->assertGuest('web');
        $this->get('/account')->assertOk()->assertSee($user->phone);
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->post('/customer/logout')->assertRedirect('/');
        $this->post('/customer/register', [...$data, 'phone' => '+998900000042'])->assertSessionHasErrors('phone');
        $this->post('/customer/register', [...$data, 'phone' => 'bad-phone'])->assertSessionHasErrors('phone');
        $this->post('/customer/login', ['phone' => $data['phone'], 'password' => 'wrong'])->assertSessionHasErrors('phone');
        $this->post('/customer/login', ['phone' => $data['phone'], 'password' => $data['password']])->assertRedirect('/account');
        $this->assertAuthenticatedAs($user, 'customer');
    }

    public function test_checkout_links_only_the_signed_in_customer_and_history_is_private(): void
    {
        $customer = $this->actor('customer');
        $this->actingAs($customer, 'customer');
        [$order] = $this->checkout();
        $foreign = Order::where('order_number', 'DEMO-WEB-001')->firstOrFail();
        self::assertSame($customer->id, $order->customer_id);
        $this->get('/account')->assertOk()->assertSee($order->order_number)->assertDontSee($foreign->order_number);
        $this->get('/account/orders/'.$order->order_number)->assertOk();
        $this->get('/account/orders/'.$foreign->order_number)->assertNotFound();
    }

    public function test_staff_without_order_permission_cannot_access_fulfillment(): void
    {
        $accountant = $this->actor('accountant');
        $this->actingAs($accountant, 'web')->get('/admin/web-orders')->assertForbidden();
    }

    public function test_manager_can_transition_from_filament(): void
    {
        [$order] = $this->checkout();
        $manager = $this->actor('manager');
        $this->actingAs($manager, 'web');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->get('/admin/web-orders')->assertOk();
        $this->get('/admin/web-orders/'.$order->id)->assertOk()->assertSee($order->delivery->phone);

        Livewire::test(ViewWebOrder::class, ['record' => $order->id])->callAction('Confirmed');
        self::assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        self::assertSame($manager->id, $order->statusHistories()->latest('id')->first()->changed_by);
    }

    public function test_cancellation_releases_stock_once_and_invalid_transitions_fail(): void
    {
        [$order, $variant] = $this->checkout();
        $actor = $this->actor('manager');
        $flow = app(FulfillOrder::class);
        $this->invalid(fn () => $flow->transition($actor, $order, OrderStatus::Shipped));
        $flow->transition($actor, $order, OrderStatus::Cancelled);
        $this->invalid(fn () => $flow->transition($actor, $order, OrderStatus::Cancelled));
        self::assertSame(StockReservationStatus::Released, $order->items()->sole()->reservations()->sole()->status);
        self::assertSame(0, $variant->inventory()->sole()->reserved_quantity);
        self::assertSame(5, $variant->inventory()->sole()->quantity);
        self::assertSame(2, $order->statusHistories()->count());
    }

    public function test_dispatch_consumes_stock_and_delivery_records_cash_and_cannot_be_cancelled(): void
    {
        [$order, $variant] = $this->checkout();
        $actor = $this->actor('manager');
        $flow = app(FulfillOrder::class);
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed] as $target) {
            $flow->transition($actor, $order, $target);
        }
        $this->invalid(fn () => $flow->transition($actor, $order, OrderStatus::Cancelled));
        $this->invalid(fn () => $flow->transition($actor, $order, OrderStatus::Completed));
        self::assertSame(OrderPaymentStatus::Paid, $order->fresh()->payment_status);
        self::assertSame($order->total, $order->payments()->sole()->amount);
        self::assertSame(StockReservationStatus::Consumed, $order->items()->sole()->reservations()->sole()->status);
        self::assertSame(3, $variant->inventory()->sole()->quantity);
        self::assertSame(0, $variant->inventory()->sole()->reserved_quantity);
        self::assertSame(-2, $order->items()->sole()->stockMovements()->sole()->quantity_change);
    }

    public function test_expired_order_cannot_confirm_and_can_be_cancelled_without_releasing_twice(): void
    {
        [$order, $variant] = $this->checkout();
        $order->items()->sole()->reservations()->sole()->forceFill(['expires_at' => now()->subMinute()])->save();
        $actor = $this->actor('manager');
        $flow = app(FulfillOrder::class);
        $this->invalid(fn () => $flow->transition($actor, $order, OrderStatus::Confirmed));
        $this->artisan('project1:expire-reservations')->assertSuccessful();
        $flow->transition($actor, $order, OrderStatus::Cancelled);
        self::assertSame(0, $variant->inventory()->sole()->reserved_quantity);
        self::assertSame(5, $variant->inventory()->sole()->quantity);
    }

    public function test_payment_failure_rolls_back_delivery_transition(): void
    {
        [$order] = $this->checkout();
        $actor = $this->actor('manager');
        $flow = app(FulfillOrder::class);
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped] as $target) {
            $flow->transition($actor, $order, $target);
        }
        Payment::creating(fn () => throw new \RuntimeException('Payment write failed'));
        try {
            $flow->transition($actor, $order, OrderStatus::Completed);
            self::fail('Expected the payment write to fail.');
        } catch (\RuntimeException $exception) {
            self::assertSame('Payment write failed', $exception->getMessage());
        }
        self::assertSame(OrderStatus::Shipped, $order->fresh()->status);
        self::assertSame(OrderPaymentStatus::Pending, $order->fresh()->payment_status);
        self::assertNull($order->delivery()->sole()->delivered_at);
        self::assertFalse($order->payments()->exists());
        self::assertSame(4, $order->statusHistories()->count());
    }

    private function checkout(): array
    {
        $variant = ProductVariant::factory()->create();
        $variant->productColor->product->update(['is_published' => true]);
        Inventory::factory()->create(['product_variant_id' => $variant->id, 'quantity' => 5]);
        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 2])->assertRedirect('/cart');
        $this->post('/checkout', [
            'recipient_name' => 'C4 Recipient', 'phone' => '+998900000012',
            'region' => 'Tashkent', 'district' => 'Test District', 'address' => 'Test address',
        ])->assertRedirect('/cart')->assertSessionHasNoErrors();
        $order = Order::whereHas('delivery', fn ($query) => $query->where('recipient_name', 'C4 Recipient'))->sole();

        return [$order, $variant];
    }

    private function actor(string $role): User
    {
        $user = User::factory()->create(['password' => 'Example-Staff-Password-42!']);
        $user->assignRole($role);

        return $user;
    }

    private function invalid(callable $action): void
    {
        try {
            $action();
            self::fail('Expected invalid transition.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('status', $exception->errors());
        }
    }
}
