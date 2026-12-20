@php
    $canManageQualifications = ($qualificationActions ?? false) && ($profile['canManageQualifications'] ?? false);
@endphp

<div class="grid gap-6">
    <x-filament::section>
        <x-slot name="heading">{{ \App\Support\Labels::titleCase('Kelayakan ikhtisas') }}</x-slot>
        <x-slot name="description">Kelayakan profesional dan bidang berkaitan.</x-slot>
        <x-slot name="afterHeader">
            @if ($canManageQualifications)
                <x-filament::button
                    color="primary"
                    size="sm"
                    :icon="\Filament\Support\Icons\Heroicon::OutlinedPlus"
                    wire:click="mountAction('tambahIkhtisas')"
                >
                    {{ \App\Support\Labels::titleCase('Tambah') }}
                </x-filament::button>
            @endif
        </x-slot>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Bil.') }}</th>
                        <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Tahap kelayakan') }}</th>
                        <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Bidang') }}</th>
                        <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Tarikh kelayakan') }}</th>
                        @if ($canManageQualifications)
                            <th class="py-2 font-medium">{{ \App\Support\Labels::titleCase('Tindakan') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($profile['professionalQualifications'] as $index => $qualification)
                        <tr class="border-b border-gray-100 last:border-0 dark:border-white/5">
                            <td class="py-3 pr-4">{{ $index + 1 }}</td>
                            <td class="py-3 pr-4 font-medium text-gray-950 dark:text-white">{{ $qualification->qualificationName() }}</td>
                            <td class="py-3 pr-4">{{ $qualification->field ?: '-' }}</td>
                            <td class="py-3 pr-4">{{ $qualification->qualified_at?->format('d/m/Y') ?: '-' }}</td>
                            @if ($canManageQualifications)
                                <td class="py-3">
                                    <div class="flex flex-wrap gap-2">
                                        <x-filament::button color="warning" size="sm" wire:click="mountAction('kemaskiniIkhtisas', { qualification: {{ (int) $qualification->id }} })">
                                            {{ \App\Support\Labels::titleCase('Kemaskini') }}
                                        </x-filament::button>
                                        <x-filament::button color="danger" size="sm" wire:click="mountAction('padamIkhtisas', { qualification: {{ (int) $qualification->id }} })">
                                            {{ \App\Support\Labels::titleCase('Padam') }}
                                        </x-filament::button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManageQualifications ? 5 : 4 }}" class="py-3 text-gray-500 dark:text-gray-400">Tiada rekod kelayakan ikhtisas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">{{ \App\Support\Labels::titleCase('Kelayakan akademik') }}</x-slot>
        <x-slot name="description">Kelayakan akademik yang direkodkan.</x-slot>
        <x-slot name="afterHeader">
            @if ($canManageQualifications)
                <x-filament::button
                    color="primary"
                    size="sm"
                    :icon="\Filament\Support\Icons\Heroicon::OutlinedPlus"
                    wire:click="mountAction('tambahAkademik')"
                >
                    {{ \App\Support\Labels::titleCase('Tambah') }}
                </x-filament::button>
            @endif
        </x-slot>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Bil.') }}</th>
                        <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Nama kelayakan') }}</th>
                        <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Tarikh kelayakan') }}</th>
                        @if ($canManageQualifications)
                            <th class="py-2 font-medium">{{ \App\Support\Labels::titleCase('Tindakan') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($profile['educations'] as $index => $education)
                        <tr class="border-b border-gray-100 last:border-0 dark:border-white/5">
                            <td class="py-3 pr-4">{{ $index + 1 }}</td>
                            <td class="py-3 pr-4 font-medium text-gray-950 dark:text-white">{{ $education->qualificationName() }}</td>
                            <td class="py-3 pr-4">{{ $education->qualified_at?->format('d/m/Y') ?: '-' }}</td>
                            @if ($canManageQualifications)
                                <td class="py-3">
                                    <div class="flex flex-wrap gap-2">
                                        <x-filament::button color="warning" size="sm" wire:click="mountAction('kemaskiniAkademik', { qualification: {{ (int) $education->id }} })">
                                            {{ \App\Support\Labels::titleCase('Kemaskini') }}
                                        </x-filament::button>
                                        <x-filament::button color="danger" size="sm" wire:click="mountAction('padamAkademik', { qualification: {{ (int) $education->id }} })">
                                            {{ \App\Support\Labels::titleCase('Padam') }}
                                        </x-filament::button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManageQualifications ? 4 : 3 }}" class="py-3 text-gray-500 dark:text-gray-400">Tiada rekod kelayakan akademik.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    @include('filament.nurses.edit-work-experience', ['profile' => $profile, 'canManageQualifications' => $canManageQualifications])
    @include('filament.nurses.dossier-transcript', ['profile' => $profile, 'transcriptEditable' => $canManageQualifications])
    @include('filament.nurses.edit-employers', ['profile' => $profile, 'canManageQualifications' => $canManageQualifications])
    @include('filament.nurses.edit-sick-leaves', ['profile' => $profile, 'canManageQualifications' => $canManageQualifications])
</div>
