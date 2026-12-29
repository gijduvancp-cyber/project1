<x-filament-widgets::widget>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($stats as $label => $value)
            <x-filament::section>
                <p class="adet-muted text-sm">{{ $label }}</p>
                <p class="adet-metric mt-1">{{ $value }}</p>
            </x-filament::section>
        @endforeach
        @foreach ($charts as $title => $values)
            <x-filament::section :heading="$title">
                @php($maximum = max([1, ...array_values(array_map('floatval', $values))]))
                <div class="adet-chart-scroll space-y-2" tabindex="0" role="region" aria-label="{{ $title }}">
                    @forelse ($values as $label => $value)
                        <div>
                            <div class="flex justify-between gap-2 text-sm">
                                <span>{{ $label }}</span>
                                <span class="text-end">{{ $title === $bestSellersHeading ? $value : \App\Support\Presentation::money($value) }}</span>
                            </div>
                            <progress class="adet-progress" aria-label="{{ $label }}" value="{{ $value }}" max="{{ $maximum }}">{{ $value }}</progress>
                        </div>
                    @empty
                        <p class="adet-empty">Ma’lumot yo‘q.</p>
                    @endforelse
                </div>
            </x-filament::section>
        @endforeach
        @foreach ($lists as $title => $entries)
            <x-filament::section :heading="$title">
                <dl class="space-y-2 text-sm">
                    @forelse ($entries as $label => $value)
                        <div class="flex justify-between gap-3"><dt>{{ $label }}</dt><dd class="text-end">{{ $value }}</dd></div>
                    @empty
                        <div class="adet-empty">Ma’lumot yo‘q.</div>
                    @endforelse
                </dl>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-widgets::widget>
