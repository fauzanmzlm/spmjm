<x-filament::section>
    <x-slot name="heading">{{ \App\Support\Labels::titleCase('Cuti Sakit') }}</x-slot>
    <x-slot name="afterHeader">
        @if ($canManageQualifications)
            <x-filament::button color="primary" size="sm" wire:click="mountAction('tambahCutiSakit')">
                {{ \App\Support\Labels::titleCase('Tambah') }}
            </x-filament::button>
        @endif
    </x-slot>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Bil.') }}</th>
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Keterangan') }}</th>
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Tarikh Mula') }}</th>
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Tarikh Tamat') }}</th>
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Tempoh (Hari)') }}</th>
                    @if ($canManageQualifications)
                        <th class="py-2 font-medium">{{ \App\Support\Labels::titleCase('Tindakan') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($profile['sickLeaves'] as $index => $sickLeave)
                    <tr class="border-b border-gray-100 last:border-0 dark:border-white/5">
                        <td class="py-3 pr-4">{{ $index + 1 }}</td>
                        <td class="py-3 pr-4 font-medium text-gray-950 dark:text-white">{{ $sickLeave->description }}</td>
                        <td class="py-3 pr-4">{{ $sickLeave->started_on?->format('d/m/Y') ?: '-' }}</td>
                        <td class="py-3 pr-4">{{ $sickLeave->ended_on?->format('d/m/Y') ?: '-' }}</td>
                        <td class="py-3 pr-4">{{ $sickLeave->duration_days }}</td>
                        @if ($canManageQualifications)
                            <td class="py-3">
                                <div class="flex flex-wrap gap-2">
                                    <x-filament::button color="warning" size="sm" wire:click="mountAction('kemaskiniCutiSakit', { sickLeave: {{ (int) $sickLeave->id }} })">
                                        {{ \App\Support\Labels::titleCase('Kemaskini') }}
                                    </x-filament::button>
                                    <x-filament::button color="danger" size="sm" wire:click="mountAction('padamCutiSakit', { sickLeave: {{ (int) $sickLeave->id }} })">
                                        {{ \App\Support\Labels::titleCase('Padam') }}
                                    </x-filament::button>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canManageQualifications ? 6 : 5 }}" class="py-3 text-gray-500 dark:text-gray-400">Tiada rekod cuti sakit.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament::section>
