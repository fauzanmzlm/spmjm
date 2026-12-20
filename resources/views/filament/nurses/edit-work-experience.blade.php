<x-filament::section>
    <x-slot name="heading">{{ \App\Support\Labels::titleCase('Pengalaman bekerja') }}</x-slot>
    <x-slot name="afterHeader">
        @if ($canManageQualifications)
            <x-filament::button color="primary" size="sm" wire:click="mountAction('tambahPengalaman')">
                {{ \App\Support\Labels::titleCase('Tambah') }}
            </x-filament::button>
        @endif
    </x-slot>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Bil.') }}</th>
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Dari') }}</th>
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Hingga') }}</th>
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Bidang') }}</th>
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Sebagai') }}</th>
                    @if ($canManageQualifications)
                        <th class="py-2 font-medium">{{ \App\Support\Labels::titleCase('Tindakan') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($profile['workExperiences'] as $index => $experience)
                    <tr class="border-b border-gray-100 last:border-0 dark:border-white/5">
                        <td class="py-3 pr-4">{{ $index + 1 }}</td>
                        <td class="py-3 pr-4">{{ $experience->started_on?->format('d/m/Y') ?: '-' }}</td>
                        <td class="py-3 pr-4">{{ $experience->ended_on?->format('d/m/Y') ?: '-' }}</td>
                        <td class="py-3 pr-4">{{ $experience->workField?->name ?: '-' }}</td>
                        <td class="py-3 pr-4">{{ $experience->jobTitle?->name ?: '-' }}</td>
                        @if ($canManageQualifications)
                            <td class="py-3">
                                <div class="flex flex-wrap gap-2">
                                    <x-filament::button color="warning" size="sm" wire:click="mountAction('kemaskiniPengalaman', { experience: {{ (int) $experience->id }} })">
                                        {{ \App\Support\Labels::titleCase('Kemaskini') }}
                                    </x-filament::button>
                                    <x-filament::button color="danger" size="sm" wire:click="mountAction('padamPengalaman', { experience: {{ (int) $experience->id }} })">
                                        {{ \App\Support\Labels::titleCase('Padam') }}
                                    </x-filament::button>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canManageQualifications ? 6 : 5 }}" class="py-3 text-gray-500 dark:text-gray-400">Tiada rekod pengalaman bekerja.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament::section>
