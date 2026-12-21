@php
    $result = $statistics->ahk6(\App\Filament\Pages\Statistik::AHK6_ROW_LIMIT);
@endphp

<p class="mb-3 text-sm text-gray-500 dark:text-gray-400">BKJ-BOR-AHK 6 · Senarai jururawat yang mempunyai sijil pos basik, ijazah sarjana muda, sarjana atau PhD.</p>

<x-filament::section>
    @if ($result['rows'] === [])
        <p class="text-sm text-gray-500 dark:text-gray-400">Tiada jururawat aktif dengan kelayakan ini dalam tapisan.</p>
    @else
        @if ($result['total'] > count($result['rows']))
            <p class="mb-3 text-sm text-gray-500 dark:text-gray-400">Memaparkan {{ count($result['rows']) }} daripada {{ number_format($result['total']) }} rekod.</p>
        @endif
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="px-3 py-2 text-start font-medium">Bil</th>
                        <th class="px-3 py-2 text-start font-medium">Nama</th>
                        <th class="px-3 py-2 text-start font-medium">No. KP</th>
                        <th class="px-3 py-2 text-start font-medium">Gred</th>
                        <th class="px-3 py-2 text-start font-medium">Fasiliti</th>
                        <th class="px-3 py-2 text-start font-medium">Pos basik (tarikh tamat)</th>
                        @foreach (\App\Support\NursingStatistics::DEGREE_LEVELS as $label)
                            <th class="px-3 py-2 text-start font-medium">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($result['rows'] as $row)
                        <tr class="border-b border-gray-100 align-top last:border-0 dark:border-white/5">
                            <td class="px-3 py-2 tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-3 py-2 font-medium text-gray-950 dark:text-white">{{ $row['name'] }}</td>
                            <td class="px-3 py-2 tabular-nums">{{ $row['ic'] }}</td>
                            <td class="px-3 py-2">{{ $row['grade'] }}</td>
                            <td class="px-3 py-2">{{ $row['facility'] }}</td>
                            <td class="px-3 py-2">
                                @forelse ($row['post_basics'] as $postBasic)
                                    <div>{{ $loop->iteration }}. {{ $postBasic }}</div>
                                @empty
                                    -
                                @endforelse
                            </td>
                            @foreach ($row['degrees'] as $degree)
                                <td class="px-3 py-2">{{ $degree ?? '-' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>
