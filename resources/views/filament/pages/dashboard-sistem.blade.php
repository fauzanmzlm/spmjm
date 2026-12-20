<x-filament-panels::page>
    <p class="text-sm text-gray-500 dark:text-gray-400">
        Pilih modul untuk meneruskan. Modul yang belum dibina akan membuka halaman ringkas.
    </p>

    <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($this->getModules() as $module)
            <x-filament::section>
                <x-slot name="heading">{{ \App\Support\Labels::titleCase($module['label']) }}</x-slot>
                <div class="divide-y divide-gray-100 dark:divide-white/10">
                    @foreach ($module['items'] as $item)
                        <a href="{{ $item['url'] }}" class="flex items-center justify-between gap-3 py-2 text-sm hover:underline">
                            <span>{{ $item['label'] }}</span>
                            @if ($item['placeholder'])
                                <span class="text-xs text-gray-500">Belum dibina</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
