<x-filament-panels::page>
    @php
        $summary = $this->getSummary();
    @endphp

    <div class="grid gap-4 md:grid-cols-3">
        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Jururawat aktif') }}</div>
            <div class="mt-1 text-3xl font-semibold tracking-tight">{{ $summary['active'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Rekod perlu dibetulkan') }}</div>
            <div @class([
                'mt-1 text-3xl font-semibold tracking-tight',
                'text-danger-600 dark:text-danger-400' => $summary['with_issues'] > 0,
                'text-success-600 dark:text-success-400' => $summary['with_issues'] === 0,
            ])>{{ $summary['with_issues'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Fasiliti belum lengkap') }}</div>
            <div @class([
                'mt-1 text-3xl font-semibold tracking-tight',
                'text-warning-600 dark:text-warning-400' => $summary['incomplete_facilities'] > 0,
            ])>{{ $summary['incomplete_facilities'] }}</div>
        </x-filament::section>
    </div>

    <div class="mt-6 flex flex-wrap gap-2">
        <x-filament::button
            wire:click="setIssue('semua')"
            :color="$this->issue === 'semua' ? \App\Support\StatisticsDataQuality::issueColor('semua') : 'gray'"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedQueueList"
            size="sm"
        >
            {{ \App\Support\Labels::titleCase('Semua isu') }} ({{ $summary['with_issues'] }})
        </x-filament::button>
        @foreach (\App\Support\StatisticsDataQuality::ISSUES as $key => $label)
            <x-filament::button
                wire:click="setIssue('{{ $key }}')"
                :color="$this->issue === $key ? \App\Support\StatisticsDataQuality::issueColor($key) : 'gray'"
                size="sm"
            >
                {{ $label }} ({{ $summary['issues'][$key] }})
            </x-filament::button>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $this->table }}
    </div>
</x-filament-panels::page>
