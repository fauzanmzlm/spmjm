@php
    $nurse = $candidate->nurse;
@endphp

<div class="grid gap-4 md:grid-cols-2">
    <div class="rounded-xl bg-gray-50 p-4 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Rekod SPMJM') }}</p>
        <dl class="mt-3 grid gap-3">
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Nama') }}</dt>
                <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse?->name ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('No. KP') }}</dt>
                <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ \App\Support\AccessScope::maskIc($nurse?->ic_no, auth()->user(), $nurse) }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Gred jawatan') }}</dt>
                <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse?->grade?->name ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Status semasa') }}</dt>
                <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ \App\Support\Labels::nurseStatus($nurse?->current_status) }}</dd>
            </div>
        </dl>
    </div>
    <div class="rounded-xl bg-gray-50 p-4 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Sumber') }}: {{ \App\Support\Labels::deathSource($candidate->source) }}</p>
        <dl class="mt-3 grid gap-3">
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Nama sumber') }}</dt>
                <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $candidate->source_name ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('No. KP') }}</dt>
                <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ \App\Support\AccessScope::maskIc($candidate->ic_no, auth()->user(), $nurse) }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Tarikh meninggal') }}</dt>
                <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $candidate->died_on?->format('d/m/Y') ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Keterangan') }}</dt>
                <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $candidate->notes ?: '-' }}</dd>
            </div>
        </dl>
        @if ($candidate->nameDiffers())
            <p class="mt-3 text-sm text-warning-600 dark:text-warning-400">Nama tidak sepadan</p>
        @endif
    </div>
</div>
