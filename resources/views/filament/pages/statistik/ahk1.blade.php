@php
    $result = $movements->ahk1();
    $rows = $movements->ahk1Rows();
    $columnGroups = [
        ['label' => 'Sebab', 'columns' => \App\Support\WorkforceMovementStatistics::AHK1_REASONS],
        ['label' => null, 'columns' => ['jumlah' => 'Jumlah']],
    ];
@endphp

<div class="mb-3 flex flex-wrap items-center justify-between gap-3 text-sm text-gray-500 dark:text-gray-400">
    <p>BKJ-BOR-AHK 1 · Jururawat pelbagai kategori yang bersara, berhenti atau meninggal dunia pada {{ $this->monthLabel() }}, mengikut gred semasa pemisahan.</p>
    <a href="{{ \App\Filament\Pages\PemisahanPerkhidmatan::getUrl() }}" class="font-medium text-primary-600 underline dark:text-primary-400">Rekod pemisahan</a>
</div>

@include('filament.pages.statistik._data-warning', [
    'message' => $result['unclassified'] > 0
        ? $result['unclassified'].' jururawat tidak dikira dalam jadual kerana tiada gred.'
        : null,
])

@include('filament.pages.statistik._grade-table', ['result' => $result, 'columnGroups' => $columnGroups])

<x-filament::section class="mt-6" :heading="'Senarai nama ('.count($rows).')'">
    @if ($rows === [])
        <p class="text-sm text-gray-500 dark:text-gray-400">Tiada pemisahan atau kematian direkod pada bulan ini dalam tapisan ini.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-start text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="px-3 py-2 text-start font-medium">Bil</th>
                        <th class="px-3 py-2 text-start font-medium">Nama</th>
                        <th class="px-3 py-2 text-start font-medium">No. KP</th>
                        <th class="px-3 py-2 text-end font-medium">Umur</th>
                        <th class="px-3 py-2 text-start font-medium">Bangsa</th>
                        <th class="px-3 py-2 text-start font-medium">Jantina</th>
                        <th class="px-3 py-2 text-start font-medium">Gred</th>
                        <th class="px-3 py-2 text-start font-medium">Tempat bertugas</th>
                        <th class="px-3 py-2 text-start font-medium">Pos basik</th>
                        <th class="px-3 py-2 text-start font-medium">Tarikh</th>
                        <th class="px-3 py-2 text-start font-medium">Sebab</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-b border-gray-100 align-top last:border-0 dark:border-white/5">
                            <td class="px-3 py-2 tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-3 py-2 whitespace-nowrap text-gray-950 dark:text-white">{{ $row['name'] }}</td>
                            <td class="px-3 py-2 whitespace-nowrap tabular-nums">{{ $row['ic'] }}</td>
                            <td class="px-3 py-2 text-end tabular-nums">{{ $row['age'] ?? '-' }}</td>
                            <td class="px-3 py-2">{{ $row['race'] }}</td>
                            <td class="px-3 py-2">{{ $row['gender'] }}</td>
                            <td class="px-3 py-2">{{ $row['grade'] }}</td>
                            <td class="px-3 py-2">{{ $row['facility'] }}</td>
                            <td class="px-3 py-2">{{ $row['post_basics'] === [] ? '-' : implode(', ', $row['post_basics']) }}</td>
                            <td class="px-3 py-2 whitespace-nowrap tabular-nums">{{ $row['date'] }}</td>
                            <td class="px-3 py-2 whitespace-nowrap">{{ $row['reason'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>
