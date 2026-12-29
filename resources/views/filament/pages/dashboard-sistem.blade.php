<x-filament-panels::page>
    @if (auth()->user()->isTpcRole())
        @php($tasks = $this->getPendingTasks())
        <x-filament::section heading="Perlu Tindakan Anda">
            @if ($tasks === [])
                <p class="text-sm text-gray-600 dark:text-gray-300">Tiada permohonan menunggu tindakan anda.</p>
            @else
                <ul class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($tasks as $task)
                        <li>
                            <a href="{{ $task['url'] }}" class="flex items-center justify-between gap-3 rounded-lg px-4 py-3 ring-1 ring-gray-950/10 hover:bg-gray-50 dark:ring-white/10 dark:hover:bg-white/5">
                                <span class="text-sm font-medium text-gray-950 dark:text-white">{{ $task['label'] }}</span>
                                <x-filament::badge color="warning">{{ $task['count'] }}</x-filament::badge>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Pilih modul untuk meneruskan. Modul yang belum dibina akan membuka halaman ringkas.
        </p>
    @endif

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
                            @elseif ($item['prototype'])
                                <span class="text-xs text-gray-500">Prototaip</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
