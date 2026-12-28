<x-filament-widgets::widget>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($stats as $label => $value)
            <x-filament::section>
                <p class="text-sm text-gray-600 dark:text-gray-300">{{ $label }}</p>
                <p class="mt-1 text-xl font-semibold tabular-nums">{{ $value }}</p>
            </x-filament::section>
        @endforeach
        @foreach ($charts as $title => $values)
            <x-filament::section :heading="$title">
                @php($maximum = max([1, ...array_values(array_map('floatval', $values))]))
                <div class="max-h-80 space-y-2 overflow-auto">
                    @forelse ($values as $label => $value)
                        <div>
                            <div class="flex justify-between gap-2 text-sm"><span>{{ $label }}</span><span class="tabular-nums">{{ $value }}</span></div>
                            <progress class="w-full accent-indigo-600" aria-label="{{ $label }}" value="{{ $value }}" max="{{ $maximum }}">{{ $value }}</progress>
                        </div>
                    @empty
                        <p>Ma’lumot yo‘q.</p>
                    @endforelse
                </div>
            </x-filament::section>
        @endforeach
        @foreach ($lists as $title => $entries)
            <x-filament::section :heading="$title">
                <dl class="space-y-2 text-sm">
                    @forelse ($entries as $label => $value)
                        <div class="flex justify-between gap-3"><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @empty
                        <div>Ma’lumot yo‘q.</div>
                    @endforelse
                </dl>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-widgets::widget>
