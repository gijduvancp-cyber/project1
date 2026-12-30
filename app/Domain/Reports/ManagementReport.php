<?php

namespace App\Domain\Reports;

use App\Enums\OrderStatus;
use App\Enums\SalesReturnStatus;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ManagementReport
{
    public const LOW_STOCK_LIMIT = 5;

    private const AVAILABLE = '(COALESCE(inventory.quantity, 0) - COALESCE(inventory.reserved_quantity, 0) - COALESCE(inventory.offline_allocated_quantity, 0))';

    public function totals(ReportPeriod $period): object
    {
        return $this->fulfilled($period)->selectRaw('COUNT(*) AS orders, COALESCE(SUM(orders.total), 0.00) AS amount')->first();
    }

    public function bySource(ReportPeriod $period): Collection
    {
        return $this->fulfilled($period)->select('orders.source')
            ->selectRaw('COUNT(*) AS orders, SUM(orders.total) AS amount')->groupBy('orders.source')->orderBy('orders.source')->get();
    }

    public function byDate(ReportPeriod $period, bool $monthly = false): Collection
    {
        // Tashkent has used UTC+05:00 throughout the supported report date range.
        $format = $monthly ? '%Y-%m' : '%Y-%m-%d';

        return $this->fulfilled($period)
            ->selectRaw("DATE_FORMAT(CONVERT_TZ(orders.sold_at, '+00:00', '+05:00'), ?) AS period", [$format])
            ->selectRaw('COUNT(*) AS orders, SUM(orders.total) AS amount')
            ->groupBy('period')->orderByDesc('period')->get();
    }

    public function payments(ReportPeriod $period): Collection
    {
        return DB::table('payments')->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where(function (Builder $query) use ($period): void {
                $query->where(fn (Builder $dated) => $this->within($dated, 'payments.paid_at', $period))
                    ->orWhere(fn (Builder $undated) => $this->within($undated->whereNull('payments.paid_at'), 'payments.created_at', $period));
            })
            ->select('orders.source', 'payments.method', 'payments.status')
            ->selectRaw('COUNT(*) AS payments, SUM(payments.amount) AS amount')
            ->groupBy('orders.source', 'payments.method', 'payments.status')
            ->orderBy('orders.source')->orderBy('payments.method')->orderBy('payments.status')->get();
    }

    public function bestSellers(ReportPeriod $period, bool $byVariant = false): Collection
    {
        $returnedUnits = DB::table('return_items')
            ->join('returns', 'returns.id', '=', 'return_items.return_id')
            ->whereColumn('return_items.order_item_id', 'order_items.id')
            ->where('returns.status', SalesReturnStatus::Completed)
            ->selectRaw('COALESCE(SUM(return_items.quantity), 0)');

        $lines = $this->fulfilled($period)->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->join('product_colors', 'product_colors.id', '=', 'product_variants.product_color_id')
            ->select('product_colors.product_id', 'product_variants.id as variant_id', 'order_items.quantity')
            ->selectSub($returnedUnits, 'returned_units');

        $query = DB::query()->fromSub($lines, 'lines')->join('products', 'products.id', '=', 'lines.product_id')
            ->select('products.id', 'products.name')->groupBy('products.id', 'products.name');

        if ($byVariant) {
            $query->join('product_variants', 'product_variants.id', '=', 'lines.variant_id')
                ->addSelect('product_variants.id as variant_id', 'product_variants.sku')
                ->groupBy('product_variants.id', 'product_variants.sku');
        }

        return $query->selectRaw('SUM(GREATEST(CAST(lines.quantity AS SIGNED) - lines.returned_units, 0)) AS retained_units')
            ->having('retained_units', '>', 0)->orderByDesc('retained_units')->orderBy('products.id')
            ->when($byVariant, fn (Builder $query) => $query->orderBy('variant_id'))->limit(20)->get();
    }

    public function inventoryTotals(): object
    {
        $active = 'products.is_active = 1 AND EXISTS (SELECT 1 FROM product_variants active_variant WHERE active_variant.product_color_id = product_colors.id AND active_variant.is_active = 1)';
        $available = self::AVAILABLE;

        return $this->stock()
            ->selectRaw('COALESCE(SUM(inventory.quantity), 0) AS physical_units')
            ->selectRaw("COALESCE(SUM(CASE WHEN {$active} THEN {$available} ELSE 0 END), 0) AS sellable_units")
            ->selectRaw('SUM(inventory.quantity * inventory.average_cost) AS valuation')
            ->selectRaw('SUM(CASE WHEN inventory.quantity > 0 AND inventory.average_cost IS NULL THEN 1 ELSE 0 END) AS unknown_cost_colors')
            ->selectRaw("COUNT(CASE WHEN {$active} AND {$available} <= ? THEN 1 END) AS low_stock_count", [self::LOW_STOCK_LIMIT])
            ->first();
    }

    public function lowStock(): Paginator
    {
        return $this->stock()->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('product_variants as active_variant')
            ->whereColumn('active_variant.product_color_id', 'product_colors.id')->where('active_variant.is_active', true))
            ->where('products.is_active', true)
            ->whereRaw(self::AVAILABLE.' <= ?', [self::LOW_STOCK_LIMIT])
            ->select('product_variants.sku', 'products.name')
            ->selectRaw(self::AVAILABLE.' AS available')
            ->orderBy('available')->orderBy('product_variants.id')->simplePaginate(25, pageName: 'stockPage');
    }

    private function fulfilled(ReportPeriod $period): Builder
    {
        return $this->within(DB::table('orders'), 'orders.sold_at', $period)
            ->whereIn('orders.status', [OrderStatus::Shipped, OrderStatus::Completed, OrderStatus::PartiallyReturned, OrderStatus::Returned])
            ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('returns')->whereColumn('returns.replacement_order_id', 'orders.id'));
    }

    private function within(Builder $query, string $column, ReportPeriod $period): Builder
    {
        return $query->where($column, '>=', $period->startUtc)->where($column, '<', $period->endUtc);
    }

    private function stock(): Builder
    {
        return DB::table('product_variants')
            ->join('product_colors', 'product_colors.id', '=', 'product_variants.product_color_id')
            ->join('products', 'products.id', '=', 'product_colors.product_id')
            ->leftJoin('inventory', 'inventory.product_variant_id', '=', 'product_variants.pool_variant_id')
            ->whereColumn('product_variants.id', 'product_variants.pool_variant_id');
    }
}
