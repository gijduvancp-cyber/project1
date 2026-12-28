<x-filament-panels::page>
    @php
        $sourceLabels = [1 => 'Website', 2 => 'Admin', 3 => 'POS'];
        $methodLabels = [1 => 'Cash', 2 => 'Card', 3 => 'Payme', 4 => 'Click'];
        $paymentLabels = [1 => 'Pending', 2 => 'Succeeded', 3 => 'Failed', 4 => 'Cancelled'];
    @endphp
    <form wire:submit="applyDates" class="flex flex-wrap items-end gap-4">
        <label>From <input class="block rounded-md border border-gray-400 px-2 py-1" type="date" wire:model="from" required></label>
        <label>Through <input class="block rounded-md border border-gray-400 px-2 py-1" type="date" wire:model="through" required></label>
        <x-filament::button type="submit">Apply dates</x-filament::button>
    </form>
    @error('from') <p role="alert">{{ $message }}</p> @enderror
    @error('through') <p role="alert">{{ $message }}</p> @enderror

    <div class="grid gap-4 md:grid-cols-2">
        <x-filament::section heading="Fulfilled sales">
            <p>{{ $appliedFrom }} to {{ $appliedThrough }} · Asia/Tashkent</p>
            <p class="mt-2 text-2xl font-semibold">{{ $totals->amount }} UZS</p>
            <p>{{ $totals->orders }} fulfilled orders</p>
        </x-filament::section>
        <x-filament::section heading="Current inventory">
            <p class="text-2xl font-semibold">{{ $inventory->sellable_units }} sellable units</p>
            <p>{{ $inventory->physical_units }} physical units · {{ $inventory->low_stock_count }} low-stock SKUs</p>
            <p>{{ $inventory->valuation }} UZS inventory value at weighted average cost</p>
        </x-filament::section>
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        @foreach (['Sales by channel' => $sources, 'Daily sales' => $daily, 'Monthly sales' => $monthly] as $heading => $rows)
            <x-filament::section :heading="$heading">
                <div class="max-h-96 overflow-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="text-left"><th scope="col">Group</th><th scope="col" class="text-right">Orders</th><th scope="col" class="text-right">UZS</th></tr></thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr class="border-t border-gray-300 dark:border-gray-700">
                                    <th scope="row" class="py-2 text-left font-normal">{{ $row->period ?? $sourceLabels[$row->source] }}</th>
                                    <td class="text-right">{{ $row->orders }}</td>
                                    <td class="text-right">{{ $row->amount }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-2">No fulfilled sales in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section heading="Recorded payments">
        <p class="mb-3 text-sm">Grouped by payment date, or by record date when the payment has no paid date.</p>
        <div class="overflow-auto">
            <table class="w-full text-sm">
                <thead><tr class="text-left"><th scope="col">Channel</th><th scope="col">Method</th><th scope="col">Status</th><th scope="col" class="text-right">Payments</th><th scope="col" class="text-right">UZS</th></tr></thead>
                <tbody>
                    @forelse ($payments as $row)
                        <tr class="border-t border-gray-300 dark:border-gray-700">
                            <td class="py-2">{{ $sourceLabels[$row->source] }}</td><td>{{ $methodLabels[$row->method] }}</td><td>{{ $paymentLabels[$row->status] }}</td>
                            <td class="text-right">{{ $row->payments }}</td><td class="text-right">{{ $row->amount }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-2">No payment records in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach (['Best-selling products' => $products, 'Best-selling variants' => $variants] as $heading => $rows)
            <x-filament::section :heading="$heading">
                <table class="w-full text-sm">
                    <thead><tr class="text-left"><th scope="col">Item</th><th scope="col" class="text-right">Retained units</th></tr></thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr class="border-t border-gray-300 dark:border-gray-700">
                                <th scope="row" class="py-2 text-left font-normal">{{ $row->name }} @isset($row->sku) · {{ $row->sku }} @endisset</th>
                                <td class="text-right">{{ $row->retained_units }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="py-2">No retained units in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section heading="Low-stock variants">
        <p class="mb-3 text-sm">Active variants with at most {{ \App\Domain\Reports\ManagementReport::LOW_STOCK_LIMIT }} available units.</p>
        <table class="w-full text-sm">
            <thead><tr class="text-left"><th scope="col">Product</th><th scope="col">SKU</th><th scope="col" class="text-right">Available</th></tr></thead>
            <tbody>
                @forelse ($lowStock as $row)
                    <tr class="border-t border-gray-300 dark:border-gray-700">
                        <td class="py-2">{{ $row->name }}</td><td>{{ $row->sku }}</td><td class="text-right">{{ $row->available }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-2">No active variants at or below the threshold.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $lowStock->links() }}
    </x-filament::section>
</x-filament-panels::page>
