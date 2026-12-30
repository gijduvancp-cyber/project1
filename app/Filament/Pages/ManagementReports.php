<?php

namespace App\Filament\Pages;

use App\Domain\Reports\ManagementReport;
use App\Domain\Reports\ReportPeriod;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

class ManagementReports extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    use WithPagination;

    protected string $view = 'filament.pages.management-reports';

    protected static string|\UnitEnum|null $navigationGroup = 'Moliya';

    protected static ?string $navigationLabel = 'Hisobotlar';

    protected static ?string $title = 'Hisobotlar';

    protected static ?string $slug = 'management-reports';

    public string $from = '';

    public string $through = '';

    #[Locked]
    public string $appliedFrom = '';

    #[Locked]
    public string $appliedThrough = '';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user && ! $user->hasRole('cashier') && $user->canAccessPanel(Filament::getPanel('admin')) && $user->can('reports.view');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $today = now(ReportPeriod::TIMEZONE);
        $this->from = $today->copy()->startOfMonth()->toDateString();
        $this->through = $today->toDateString();
        $this->applyDates();
    }

    public function applyDates(): void
    {
        abort_unless(static::canAccess(), 403);
        ReportPeriod::fromDates($this->from, $this->through);
        $this->appliedFrom = $this->from;
        $this->appliedThrough = $this->through;
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);
        $period = ReportPeriod::fromDates($this->appliedFrom, $this->appliedThrough);
        $report = app(ManagementReport::class);

        return [
            'totals' => $report->totals($period),
            'sources' => $report->bySource($period),
            'daily' => $report->byDate($period),
            'monthly' => $report->byDate($period, monthly: true),
            'payments' => $report->payments($period),
            'products' => $report->bestSellers($period),
            'variants' => $report->bestSellers($period, byVariant: true),
            'inventory' => $report->inventoryTotals(),
            'lowStock' => $report->lowStock(),
        ];
    }
}
