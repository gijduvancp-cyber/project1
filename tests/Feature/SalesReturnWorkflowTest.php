<?php

namespace Tests\Feature;

use App\Domain\Orders\FulfillOrder;
use App\Domain\Orders\PlaceOrder;
use App\Domain\Returns\PostSalesReturn;
use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Filament\Resources\Returns\CreateReturn;
use App\Models\CashierSession;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\SalesReturn;
use App\Models\StockMovement;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class SalesReturnWorkflowTest extends TestCase
{
    public function test_staff_without_returns_permission_cannot_list_or_post(): void
    {
        $actor = $this->staff('accountant');
        $this->actingAs($actor)->get('/admin/returns')->assertForbidden();
        $this->expectException(AuthorizationException::class);
        app(PostSalesReturn::class)->post($actor, []);
    }

    public function test_manager_posts_return_in_filament_and_views_immutable_history(): void
    {
        [$order] = $this->sale();
        $manager = $this->staff('manager');
        $this->actingAs($manager);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->get('/admin/returns')->assertOk();
        $this->get('/admin/returns/create')->assertOk();

        $data = $this->data($order);
        $restore = Repeater::fake();
        try {
            Livewire::test(CreateReturn::class)->fillForm($data)->call('create')->assertHasNoFormErrors();
        } finally {
            $restore();
        }

        $return = SalesReturn::byUuid($data['uuid'])->sole();
        self::assertSame($manager->id, $return->processed_by);
        $this->get('/admin/returns/'.$return->id)->assertOk()->assertSee($order->order_number);
        self::assertFalse($manager->can('delete', $return));
        self::assertFalse($manager->can('update', $return));
    }

    public function test_partial_returns_restore_only_sellable_stock_and_prevent_replays_and_excess(): void
    {
        [$order, $variant] = $this->sale();
        $inventory = $variant->inventory()->sole();
        $inventory->average_cost = '10.000000';
        $inventory->save();
        $actor = $this->staff('manager');
        $writer = app(PostSalesReturn::class);
        $data = $this->data($order);
        $zero = $data;
        $zero['items'][0]['quantity'] = 0;
        $this->rejects('items.0.quantity', fn () => $writer->post($actor, $zero));
        $this->rejects('items.0.order_item_id', fn () => $writer->post($actor, [...$data, 'items' => [$data['items'][0], $data['items'][0]]]));

        $return = $writer->post($actor, $data);
        self::assertSame(OrderStatus::PartiallyReturned, $order->fresh()->status);
        self::assertSame(4, $inventory->fresh()->quantity);
        self::assertSame('8.500000', $inventory->fresh()->average_cost);
        $movement = StockMovement::where('reference_type', 'return_item')->where('reference_id', $return->items()->sole()->id)->sole();
        self::assertSame(StockMovementType::Return, $movement->type);
        self::assertSame('4.000000', $movement->unit_cost);
        $this->rejects('items', fn () => $writer->post($actor, $data));

        $damaged = $this->data($order, 2);
        $tooMany = $damaged;
        $tooMany['items'][0]['quantity'] = 2;
        $this->rejects('items.0.quantity', fn () => $writer->post($actor, $tooMany));
        $second = $writer->post($actor, $damaged);
        self::assertFalse($second->items()->sole()->restock);
        self::assertSame(OrderStatus::Returned, $order->fresh()->status);
        self::assertSame(4, $inventory->fresh()->quantity);
        self::assertSame(2, $order->items()->sole()->quantity);
    }

    public function test_exchange_respects_available_stock_and_posts_a_linked_replacement_once(): void
    {
        [$order, $original] = $this->sale();
        $replacement = $this->variant();
        $inventory = $replacement->inventory()->sole();
        $inventory->reserved_quantity = 5;
        $inventory->save();
        $actor = $this->staff('manager');
        $writer = app(PostSalesReturn::class);
        $data = [...$this->data($order), 'type' => 2, 'replacement_variant_id' => $replacement->id];
        $this->rejects('replacement_variant_id', fn () => $writer->post($actor, $data));
        self::assertSame(3, $original->inventory()->sole()->quantity);
        self::assertFalse($order->returns()->exists());

        $inventory->reserved_quantity = 4;
        $inventory->save();
        $return = $writer->post($actor, $data);
        self::assertSame(4, $inventory->fresh()->quantity);
        self::assertSame(4, $inventory->fresh()->reserved_quantity);
        self::assertSame(4, $original->inventory()->sole()->quantity);
        $item = $return->replacementOrder->items()->sole();
        self::assertSame($replacement->id, $item->product_variant_id);
        self::assertSame(-1, $item->stockMovements()->sole()->quantity_change);
        self::assertSame('0.00', $return->replacementOrder->total);
        $this->rejects('items', fn () => $writer->post($actor, $data));
        self::assertSame(4, $inventory->fresh()->quantity);
    }

    public function test_exchange_rolls_back_replacement_when_return_stock_overflows(): void
    {
        [$order, $original] = $this->sale();
        $replacement = $this->variant();
        $original->inventory()->update(['quantity' => 4294967295]);
        $orderCount = Order::count();
        $movementCount = StockMovement::count();
        $data = [...$this->data($order), 'type' => 2, 'replacement_variant_id' => $replacement->id];
        $actor = $this->staff('manager');
        $this->rejects('items', fn () => app(PostSalesReturn::class)->post($actor, $data));
        self::assertSame(5, $replacement->inventory()->sole()->quantity);
        self::assertSame($orderCount, Order::count());
        self::assertSame($movementCount, StockMovement::count());
        self::assertFalse($order->returns()->exists());
    }

    public function test_dispatched_cod_return_reduces_remaining_cash_at_delivery(): void
    {
        $variant = $this->variant();
        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 2])->assertRedirect();
        $this->post('/checkout', [
            'recipient_name' => 'C5 Recipient', 'phone' => '+998900000015',
            'region' => 'Tashkent', 'district' => 'Test District', 'address' => 'Test address',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $order = Order::whereHas('delivery', fn ($query) => $query->where('recipient_name', 'C5 Recipient'))->sole();
        $actor = $this->staff('manager');
        $flow = app(FulfillOrder::class);
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped] as $target) {
            $flow->transition($actor, $order, $target);
        }

        $return = app(PostSalesReturn::class)->post($actor, $this->data($order));
        self::assertSame('10.00', $return->total_amount);
        self::assertSame(OrderStatus::Shipped, $order->fresh()->status);
        $flow->transition($actor, $order, OrderStatus::Completed);
        self::assertSame('10.00', $order->payments()->sole()->amount);
        self::assertSame(OrderStatus::PartiallyReturned, $order->fresh()->status);
    }

    private function sale(): array
    {
        $variant = $this->variant();
        $cashier = $this->staff('super_admin');
        $shift = CashierSession::factory()->create(['cashier_id' => $cashier->id]);
        $order = app(PlaceOrder::class)->sell($cashier, [
            'shift_id' => $shift->id,
            'request_id' => (string) Str::uuid(),
            'method' => 1, 'items' => [['product_variant_id' => $variant->id, 'quantity' => 2]],
        ]);

        return [$order, $variant];
    }

    private function variant(): ProductVariant
    {
        $variant = ProductVariant::factory()->create(['price_override' => '10.00']);
        $variant->productColor->product->update(['is_published' => true]);
        Inventory::factory()->create(['product_variant_id' => $variant->id, 'quantity' => 5, 'average_cost' => '4.00']);

        return $variant;
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create(['password' => 'Example-Staff-Password-42!']);
        $user->assignRole($role);

        return $user;
    }

    private function data(Order $order, int $condition = 1): array
    {
        return [
            'uuid' => (string) Str::uuid(), 'order_id' => $order->id, 'type' => 1, 'reason' => 'Fit issue',
            'items' => [['order_item_id' => $order->items()->sole()->id, 'quantity' => 1, 'condition' => $condition]],
        ];
    }

    private function rejects(string $field, callable $action): void
    {
        try {
            $action();
            self::fail('Expected return validation to fail.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey($field, $exception->errors());
        }
    }
}
