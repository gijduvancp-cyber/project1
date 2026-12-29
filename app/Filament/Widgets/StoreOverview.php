<?php

namespace App\Filament\Widgets;

use App\Domain\Reports\ManagementReport;
use App\Domain\Reports\ReportPeriod;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Support\AdminUi;
use App\Models\Order;
use App\Support\Presentation;
use Brick\Math\BigDecimal;
use Filament\Widgets\Widget;

class StoreOverview extends Widget
{
    protected string $view = 'filament.widgets.store-overview';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $now = now(ReportPeriod::TIMEZONE);
        $today = $now->toDateString();
        $monthStart = $now->copy()->startOfMonth();
        $month = ReportPeriod::fromDates($monthStart->toDateString(), $today);
        $day = ReportPeriod::fromDates($today, $today);
        $report = app(ManagementReport::class);
        $stats = $charts = $lists = [];
        $bestSellersHeading = 'O‘tgan oy eng ko‘p sotilgan mahsulotlar';

        if (AdminUi::allows('reports.view')) {
            $stats['Bugungi hisobga olingan savdo'] = Presentation::money($report->totals($day)->amount);
            $stats['Joriy oy hisobga olingan savdo'] = Presentation::money($report->totals($month)->amount);
            $stats['Ombor qiymati'] = Presentation::money($report->inventoryTotals()->valuation);
            $charts['Joriy oy kunlik savdosi'] = $report->byDate($month)->reverse()->pluck('amount', 'period')->all();
            $charts['Oylar bo‘yicha savdo'] = $report->byDate(
                ReportPeriod::fromDates($monthStart->copy()->subMonthsNoOverflow(11)->toDateString(), $today),
                monthly: true,
            )->reverse()->pluck('amount', 'period')->all();
            $charts['Joriy oy savdo kanallari'] = $report->bySource($month)
                ->mapWithKeys(fn ($row) => [AdminUi::label(OrderSource::from($row->source)) => $row->amount])->all();
            $charts[$bestSellersHeading] = $report->bestSellers(
                ReportPeriod::fromDates($monthStart->copy()->subMonthNoOverflow()->toDateString(), $monthStart->copy()->subDay()->toDateString())
            )->take(8)->mapWithKeys(fn ($row) => [$row->name.' #'.$row->id => $row->retained_units])->all();
        }

        if (AdminUi::allows('finance.view')) {
            foreach (['Bugungi qabul qilingan to‘lovlar' => $day, 'Joriy oy qabul qilingan to‘lovlar' => $month] as $label => $period) {
                $stats[$label] = Presentation::money((string) $report->payments($period)->where('status', PaymentStatus::Succeeded->value)
                    ->reduce(fn (BigDecimal $total, $row) => $total->plus($row->amount), BigDecimal::zero()->toScale(2)));
            }
        }

        if (AdminUi::allows('inventory.manage') || AdminUi::allows('reports.view')) {
            $lists['Kam qolgan variantlar'] = collect($report->lowStock()->items())->take(8)
                ->mapWithKeys(fn ($row) => [$row->sku => $row->name.' · '.$row->available])->all();
        }

        if (AdminUi::allows('orders.manage')) {
            $orders = Order::where('source', OrderSource::Website)->whereHas('delivery');
            $stats['Ko‘rib chiqiladigan buyurtmalar'] = (clone $orders)->where('status', OrderStatus::Pending)->count();
            $lists['So‘nggi buyurtmalar'] = $orders->latest('id')->limit(8)->get(['order_number', 'status'])
                ->mapWithKeys(fn ($order) => [$order->order_number => AdminUi::label($order->status)])->all();
        }

        if (AdminUi::allows('pos.sell')) {
            $lists['So‘nggi savdolar'] = Order::where('source', OrderSource::Pos)->whereNotNull('sold_at')
                ->latest('sold_at')->limit(8)->pluck('total', 'order_number')->map(fn ($amount) => Presentation::money($amount))->all();
        }

        return compact('stats', 'charts', 'lists', 'bestSellersHeading');
    }
}
