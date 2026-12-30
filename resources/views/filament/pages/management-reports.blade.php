<x-filament-panels::page>
    @php
        $money = \App\Support\Presentation::money(...);
        $label = \App\Support\Presentation::status(...);
    @endphp
    <form wire:submit="applyDates" class="adet-filters">
        <label class="adet-field">Boshlanish sanasi <input class="adet-control" type="date" wire:model="from" required></label>
        <label class="adet-field">Tugash sanasi <input class="adet-control" type="date" wire:model="through" required></label>
        <x-filament::button type="submit">Davrni ko‘rsatish</x-filament::button>
    </form>
    @error('from') <p class="adet-alert adet-alert--danger" role="alert">{{ $message }}</p> @enderror
    @error('through') <p class="adet-alert adet-alert--danger" role="alert">{{ $message }}</p> @enderror

    <div class="grid gap-4 md:grid-cols-2">
        <x-filament::section heading="Hisobga olingan savdo">
            <p>{{ $appliedFrom }} — {{ $appliedThrough }} · Asia/Tashkent</p>
            <p class="adet-metric mt-2">{{ $money($totals->amount) }}</p>
            <p>{{ $totals->orders }} ta bajarilgan buyurtma. Savdo summasi chegirmalardan keyin, qaytarimlardan oldin hisoblanadi.</p>
        </x-filament::section>
        <x-filament::section heading="Joriy ombor qoldig‘i">
            <p class="adet-metric">{{ $inventory->sellable_units }} dona sotish uchun mavjud qoldiq</p>
            <p>{{ $inventory->physical_units }} dona jismoniy qoldiq · {{ $inventory->low_stock_count }} ta kam qoldiqli SKU</p>
            <p>{{ $inventory->unknown_cost_colors > 0 ? 'Noma’lum tannarxli ranglar bor; to‘liq baho mavjud emas' : $money($inventory->valuation ?? '0') . ' o‘rtacha tannarx bo‘yicha ombor qiymati' }}</p>
        </x-filament::section>
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        @foreach (['Kanallar bo‘yicha savdo' => $sources, 'Kunlik savdo' => $daily, 'Oylik savdo' => $monthly] as $heading => $rows)
            <x-filament::section :heading="$heading">
                <div class="adet-table-scroll adet-table-scroll--bounded" tabindex="0" role="region" aria-label="{{ $heading }}">
                    <table class="adet-table">
                        <thead><tr><th scope="col">Guruh</th><th scope="col" class="adet-number">Buyurtmalar</th><th scope="col" class="adet-number">UZS</th></tr></thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr>
                                    <th scope="row">{{ $row->period ?? $label(\App\Enums\OrderSource::from($row->source)) }}</th>
                                    <td class="adet-number">{{ $row->orders }}</td>
                                    <td class="adet-number">{{ $money($row->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="adet-empty">Bu davrda hisobga olingan savdo yo‘q.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section heading="To‘lov yozuvlari">
        <p class="adet-muted mb-3 text-sm">Guruhlar to‘lov sanasi, to‘lov hali olinmagan bo‘lsa yozuv sanasi bo‘yicha. Holat ustunidan qabul qilingan va kutilayotgan to‘lovlarni ajrating.</p>
        <div class="adet-table-scroll" tabindex="0" role="region" aria-label="To‘lov yozuvlari">
            <table class="adet-table">
                <thead><tr><th scope="col">Kanal</th><th scope="col">Usul</th><th scope="col">Holat</th><th scope="col" class="adet-number">To‘lovlar</th><th scope="col" class="adet-number">UZS</th></tr></thead>
                <tbody>
                    @forelse ($payments as $row)
                        <tr>
                            <td>{{ $label(\App\Enums\OrderSource::from($row->source)) }}</td><td>{{ $label(\App\Enums\PaymentMethod::from($row->method)) }}</td><td>{{ $label(\App\Enums\PaymentStatus::from($row->status)) }}</td>
                            <td class="adet-number">{{ $row->payments }}</td><td class="adet-number">{{ $money($row->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="adet-empty">Bu davrda to‘lov yozuvlari yo‘q.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach (['Ko‘p sotilgan mahsulotlar' => $products, 'Ko‘p sotilgan variantlar' => $variants] as $heading => $rows)
            <x-filament::section :heading="$heading">
                <div class="adet-table-scroll" tabindex="0" role="region" aria-label="{{ $heading }}">
                    <table class="adet-table">
                        <thead><tr><th scope="col">Mahsulot</th><th scope="col" class="adet-number">Qaytarilmagan donalar</th></tr></thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr>
                                    <th scope="row">{{ $row->name }} @isset($row->sku) · {{ $row->sku }} @endisset</th>
                                    <td class="adet-number">{{ $row->retained_units }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="adet-empty">Bu davrda qaytarilmagan sotuv donalari yo‘q.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section heading="Kam qolgan variantlar">
        <p class="adet-muted mb-3 text-sm">Ko‘pi bilan {{ \App\Domain\Reports\ManagementReport::LOW_STOCK_LIMIT }} dona mavjud qoldiqli faol variantlar.</p>
        <div class="adet-table-scroll" tabindex="0" role="region" aria-label="Kam qolgan variantlar">
            <table class="adet-table">
                <thead><tr><th scope="col">Mahsulot</th><th scope="col">SKU</th><th scope="col" class="adet-number">Mavjud qoldiq</th></tr></thead>
                <tbody>
                    @forelse ($lowStock as $row)
                        <tr>
                            <td>{{ $row->name }}</td><td>{{ $row->sku }}</td><td class="adet-number">{{ $row->available }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="adet-empty">Kam qolgan faol variantlar yo‘q.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $lowStock->links() }}
    </x-filament::section>
</x-filament-panels::page>
