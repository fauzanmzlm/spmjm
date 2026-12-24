<x-filament-panels::page>
    @php
        $summary = $this->getSummary();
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

    <div class="mt-4">
        {{ $this->table }}
    </div>
</x-filament-panels::page>
