@php
    $completeness = $profile['completeness'];
    $barColor = $completeness === 100 ? 'bg-success-500' : ($completeness >= 50 ? 'bg-warning-500' : 'bg-danger-500');
    $nurse = $profile['nurse'];
@endphp

<section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <div
        class="relative flex min-h-44 items-center bg-gray-900 bg-cover bg-right p-6"
        style="background-image: url('{{ asset('hospital-profil.jpg') }}');"
    >
        <div class="absolute inset-0 bg-linear-to-r from-gray-950/90 via-gray-950/65 to-gray-950/35"></div>
        <div class="relative flex w-full min-w-0 items-start gap-4">
            <img
                src="{{ $profile['photoUrl'] }}"
                alt="{{ $nurse->name }}"
                class="h-20 w-20 shrink-0 rounded-full object-cover ring-1 ring-white/20"
            >
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-2xl font-semibold tracking-tight text-white">{{ $nurse->name }}</h2>
                    <x-filament::badge :color="$nurse->current_status === 'aktif' ? 'success' : ($nurse->isDeceased() ? 'danger' : 'gray')">
                        {{ $profile['statusLabel'] }}
                    </x-filament::badge>
                </div>
                @if ($nurse->isDeceased())
                    <p class="mt-2 text-sm text-white/80">
                        {{ \App\Support\Labels::titleCase('Tarikh meninggal') }}:
                        {{ $profile['diedOn'] ?: '-' }}
                    </p>
                    <p class="mt-1 text-sm text-white/70">
                        {{ \App\Support\Labels::titleCase('Keterangan') }}:
                        {{ $profile['deathNotes'] ?: '-' }}
                    </p>
                @endif
                <p class="mt-1 text-sm text-white/80">
                    {{ $nurse->staff_no }}
                    <span class="text-white/40">/</span>
                    {{ $nurse->grade?->name ?: 'Tiada gred' }}
                </p>
                <p class="mt-1 text-sm text-white/70">
                    {{ $nurse->ward?->name ?: 'Tiada wad' }}
                    <span class="text-white/40">/</span>
                    {{ $nurse->facility?->name ?: 'Tiada fasiliti' }}
                </p>
            </div>
        </div>
    </div>

    <div class="grid gap-px bg-gray-100 dark:bg-white/10 md:grid-cols-2 xl:grid-cols-4">
        <div class="bg-white p-5 dark:bg-gray-900">
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Lesen semasa') }}</div>
            <div class="mt-2">
                <x-filament::badge :color="str_contains($profile['licenseLabel'], 'aktif') ? 'success' : 'warning'">
                    {{ $profile['licenseLabel'] }}
                </x-filament::badge>
            </div>
            <p class="mt-2 text-sm text-gray-700 dark:text-gray-200">{{ $profile['licenseDetail'] }}</p>
        </div>
        <div class="bg-white p-5 dark:bg-gray-900">
            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Kelengkapan') }}</span>
                <span class="font-medium text-gray-950 dark:text-white">{{ $completeness }}%</span>
            </div>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                <div class="h-2 rounded-full {{ $barColor }}" style="width: {{ $completeness }}%"></div>
            </div>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                {{ $profile['missing'] ? count($profile['missing']).' item tertunggak' : 'Dokumen wajib dan lesen sah lengkap' }}
            </p>
        </div>
        <div class="bg-white p-5 dark:bg-gray-900">
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Taraf jawatan') }}</div>
            <div class="mt-2 text-base font-medium text-gray-950 dark:text-white">{{ $profile['employmentLabel'] }}</div>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                Lantikan {{ $nurse->appointed_at?->format('d/m/Y') ?: '-' }}
            </p>
        </div>
        <div class="flex h-full flex-col bg-white p-5 dark:bg-gray-900">
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Status amalan') }}</div>
            <div class="mt-3 flex flex-1 items-center">
                <div @class([
                    'flex h-12 w-12 items-center justify-center rounded-full',
                    'bg-success-500/15 text-success-600 dark:bg-success-400/15 dark:text-success-400' => $profile['canPractice'],
                    'bg-danger-500/15 text-danger-600 dark:bg-danger-400/15 dark:text-danger-400' => ! $profile['canPractice'],
                ])>
                    <x-filament::icon
                        :icon="$profile['canPractice'] ? \Filament\Support\Icons\Heroicon::OutlinedCheckCircle : \Filament\Support\Icons\Heroicon::OutlinedXCircle"
                        class="h-7 w-7"
                        :aria-label="$profile['practiceLabel']"
                        :title="$profile['practiceLabel']"
                    />
                </div>
            </div>
        </div>
    </div>
</section>
