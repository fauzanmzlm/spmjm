@php
    $result = $movements->gainLost();
@endphp

<p class="mb-3 text-sm text-gray-500 dark:text-gray-400">
    Pertambahan dan kehilangan anggota kejururawatan pada {{ $this->monthLabel() }}. Pertukaran dikira apabila penempatan baharu merentas sempadan tapisan (fasiliti atau negeri); paparan seluruh negara tidak menunjukkan pertukaran.
</p>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-filament::section>
        <div class="text-sm text-gray-500 dark:text-gray-400">Pertambahan</div>
        <div class="mt-1 text-3xl font-semibold tracking-tight tabular-nums">{{ $result['gains'] }}</div>
        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Baru lantik dan bertukar masuk</div>
    </x-filament::section>
    <x-filament::section>
        <div class="text-sm text-gray-500 dark:text-gray-400">Kehilangan</div>
        <div class="mt-1 text-3xl font-semibold tracking-tight tabular-nums">{{ $result['losses'] }}</div>
        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Berhenti, meninggal, bersara dan bertukar keluar</div>
    </x-filament::section>
    <x-filament::section>
        <div class="text-sm text-gray-500 dark:text-gray-400">Bersih</div>
        <div class="mt-1 text-3xl font-semibold tracking-tight tabular-nums">{{ $result['gains'] - $result['losses'] > 0 ? '+' : '' }}{{ $result['gains'] - $result['losses'] }}</div>
        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Kenaikan pangkat tidak mengubah bilangan</div>
    </x-filament::section>
    <x-filament::section>
        <div class="text-sm text-gray-500 dark:text-gray-400">Mengikut jenis</div>
        <div class="mt-1 grid gap-0.5 text-xs text-gray-600 dark:text-gray-300">
            @foreach (\App\Support\WorkforceMovementStatistics::MOVEMENTS as $key => $label)
                <div class="flex justify-between gap-3"><span>{{ $label }}</span><span class="tabular-nums">{{ $result['counts'][$key] }}</span></div>
            @endforeach
        </div>
    </x-filament::section>
</div>

<x-filament::section class="mt-6">
    @if ($result['rows'] === [])
        <p class="text-sm text-gray-500 dark:text-gray-400">Tiada pergerakan anggota pada bulan ini dalam tapisan ini.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="px-3 py-2 text-start font-medium">Bil</th>
                        <th class="px-3 py-2 text-start font-medium">Nama</th>
                        <th class="px-3 py-2 text-start font-medium">Jawatan / Gred</th>
                        <th class="px-3 py-2 text-start font-medium">Pergerakan</th>
                        <th class="px-3 py-2 text-start font-medium">Tarikh</th>
                        <th class="px-3 py-2 text-start font-medium">Tempat</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($result['rows'] as $row)
                        <tr class="border-b border-gray-100 last:border-0 dark:border-white/5">
                            <td class="px-3 py-2 tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-3 py-2 text-gray-950 dark:text-white">{{ $row['name'] }}</td>
                            <td class="px-3 py-2">{{ $row['grade'] }}</td>
                            <td class="px-3 py-2 whitespace-nowrap">{{ $row['movement'] }}</td>
                            <td class="px-3 py-2 whitespace-nowrap tabular-nums">{{ $row['date'] }}</td>
                            <td class="px-3 py-2">{{ $row['place'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>
