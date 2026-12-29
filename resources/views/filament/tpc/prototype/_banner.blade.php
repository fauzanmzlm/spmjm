{{-- Says on every screen that this is not the real thing, and lets a viewer walk through the screens in order. --}}
@php
    $screens = \App\Support\Tpc\Prototype::screens($this->modul);
    $keys = array_keys($screens);
    $position = array_search($this->skrin, $keys, true);
@endphp

<div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 rounded-xl bg-warning-50 px-4 py-3 ring-1 ring-warning-600/20 dark:bg-warning-400/10 dark:ring-warning-400/30">
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
        <x-filament::badge color="warning">PROTOTAIP</x-filament::badge>
        <span class="font-semibold text-gray-950 dark:text-white">Paparan {{ $screen['role'] }}</span>
        <span class="text-gray-700 dark:text-gray-200">Kod langkah {{ $screen['code'] }} · Data rekaan, tiada apa-apa disimpan</span>
    </div>

    <nav class="flex items-center gap-1" aria-label="Skrin prototaip">
        <x-filament::icon-button
            tag="a"
            color="gray"
            :href="$position > 0 ? $this->screenUrl($keys[$position - 1]) : null"
            :disabled="$position === 0"
            :icon="\Filament\Support\Icons\Heroicon::ChevronLeft"
            label="Skrin sebelum"
        />
        <x-filament::dropdown placement="bottom-end" width="xs">
            <x-slot name="trigger">
                <x-filament::link tag="button" color="gray" class="tabular-nums">Skrin {{ $position + 1 }} daripada {{ count($keys) }}</x-filament::link>
            </x-slot>
            <x-filament::dropdown.list>
                @foreach ($screens as $key => $item)
                    <x-filament::dropdown.list.item tag="a" :href="$this->screenUrl($key)" :color="$key === $this->skrin ? 'primary' : 'gray'" :aria-current="$key === $this->skrin ? 'page' : null">
                        {{ $loop->iteration }}. {{ $item['title'] }}
                    </x-filament::dropdown.list.item>
                @endforeach
            </x-filament::dropdown.list>
        </x-filament::dropdown>
        <x-filament::icon-button
            tag="a"
            color="gray"
            :href="isset($keys[$position + 1]) ? $this->screenUrl($keys[$position + 1]) : null"
            :disabled="! isset($keys[$position + 1])"
            :icon="\Filament\Support\Icons\Heroicon::ChevronRight"
            label="Skrin seterusnya"
        />
    </nav>
</div>
