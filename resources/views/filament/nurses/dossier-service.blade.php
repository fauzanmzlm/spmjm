@php
    $nurse = $profile['nurse'];
@endphp

<x-filament::section>
    <x-slot name="heading">{{ \App\Support\Labels::titleCase('Perkhidmatan dan pendaftaran') }}</x-slot>
    <dl class="grid gap-4 sm:grid-cols-2">
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Kategori') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->category ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('No. LJM') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->ljm_no ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Tarikh daftar') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->registration_date?->format('d/m/Y') ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Sijil sementara') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->requires_tpc ? 'Diperlukan' : 'Tidak diperlukan' }}</dd>
        </div>
        @if ($nurse->isDeceased())
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Tarikh meninggal') }}</dt>
                <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $profile['diedOn'] ?: '-' }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Keterangan') }}</dt>
                <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $profile['deathNotes'] ?: '-' }}</dd>
            </div>
        @endif
        <div class="sm:col-span-2">
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Item tertunggak') }}</dt>
            <dd class="mt-2">
                @if ($profile['missing'])
                    <div class="flex flex-wrap gap-2">
                        @foreach ($profile['missing'] as $item)
                            <x-filament::badge color="warning">{{ $item }}</x-filament::badge>
                        @endforeach
                    </div>
                @else
                    <span class="font-medium text-success-700 dark:text-success-400">Lengkap</span>
                @endif
            </dd>
        </div>
    </dl>
</x-filament::section>
