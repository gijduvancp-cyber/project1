<?php

namespace Tests\Feature;

use App\Domain\Reports\ManagementReport;
use App\Domain\Reports\ReportPeriod;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SalesReturnStatus;
use App\Enums\SalesReturnType;
use App\Filament\Pages\ManagementReports;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\ReturnItem;
use App\Models\SalesReturn;
use App\Models\User;
use Brick\Math\BigDecimal;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ManagementReportTest extends TestCase
{
    public function test_reports_require_the_dedicated_permission(): void
    {
        $staff = $this->staff('warehouse_manager');
        self::assertFalse($staff->can('reports.view'));
        $this->actingAs($staff, 'web')->get('/admin/management-reports')->assertForbidden();
    }

    public function test_authorized_staff_can_filter_report_dates(): void
    {
        $this->actingAs($this->staff('manager'), 'web');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->get('/admin/management-reports')->assertOk()->assertSee('Joriy ombor qoldig‘i');
        $this->sale('2034-02-01 00:00:00', OrderSource::Pos, '12.34');

        Livewire::test(ManagementReports::class)
            ->set('from', '2034-02-01')->set('through', '2034-02-01')->call('applyDates')
            ->assertHasNoErrors()->assertSee('12,34 UZS')
            ->set('through', '2033-01-01')->call('applyDates')->assertHasErrors('through');
    }

    public function test_tashkent_date_range_is_half_open_and_groups_channels_and_months(): void
    {
        $this->sale('2034-01-31 18:59:59.999999', OrderSource::Pos, '1000.00');
        $this->sale('2034-01-31 19:00:00.000000', OrderSource::Pos, '10.11');
        $this->sale('2034-02-02 18:59:59.999999', OrderSource::Website, '20.22');
        $this->sale('2034-02-02 19:00:00.000000', OrderSource::Website, '1000.00');
        $this->sale('2034-02-01 00:00:00', OrderSource::Website, '999.00', OrderStatus::Pending);

        $period = ReportPeriod::fromDates('2034-02-01', '2034-02-02');
        $report = app(ManagementReport::class);
        $totals = $report->totals($period);
        self::assertSame(2, (int) $totals->orders);
        self::assertSame('30.33', $totals->amount);
        $channels = $report->bySource($period)->keyBy('source');
        self::assertSame('10.11', $channels[OrderSource::Pos->value]->amount);
        self::assertSame('20.22', $channels[OrderSource::Website->value]->amount);
        self::assertSame(['2034-02-02', '2034-02-01'], $report->byDate($period)->pluck('period')->all());
        self::assertSame('2034-02', $report->byDate($period, monthly: true)->sole()->period);
    }

    public function test_payment_breakdown_uses_actual_records_and_independent_payment_dates(): void
    {
        $pos = $this->sale('2034-02-01 10:00:00', OrderSource::Pos, '100.00');
        $web = $this->sale('2034-02-01 10:00:00', OrderSource::Website, '80.00');
        Payment::factory()->for($pos)->create(['method' => PaymentMethod::Card, 'status' => PaymentStatus::Succeeded, 'amount' => '20.01', 'paid_at' => '2034-02-03 10:00:00']);
        Payment::factory()->for($pos)->create(['method' => PaymentMethod::Card, 'status' => PaymentStatus::Succeeded, 'amount' => '30.02', 'paid_at' => '2034-02-03 11:00:00']);
        Payment::factory()->for($web)->create(['method' => PaymentMethod::Cash, 'status' => PaymentStatus::Pending, 'amount' => '55.00', 'created_at' => '2034-02-03 14:00:00']);
        Payment::factory()->for($web)->create(['status' => PaymentStatus::Succeeded, 'amount' => '25.00', 'paid_at' => '2034-02-03 19:00:00']);

        $rows = app(ManagementReport::class)->payments(ReportPeriod::fromDates('2034-02-03', '2034-02-03'))->keyBy('source');
        self::assertCount(2, $rows);
        self::assertSame(PaymentMethod::Card->value, (int) $rows[3]->method);
        self::assertSame(PaymentStatus::Succeeded->value, (int) $rows[3]->status);
        self::assertSame('50.03', $rows[3]->amount);
        self::assertSame(2, (int) $rows[3]->payments);
        self::assertSame(PaymentStatus::Pending->value, (int) $rows[1]->status);
        self::assertSame('55.00', $rows[1]->amount);
    }

    public function test_best_sellers_exclude_returned_units_and_no_charge_replacements(): void
    {
        $order = $this->sale('2034-02-01 10:00:00', OrderSource::Pos, '50.00', OrderStatus::PartiallyReturned);
        $item = OrderItem::factory()->for($order)->create(['quantity' => 5, 'unit_price' => '10.00', 'total' => '50.00']);
        $replacement = $this->sale('2034-02-01 12:00:00', OrderSource::Admin, '0.00');
        OrderItem::factory()->for($replacement)->create(['quantity' => 2, 'unit_price' => '0.00', 'total' => '0.00']);
        $return = SalesReturn::factory()->for($order)->create([
            'replacement_order_id' => $replacement->id, 'status' => SalesReturnStatus::Completed, 'type' => SalesReturnType::Exchange,
        ]);
        $line = new ReturnItem;
        $line->forceFill([
            'return_id' => $return->id, 'order_id' => $order->id, 'order_item_id' => $item->id,
            'quantity' => 2, 'condition' => 1,
        ])->save();

        $report = app(ManagementReport::class);
        $period = ReportPeriod::fromDates('2034-02-01', '2034-02-01');
        self::assertSame(1, (int) $report->totals($period)->orders);
        self::assertSame(3, (int) $report->bestSellers($period)->sole()->retained_units);
        $variant = $report->bestSellers($period, byVariant: true)->sole();
        self::assertSame($item->sku, $variant->sku);
        self::assertSame(3, (int) $variant->retained_units);
    }

    public function test_inventory_valuation_and_low_stock_include_correct_quantities(): void
    {
        $report = app(ManagementReport::class);
        $before = $report->inventoryTotals();
        $low = ProductVariant::factory()->create();
        Inventory::factory()->create(['product_variant_id' => $low->id, 'quantity' => 7, 'reserved_quantity' => 2, 'offline_allocated_quantity' => 1, 'average_cost' => '1.123456']);
        $empty = ProductVariant::factory()->create();
        $inactive = ProductVariant::factory()->create(['is_active' => false]);
        Inventory::factory()->create(['product_variant_id' => $inactive->id, 'quantity' => 3, 'average_cost' => '0.100001']);

        $after = $report->inventoryTotals();
        self::assertSame((int) $before->physical_units + 10, (int) $after->physical_units);
        self::assertSame((int) $before->sellable_units + 4, (int) $after->sellable_units);
        self::assertSame('8.164195', (string) BigDecimal::of($after->valuation)->minus($before->valuation));
        self::assertSame((int) $before->low_stock_count + 2, (int) $after->low_stock_count);
        $rows = collect($report->lowStock()->items())->keyBy('sku');
        self::assertSame(4, (int) $rows[$low->sku]->available);
        self::assertSame(0, (int) $rows[$empty->sku]->available);
        self::assertFalse($rows->has($inactive->sku));
    }

    private function sale(string $soldAt, OrderSource $source, string $amount, OrderStatus $status = OrderStatus::Completed): Order
    {
        $order = Order::factory()->create(['source' => $source, 'status' => $status, 'subtotal' => $amount, 'total' => $amount]);
        // Preserve microseconds in the DATETIME(6) boundary fixtures.
        DB::table('orders')->where('id', $order->id)->update(['sold_at' => $soldAt]);

        return $order;
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create(['password' => 'Example-Staff-Password-42!']);
        $user->assignRole($role);

        return $user;
    }
}
