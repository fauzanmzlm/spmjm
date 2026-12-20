@php
    $nurse = $profile['nurse'];
@endphp

<x-filament::section>
    <x-slot name="heading">{{ \App\Support\Labels::titleCase('Maklumat latihan') }}</x-slot>
    <dl class="grid gap-4 sm:grid-cols-2">
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Jenis kolej/institusi') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->trainingInstitutionTypeLabel() }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Kolej/institusi') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->trainingInstitution?->name ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Tajaan') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->sponsorship?->name ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Sesi pengambilan') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->intakeSessionLabel() }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Tarikh mula latihan') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->training_started_on?->format('d/m/Y') ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Tarikh tamat latihan') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->training_ended_on?->format('d/m/Y') ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Tarikh peperiksaan lembaga') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->board_exam_on?->format('d/m/Y') ?: '-' }}</dd>
        </div>
    </dl>
</x-filament::section>
