<x-filament::section>
    <x-slot name="heading">{{ \App\Support\Labels::titleCase('Majikan') }}</x-slot>
    <x-slot name="afterHeader">
        @if ($canManageQualifications)
            <x-filament::button color="primary" size="sm" wire:click="mountAction('tambahMajikan')">
                {{ \App\Support\Labels::titleCase('Tambah') }}
            </x-filament::button>
        @endif
    </x-slot>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Bil.') }}</th>
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Nama majikan') }}</th>
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Tempoh sah laku') }}</th>
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Tarikh tamat') }}</th>
                    @if ($canManageQualifications)
                        <th class="py-2 font-medium">{{ \App\Support\Labels::titleCase('Tindakan') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($profile['employers'] as $index => $employer)
                    <tr class="border-b border-gray-100 last:border-0 dark:border-white/5">
                        <td class="py-3 pr-4">{{ $index + 1 }}</td>
                        <td class="py-3 pr-4 font-medium text-gray-950 dark:text-white">{{ $employer->employer_name }}</td>
                        <td class="py-3 pr-4">{{ $employer->valid_from?->format('d/m/Y') ?: '-' }}</td>
                        <td class="py-3 pr-4">{{ $employer->expires_at?->format('d/m/Y') ?: '-' }}</td>
                        @if ($canManageQualifications)
                            <td class="py-3">
                                <div class="flex flex-wrap gap-2">
                                    <x-filament::button color="warning" size="sm" wire:click="mountAction('kemaskiniMajikan', { employer: {{ (int) $employer->id }} })">
                                        {{ \App\Support\Labels::titleCase('Kemaskini') }}
                                    </x-filament::button>
                                    <x-filament::button color="danger" size="sm" wire:click="mountAction('padamMajikan', { employer: {{ (int) $employer->id }} })">
                                        {{ \App\Support\Labels::titleCase('Padam') }}
                                    </x-filament::button>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canManageQualifications ? 5 : 4 }}" class="py-3 text-gray-500 dark:text-gray-400">Tiada rekod majikan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament::section>
