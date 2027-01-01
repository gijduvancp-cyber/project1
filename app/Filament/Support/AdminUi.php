<?php

namespace App\Filament\Support;

use App\Domain\Reports\ReportPeriod;
use App\Support\Presentation;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

final class AdminUi
{
    public static function allows(string $permission): bool
    {
        $user = Filament::auth()->user();

        return $user && $user->canAccessPanel(Filament::getPanel('admin'))
            && (! $user->hasRole('cashier') || $permission === 'pos.sell') && $user->can($permission);
    }

    public static function label(\UnitEnum $value): string
    {
        return Presentation::status($value);
    }

    public static function badge(string $field, string $label): TextColumn
    {
        return TextColumn::make($field)->label($label)->badge()->formatStateUsing(fn ($state) => self::label($state))
            ->color(fn (\UnitEnum $state): string => match ($state->name) {
                'Paid', 'Succeeded', 'Completed', 'Posted', 'Confirmed' => 'success',
                'Cancelled', 'Failed', 'Returned' => 'danger',
                'Pending', 'Unpaid', 'Processing', 'Partial' => 'warning',
                default => 'gray',
            });
    }

    public static function dates(string $column): Filter
    {
        if (! in_array($column, ['orders.sold_at', 'orders.created_at'], true)) {
            throw new \InvalidArgumentException('Unsupported date filter column.');
        }

        return Filter::make('dates')->label('Sana')
            ->schema([
                DatePicker::make('from')->label('Dan'),
                DatePicker::make('through')->label('Gacha')->afterOrEqual('from'),
            ])->query(function (Builder $query, array $data) use ($column) {
                $zone = ReportPeriod::TIMEZONE;

                return $query
                    ->when($data['from'] ?? null, fn ($q, $date) => $q->where($column, '>=', CarbonImmutable::createFromFormat('!Y-m-d', $date, $zone)->utc()))
                    ->when($data['through'] ?? null, fn ($q, $date) => $q->where($column, '<', CarbonImmutable::createFromFormat('!Y-m-d', $date, $zone)->addDay()->utc()));
            });
    }

    public static function filter(string $field, string $label, string $enum): SelectFilter
    {
        $options = [];
        foreach ($enum::cases() as $case) {
            $options[$case->value] = self::label($case);
        }

        return SelectFilter::make($field)->label($label)->options($options);
    }
}
