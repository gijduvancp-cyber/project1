<?php

namespace Tests\Feature;

use App\Domain\Inventory\PostStockReceipt;
use App\Enums\StockMovementType;
use App\Enums\StockReceiptStatus;
use App\Filament\Resources\Inventory\CreateStockReceipt;
use App\Models\Category;
use App\Models\Color;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use App\Models\StockReceiptItem;
use App\Models\Supplier;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class StockReceiptTest extends TestCase
{
    public function test_warehouse_staff_can_post_and_view_receipt_in_filament(): void
    {
        $actor = $this->staff('warehouse_manager');
        $this->actingAs($actor);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->get('/admin/inventory/stock-receipts')->assertOk();
        $this->get('/admin/inventory/stock-receipts/create')->assertOk();
        $data = [
            'request_id' => (string) Str::uuid(),
            'name' => 'Sinov kiyim',
            'category_id' => Category::factory()->create()->id,
            'sizes' => [Size::factory()->create()->id, Size::factory()->create()->id],
            'common_price' => '150000',
            'colors' => [['color_id' => Color::factory()->create()->id, 'quantity' => 2]],
        ];
        Repeater::fake();

        Livewire::test(CreateStockReceipt::class)->fillForm($data)
            ->call('create')->assertHasNoFormErrors();

        $receipt = StockReceipt::byUuid($data['request_id'])->sole();
        self::assertSame(StockReceiptStatus::Received, $receipt->status);
        self::assertSame($actor->id, $receipt->received_by);
        self::assertNull($receipt->total_cost);
        self::assertNull($receipt->items()->sole()->unit_cost);
        self::assertSame(2, $receipt->items()->sole()->productVariant->productColor->variants()->count());
        $this->get('/admin/inventory/stock-receipts/'.$receipt->id)->assertOk()->assertSee('Sinov kiyim');
        self::assertFalse($actor->can('update', $receipt));
        self::assertFalse($actor->can('delete', $receipt));
    }

    public function test_staff_without_inventory_permission_cannot_post_or_access_receipts(): void
    {
        $actor = $this->staff('accountant');
        $this->actingAs($actor);
        $this->get('/admin/inventory/stock-receipts')->assertForbidden();
        $this->get('/admin/inventory/stock-receipts/create')->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(PostStockReceipt::class)->post($actor, []);
    }

    public function test_receipts_create_inventory_and_preserve_allocations_when_recalculating_cost(): void
    {
        $variant = ProductVariant::factory()->create();
        $actor = $this->staff('manager');
        $data = $this->receipt($variant);
        $poster = app(PostStockReceipt::class);
        $first = $poster->post($actor, $data);
        $inventory = $variant->inventory()->sole();
        self::assertSame(2, $inventory->quantity);
        self::assertSame('10.125000', $inventory->average_cost);

        $inventory->forceFill(['reserved_quantity' => 1, 'offline_allocated_quantity' => 1])->save();
        $second = $poster->post($actor, [...$data, 'reference_number' => 'C2-SECOND', 'items' => [
            ['product_variant_id' => $variant->id, 'quantity' => 1, 'unit_cost' => '0'],
        ]]);

        $inventory->refresh();
        self::assertSame(3, $inventory->quantity);
        self::assertSame(1, $inventory->reserved_quantity);
        self::assertSame(1, $inventory->offline_allocated_quantity);
        self::assertSame('6.750000', $inventory->average_cost);
        self::assertSame('0.00', $second->total_cost);

        $item = $first->items()->sole();
        $movement = $item->stockMovements()->sole();
        self::assertSame(StockMovementType::Receipt, $movement->type);
        self::assertSame(2, $movement->quantity_change);
        self::assertSame($item->id, $movement->reference->id);
        self::assertSame($actor->id, $movement->user_id);
    }

    public function test_rejects_invalid_and_duplicate_input_without_stock_side_effects(): void
    {
        $actor = $this->staff('manager');
        $variant = ProductVariant::factory()->create();
        $data = $this->receipt($variant);
        $poster = app(PostStockReceipt::class);
        $line = $data['items'][0];

        $this->rejects('items', fn () => $poster->post($actor, [...$data, 'items' => []]));
        $this->rejects('items.0.quantity', fn () => $poster->post($actor, [...$data, 'items' => [[...$line, 'quantity' => 0]]]));
        $this->rejects('items.0.unit_cost', fn () => $poster->post($actor, [...$data, 'items' => [[...$line, 'unit_cost' => '-1']]]));
        $this->rejects('items.0.unit_cost', fn () => $poster->post($actor, [...$data, 'items' => [[...$line, 'unit_cost' => '0.0000001']]]));
        $this->rejects('items.0.product_variant_id', fn () => $poster->post($actor, [...$data, 'items' => [$line, $line]]));
        self::assertFalse($variant->inventory()->exists());

        $poster->post($actor, $data);
        $this->rejects('reference_number', fn () => $poster->post($actor, $data));
        self::assertSame(2, $variant->inventory()->sole()->quantity);
    }

    public function test_later_line_failure_rolls_back_receipt_all_lines_movements_and_stock(): void
    {
        $actor = $this->staff('manager');
        $first = ProductVariant::factory()->create();
        $second = ProductVariant::factory()->create();
        Inventory::factory()->create(['product_variant_id' => $second->id, 'quantity' => 4294967295]);
        $data = $this->receipt($first);
        $data['items'][] = ['product_variant_id' => $second->id, 'quantity' => 1, 'unit_cost' => '1.50'];
        $itemCount = StockReceiptItem::count();
        $movementCount = StockMovement::count();

        $this->rejects('items.1.quantity', fn () => app(PostStockReceipt::class)->post($actor, $data));

        self::assertFalse(StockReceipt::where('reference_number', 'C2-TEST')->exists());
        self::assertFalse($first->inventory()->exists());
        self::assertSame(4294967295, $second->inventory()->sole()->quantity);
        self::assertSame($itemCount, StockReceiptItem::count());
        self::assertSame($movementCount, StockMovement::count());
    }

    private function receipt(ProductVariant $variant): array
    {
        return [
            'supplier_id' => Supplier::factory()->create()->id,
            'reference_number' => 'C2-TEST',
            'received_at' => '2025-08-01 12:00:00',
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 2, 'unit_cost' => '10.125']],
        ];
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create(['password' => 'Receipt-Test-Password-42!']);
        $user->assignRole($role);

        return $user;
    }

    private function rejects(string $field, callable $post): void
    {
        try {
            $post();
            self::fail('Expected receipt validation to fail.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey($field, $exception->errors());
        }
    }
}
