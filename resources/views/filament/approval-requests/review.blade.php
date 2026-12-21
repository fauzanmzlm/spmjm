@php
    $nurse = $review['nurse'];
@endphp

<div class="space-y-6">
    <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div
            class="relative flex min-h-44 items-center bg-gray-900 bg-cover bg-right p-6"
            style="background-image: url('{{ asset('hospital-profil.jpg') }}');"
        >
            <div class="absolute inset-0 bg-linear-to-r from-gray-950/90 via-gray-950/65 to-gray-950/35"></div>
            <div class="relative flex w-full min-w-0 flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-start gap-4">
                    @if ($review['photoUrl'])
                        <img
                            src="{{ $review['photoUrl'] }}"
                            alt="{{ $nurse?->name }}"
                            class="h-20 w-20 shrink-0 rounded-full object-cover ring-1 ring-white/20"
                        >
                    @endif
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-2xl font-semibold tracking-tight text-white">{{ $nurse?->name ?: '-' }}</h2>
                            @if ($nurse)
                                <x-filament::badge :color="$nurse->current_status === 'aktif' ? 'success' : ($nurse->isDeceased() ? 'danger' : 'gray')">
                                    {{ $review['nurseStatusLabel'] }}
                                </x-filament::badge>
                            @endif
                            <x-filament::badge color="gray">{{ $review['requestTypeLabel'] }}</x-filament::badge>
                            <x-filament::badge :color="$review['approvalStatusColor']">
                                {{ $review['approvalStatusLabel'] }}
                            </x-filament::badge>
                        </div>
                        <p class="mt-1 text-sm text-white/80">
                            {{ $nurse?->staff_no ?: '-' }}
                            <span class="text-white/40">/</span>
                            {{ $nurse?->grade?->name ?: 'Tiada gred' }}
                        </p>
                        <p class="mt-1 text-sm text-white/70">
                            {{ $nurse?->ward?->name ?: 'Tiada wad' }}
                            <span class="text-white/40">/</span>
                            {{ $nurse?->facility?->name ?: 'Tiada fasiliti' }}
                        </p>
                    </div>
                </div>

                @if ($review['nurseUrl'])
                    <x-filament::button
                        tag="a"
                        :href="$review['nurseUrl']"
                        color="gray"
                        size="sm"
                        :icon="\Filament\Support\Icons\Heroicon::OutlinedEye"
                    >
                        {{ \App\Support\Labels::titleCase('Buka profil') }}
                    </x-filament::button>
                @endif
            </div>
        </div>

        <div class="grid gap-px bg-gray-100 dark:bg-white/10 md:grid-cols-2 xl:grid-cols-4">
            <div class="bg-white p-5 dark:bg-gray-900">
                <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Pemohon') }}</div>
                <div class="mt-2 font-medium text-gray-950 dark:text-white">{{ $review['makerName'] }}</div>
            </div>
            <div class="bg-white p-5 dark:bg-gray-900">
                <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Dihantar') }}</div>
                <div class="mt-2 font-medium text-gray-950 dark:text-white">{{ $review['submittedAt'] }}</div>
            </div>
            <div class="bg-white p-5 dark:bg-gray-900">
                <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Pengesah') }}</div>
                <div class="mt-2 font-medium text-gray-950 dark:text-white">{{ $review['checkerName'] }}</div>
            </div>
            <div class="bg-white p-5 dark:bg-gray-900">
                <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Diputuskan') }}</div>
                <div class="mt-2 font-medium text-gray-950 dark:text-white">{{ $review['decidedAt'] }}</div>
            </div>
        </div>
    </section>

    <x-filament::section>
        <x-slot name="heading">{{ \App\Support\Labels::titleCase('Perubahan') }}</x-slot>

        @if ($review['isProfile'])
            <div class="grid gap-4 sm:hidden">
                @forelse ($review['profileChanges'] as $change)
                    <div class="border-b border-gray-100 pb-4 last:border-0 last:pb-0 dark:border-white/5">
                        <div class="font-medium text-gray-950 dark:text-white">{{ $change['label'] }}</div>
                        <div class="mt-3 grid grid-cols-2 gap-3">
                            <div class="min-w-0">
                                <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Lama') }}</div>
                                <div class="mt-1 break-words text-gray-600 dark:text-gray-300">{{ $change['old'] }}</div>
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Baharu') }}</div>
                                <div class="mt-1 break-words font-medium text-gray-950 dark:text-white">{{ $change['new'] }}</div>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">Tiada perubahan.</p>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-400">
                            <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Medan') }}</th>
                            <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Lama') }}</th>
                            <th class="py-2 font-medium">{{ \App\Support\Labels::titleCase('Baharu') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($review['profileChanges'] as $change)
                            <tr class="border-b border-gray-100 last:border-0 dark:border-white/5">
                                <td class="py-3 pr-4 font-medium break-words text-gray-950 dark:text-white">{{ $change['label'] }}</td>
                                <td class="py-3 pr-4 break-words text-gray-600 dark:text-gray-300">{{ $change['old'] }}</td>
                                <td class="py-3 break-words font-medium text-gray-950 dark:text-white">{{ $change['new'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-3 text-gray-500 dark:text-gray-400">Tiada perubahan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Tajuk') }}</div>
                    <div class="mt-1 font-medium text-gray-950 dark:text-white">{{ $review['documentTitle'] }}</div>
                </div>
                @if ($review['documentDownloadUrl'])
                    <x-filament::button
                        tag="a"
                        :href="$review['documentDownloadUrl']"
                        color="gray"
                        size="sm"
                        :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowDownTray"
                        target="_blank"
                    >
                        {{ \App\Support\Labels::titleCase('Muat turun') }}
                    </x-filament::button>
                @endif
            </div>
        @endif
    </x-filament::section>

    @if ($review['isPending'])
        <x-filament::callout
            color="warning"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedClock"
            :heading="\App\Support\Labels::titleCase('Menunggu pengesahan')"
        />
    @else
        <x-filament::section>
            <x-slot name="heading">{{ \App\Support\Labels::titleCase('Keputusan') }}</x-slot>
            <dl class="grid gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Pengesah') }}</dt>
                    <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $review['checkerName'] }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Diputuskan') }}</dt>
                    <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $review['decidedAt'] }}</dd>
                </div>
                <div class="sm:col-span-3">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Catatan') }}</dt>
                    <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $review['remarks'] }}</dd>
                </div>
            </dl>
        </x-filament::section>
    @endif
</div>
