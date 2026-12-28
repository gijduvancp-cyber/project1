<x-filament-panels::page>
    @php
        $money = \App\Support\Presentation::money(...);
        $label = \App\Support\Presentation::status(...);
    @endphp
    <form wire:submit="applyDates" class="flex flex-wrap items-end gap-4">
        <label>Boshlanish sanasi <input class="block rounded-md border border-gray-400 px-2 py-1" type="date" wire:model="from" required></label>
        <label>Tugash sanasi <input class="block rounded-md border border-gray-400 px-2 py-1" type="date" wire:model="through" required></label>
        <x-filament::button type="submit">Davrni ko‘rsatish</x-filament::button>
    </form>
    @error('from') <p role="alert">{{ $message }}</p> @enderror
    @error('through') <p role="alert">{{ $message }}</p> @enderror

    <div class="grid gap-4 md:grid-cols-2">
        <x-filament::section heading="Hisobga olingan savdo">
            <p>{{ $appliedFrom }} — {{ $appliedThrough }} · Asia/Tashkent</p>
            <p class="mt-2 text-2xl font-semibold">{{ $money($totals->amount) }}</p>
            <p>{{ $totals->orders }} ta bajarilgan buyurtma. Savdo summasi chegirmalardan keyin, qaytarimlardan oldin hisoblanadi.</p>
        </x-filament::section>
        <x-filament::section heading="Joriy ombor qoldig‘i">
            <p class="text-2xl font-semibold">{{ $inventory->sellable_units }} dona sotish uchun mavjud qoldiq</p>
            <p>{{ $inventory->physical_units }} dona jismoniy qoldiq · {{ $inventory->low_stock_count }} ta kam qoldiqli SKU</p>
            <p>{{ $money($inventory->valuation) }} o‘rtacha tannarx bo‘yicha ombor qiymati</p>
        </x-filament::section>
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        @foreach (['Kanallar bo‘yicha savdo' => $sources, 'Kunlik savdo' => $daily, 'Oylik savdo' => $monthly] as $heading => $rows)
            <x-filament::section :heading="$heading">
                <div class="max-h-96 overflow-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="text-left"><th scope="col">Guruh</th><th scope="col" class="text-right">Buyurtmalar</th><th scope="col" class="text-right">UZS</th></tr></thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr class="border-t border-gray-300 dark:border-gray-700">
                                    <th scope="row" class="py-2 text-left font-normal">{{ $row->period ?? $label(\App\Enums\OrderSource::from($row->source)) }}</th>
                                    <td class="text-right">{{ $row->orders }}</td>
                                    <td class="text-right">{{ $money($row->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-2">Bu davrda hisobga olingan savdo yo‘q.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section heading="To‘lov yozuvlari">
        <p class="mb-3 text-sm">Guruhlar to‘lov sanasi, to‘lov hali olinmagan bo‘lsa yozuv sanasi bo‘yicha. Holat ustunidan qabul qilingan va kutilayotgan to‘lovlarni ajrating.</p>
        <div class="overflow-auto">
            <table class="w-full text-sm">
                <thead><tr class="text-left"><th scope="col">Kanal</th><th scope="col">Usul</th><th scope="col">Holat</th><th scope="col" class="text-right">To‘lovlar</th><th scope="col" class="text-right">UZS</th></tr></thead>
                <tbody>
                    @forelse ($payments as $row)
                        <tr class="border-t border-gray-300 dark:border-gray-700">
                            <td class="py-2">{{ $label(\App\Enums\OrderSource::from($row->source)) }}</td><td>{{ $label(\App\Enums\PaymentMethod::from($row->method)) }}</td><td>{{ $label(\App\Enums\PaymentStatus::from($row->status)) }}</td>
                            <td class="text-right">{{ $row->payments }}</td><td class="text-right">{{ $money($row->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-2">Bu davrda to‘lov yozuvlari yo‘q.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach (['Ko‘p sotilgan mahsulotlar' => $products, 'Ko‘p sotilgan variantlar' => $variants] as $heading => $rows)
            <x-filament::section :heading="$heading">
                <table class="w-full text-sm">
                    <thead><tr class="text-left"><th scope="col">Mahsulot</th><th scope="col" class="text-right">Qaytarilmagan donalar</th></tr></thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr class="border-t border-gray-300 dark:border-gray-700">
                                <th scope="row" class="py-2 text-left font-normal">{{ $row->name }} @isset($row->sku) · {{ $row->sku }} @endisset</th>
                                <td class="text-right">{{ $row->retained_units }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="py-2">Bu davrda qaytarilmagan sotuv donalari yo‘q.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section heading="Kam qolgan variantlar">
        <p class="mb-3 text-sm">Ko‘pi bilan {{ \App\Domain\Reports\ManagementReport::LOW_STOCK_LIMIT }} dona mavjud qoldiqli faol variantlar.</p>
        <table class="w-full text-sm">
            <thead><tr class="text-left"><th scope="col">Mahsulot</th><th scope="col">SKU</th><th scope="col" class="text-right">Mavjud qoldiq</th></tr></thead>
            <tbody>
                @forelse ($lowStock as $row)
                    <tr class="border-t border-gray-300 dark:border-gray-700">
                        <td class="py-2">{{ $row->name }}</td><td>{{ $row->sku }}</td><td class="text-right">{{ $row->available }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-2">Kam qolgan faol variantlar yo‘q.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $lowStock->links() }}
    </x-filament::section>
</x-filament-panels::page>
