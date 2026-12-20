@php
    $summary = $statistics->summary();
    $breakdown = $statistics->breakdown();
    $percent = fn (int $part): string => $summary['total'] === 0 ? '0%' : round($part / $summary['total'] * 100).'%';
@endphp

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-filament::section>
        <div class="text-sm text-gray-500 dark:text-gray-400">Jururawat aktif</div>
        <div class="mt-1 text-3xl font-semibold tracking-tight tabular-nums">{{ number_format($summary['total']) }}</div>
        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
            Perempuan {{ number_format($summary['female']) }} · Lelaki {{ number_format($summary['male']) }}
        </div>
    </x-filament::section>
    @foreach (['jururawat', 'jm', 'pj_bidan'] as $category)
        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\NursingStatistics::CATEGORIES[$category] }}</div>
            <div class="mt-1 text-3xl font-semibold tracking-tight tabular-nums">{{ number_format($summary['categories'][$category]) }}</div>
            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $percent($summary['categories'][$category]) }} daripada jumlah</div>
        </x-filament::section>
    @endforeach
    <x-filament::section>
        <div class="text-sm text-gray-500 dark:text-gray-400">Ada pos basik</div>
        <div class="mt-1 text-3xl font-semibold tracking-tight tabular-nums">{{ number_format($summary['post_basic']) }}</div>
        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $percent($summary['post_basic']) }} jururawat aktif</div>
    </x-filament::section>
    <x-filament::section>
        <div class="text-sm text-gray-500 dark:text-gray-400">Berijazah (Sarjana Muda ke atas)</div>
        <div class="mt-1 text-3xl font-semibold tracking-tight tabular-nums">{{ number_format($summary['degree']) }}</div>
        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $percent($summary['degree']) }} jururawat aktif</div>
    </x-filament::section>
    <x-filament::section>
        <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\NursingStatistics::CATEGORIES['lain'] }}</div>
        <div class="mt-1 text-3xl font-semibold tracking-tight tabular-nums">{{ number_format($summary['categories']['lain']) }}</div>
        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">PPP, JSPS atau tiada gred</div>
    </x-filament::section>
    @if (\App\Support\EstablishmentStatistics::canView(auth()->user()))
        @php
            $posts = $establishment->summary();
        @endphp
        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">Jawatan kosong</div>
            @if ($posts['posts'] === 0)
                <div class="mt-1 text-lg font-medium text-gray-400 dark:text-gray-500">Tiada waran direkod</div>
                <a href="{{ \App\Filament\Pages\Perjawatan::getUrl() }}" class="mt-1 block text-xs font-medium text-primary-600 underline dark:text-primary-400">Masukkan perjawatan</a>
            @else
                <div class="mt-1 text-3xl font-semibold tracking-tight tabular-nums">{{ number_format($posts['vacant']) }}</div>
                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ round($posts['vacant'] / $posts['posts'] * 100) }}% daripada {{ number_format($posts['posts']) }} jawatan
                    @if ($posts['over'] > 0)
                        · lebih isi {{ number_format($posts['over']) }}
                    @endif
                </div>
            @endif
        </x-filament::section>
    @endif
</div>

<x-filament::section class="mt-6" :heading="'Mengikut '.strtolower($breakdown['by'])">
    @if ($breakdown['rows'] === [])
        <p class="text-sm text-gray-500 dark:text-gray-400">Tiada jururawat aktif dalam tapisan ini.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm tabular-nums">
                <thead>
                    <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="px-3 py-2 text-start font-medium">{{ $breakdown['by'] }}</th>
                        <th class="px-3 py-2 text-end font-medium">Jumlah aktif</th>
                        <th class="px-3 py-2 text-end font-medium">Jururawat</th>
                        <th class="px-3 py-2 text-end font-medium">JM</th>
                        <th class="px-3 py-2 text-end font-medium">PJ &amp; Bidan</th>
                        <th class="px-3 py-2 text-end font-medium">Pos basik</th>
                        <th class="px-3 py-2 text-end font-medium">Berijazah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($breakdown['rows'] as $row)
                        <tr class="border-b border-gray-100 last:border-0 dark:border-white/5">
                            <td class="px-3 py-2 text-gray-950 dark:text-white">{{ $row['label'] }}</td>
                            <td class="px-3 py-2 text-end font-medium">{{ number_format($row['total']) }}</td>
                            <td class="px-3 py-2 text-end">{{ number_format($row['jururawat']) }}</td>
                            <td class="px-3 py-2 text-end">{{ number_format($row['jm']) }}</td>
                            <td class="px-3 py-2 text-end">{{ number_format($row['pj_bidan']) }}</td>
                            <td class="px-3 py-2 text-end">{{ number_format($row['post_basic']) }}</td>
                            <td class="px-3 py-2 text-end">{{ number_format($row['degree']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>
