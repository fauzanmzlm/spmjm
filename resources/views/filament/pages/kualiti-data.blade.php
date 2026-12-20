<x-filament-panels::page>
    @php
        $summary = $this->getSummary();
        $nurseRows = $this->getNurseRows();
        $facilityRows = $this->getFacilityRows();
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
                'text-warning-600 dark:text-warning-400' => count($facilityRows) > 0,
            ])>{{ count($facilityRows) }}</div>
        </x-filament::section>
    </div>

    <div class="mt-6 flex flex-wrap gap-2">
        <x-filament::button
            wire:click="setIssue('semua')"
            :color="$this->issue === 'semua' ? 'primary' : 'gray'"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedQueueList"
            size="sm"
        >
            {{ \App\Support\Labels::titleCase('Semua isu') }} ({{ $summary['with_issues'] }})
        </x-filament::button>
        @foreach (\App\Support\StatisticsDataQuality::ISSUES as $key => $label)
            <x-filament::button
                wire:click="setIssue('{{ $key }}')"
                :color="$this->issue === $key ? 'danger' : 'gray'"
                size="sm"
            >
                {{ $label }} ({{ $summary['issues'][$key] }})
            </x-filament::button>
        @endforeach
    </div>

    <x-filament::section class="mt-4">
        @if ($nurseRows['rows'] === [])
            <p class="text-sm text-gray-500 dark:text-gray-400">Tiada rekod jururawat aktif dengan isu ini.</p>
        @else
            @if ($nurseRows['total'] > count($nurseRows['rows']))
                <p class="mb-3 text-sm text-gray-500 dark:text-gray-400">
                    Memaparkan {{ count($nurseRows['rows']) }} daripada {{ $nurseRows['total'] }} rekod.
                </p>
            @endif
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-400">
                            <th class="px-3 py-2 text-start font-medium">Nama</th>
                            <th class="px-3 py-2 text-start font-medium">{{ \App\Support\Labels::titleCase('No. staf') }}</th>
                            <th class="px-3 py-2 text-start font-medium">Fasiliti</th>
                            <th class="px-3 py-2 text-start font-medium">Isu</th>
                            <th class="px-3 py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($nurseRows['rows'] as $row)
                            <tr class="border-b border-gray-100 align-top last:border-0 dark:border-white/5">
                                <td class="px-3 py-2 font-medium text-gray-950 dark:text-white">{{ $row['name'] }}</td>
                                <td class="px-3 py-2">{{ $row['staff_no'] }}</td>
                                <td class="px-3 py-2">{{ $row['facility'] ?: '-' }}</td>
                                <td class="px-3 py-2">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($row['issues'] as $issueLabel)
                                            <x-filament::badge color="warning">{{ $issueLabel }}</x-filament::badge>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-3 py-2 text-end">
                                    <x-filament::button
                                        tag="a"
                                        :href="$row['url']"
                                        color="gray"
                                        :icon="\Filament\Support\Icons\Heroicon::OutlinedEye"
                                        size="xs"
                                    >
                                        {{ \App\Support\Labels::titleCase('Buka profil') }}
                                    </x-filament::button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>

    @if ($facilityRows !== [])
        <x-filament::section class="mt-6" :heading="\App\Support\Labels::titleCase('Fasiliti belum lengkap')">
            <div class="grid gap-2">
                @foreach ($facilityRows as $facility)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 py-2 last:border-0 dark:border-white/5">
                        <div>
                            <div class="font-medium text-gray-950 dark:text-white">{{ $facility['name'] }}</div>
                            <div class="text-sm text-gray-500 dark:text-gray-400">{{ $facility['code'] }}</div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach ($facility['missing'] as $field)
                                <x-filament::badge color="warning">Tiada {{ strtolower($field) }}</x-filament::badge>
                            @endforeach
                            @if ($facility['url'])
                                <x-filament::button
                                    tag="a"
                                    :href="$facility['url']"
                                    color="gray"
                                    :icon="\Filament\Support\Icons\Heroicon::OutlinedPencilSquare"
                                    size="xs"
                                >
                                    Kemas kini
                                </x-filament::button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
