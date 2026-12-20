<x-filament-panels::page>
    @php
        $summary = $this->getSummary();
        $rows = $this->getRows();
    @endphp

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Jumlah jururawat') }}</div>
            <div class="mt-1 text-3xl font-semibold tracking-tight">{{ $summary['total'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Lengkap') }}</div>
            <div class="mt-1 text-3xl font-semibold tracking-tight text-success-600 dark:text-success-400">{{ $summary['lengkap'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Tidak lengkap') }}</div>
            <div class="mt-1 text-3xl font-semibold tracking-tight text-danger-600 dark:text-danger-400">{{ $summary['tidak_lengkap'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Purata kelengkapan') }}</div>
            <div class="mt-1 text-3xl font-semibold tracking-tight">{{ $summary['purata'] }}%</div>
        </x-filament::section>
    </div>

    <div class="mt-6 flex flex-wrap gap-2">
        <x-filament::button
            wire:click="setStatus('semua')"
            :color="$this->status === 'semua' ? 'primary' : 'gray'"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedQueueList"
            size="sm"
        >
            Semua
        </x-filament::button>
        <x-filament::button
            wire:click="setStatus('tidak-lengkap')"
            :color="$this->status === 'tidak-lengkap' ? 'danger' : 'gray'"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle"
            size="sm"
        >
            {{ \App\Support\Labels::titleCase('Tidak lengkap') }}
        </x-filament::button>
        <x-filament::button
            wire:click="setStatus('lengkap')"
            :color="$this->status === 'lengkap' ? 'success' : 'gray'"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedCheckCircle"
            size="sm"
        >
            Lengkap
        </x-filament::button>
    </div>

    <div class="mt-4 grid gap-4">
        @forelse ($rows as $row)
            @php
                $isComplete = $row['score'] === 100;
                $barColor = $isComplete ? 'bg-success-500' : ($row['score'] >= 50 ? 'bg-warning-500' : 'bg-danger-500');
            @endphp
            <x-filament::section>
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $row['name'] }}</h2>
                            <x-filament::badge :color="$isComplete ? 'success' : 'danger'">
                                {{ $isComplete ? 'Lengkap' : 'Tidak lengkap' }}
                            </x-filament::badge>
                        </div>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ $row['staff_no'] }} · {{ $row['ward'] ?: 'Tiada wad' }}
                        </p>

                        <div class="mt-4">
                            <div class="mb-1 flex items-center justify-between text-sm">
                                <span class="text-gray-500 dark:text-gray-400">Kelengkapan</span>
                                <span class="font-medium">{{ $row['score'] }}%</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                <div class="h-2 rounded-full {{ $barColor }}" style="width: {{ $row['score'] }}%"></div>
                            </div>
                        </div>

                        <div class="mt-4">
                            @if ($row['missing'])
                                <div class="mb-2 text-sm font-medium text-gray-700 dark:text-gray-200">Dokumen atau lesen belum lengkap</div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($row['missing'] as $item)
                                        <x-filament::badge color="warning">{{ $item }}</x-filament::badge>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-sm text-success-700 dark:text-success-400">Semua dokumen wajib dan lesen sah telah lengkap.</p>
                            @endif
                        </div>
                    </div>

                    <div class="shrink-0">
                        <x-filament::button
                            tag="a"
                            :href="$row['url']"
                            color="gray"
                            :icon="\Filament\Support\Icons\Heroicon::OutlinedEye"
                            size="sm"
                        >
                            {{ \App\Support\Labels::titleCase('Buka profil') }}
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        @empty
            <x-filament::section>
                <p class="text-sm text-gray-500 dark:text-gray-400">Tiada jururawat dalam tapisan ini.</p>
            </x-filament::section>
        @endforelse
    </div>
</x-filament-panels::page>
