@php
    $result = $movements->ahk1();
    $rows = $movements->ahk1Rows();
    $columnGroups = \App\Support\ReturnColumns::ahk1();
    $columnTones = [
        'Sebab' => [
            'header' => 'bg-amber-100 text-amber-950 dark:bg-amber-500/25 dark:text-amber-50',
            'headerTotal' => 'bg-amber-200 text-amber-950 dark:bg-amber-500/35 dark:text-white',
            'cell' => 'bg-amber-50 dark:bg-amber-500/10',
            'cellAlt' => 'bg-amber-100/70 dark:bg-amber-500/15',
            'total' => 'bg-amber-100 font-semibold dark:bg-amber-500/20',
            'border' => 'border-s-2 border-amber-300 dark:border-amber-400/40',
        ],
        'Jumlah' => [
            'header' => 'bg-slate-200 text-slate-800 dark:bg-slate-500/30 dark:text-slate-100',
            'headerTotal' => 'bg-slate-300 text-slate-900 dark:bg-slate-500/40 dark:text-white',
            'cell' => 'bg-slate-50 dark:bg-slate-500/10',
            'cellAlt' => 'bg-slate-100 dark:bg-slate-500/15',
            'total' => 'bg-slate-100 font-semibold dark:bg-slate-500/20',
            'border' => 'border-s-2 border-slate-300 dark:border-slate-400/40',
        ],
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

@include('filament.pages.statistik._grade-table', [
    'result' => $result,
    'columnGroups' => $columnGroups,
    'columnTones' => $columnTones,
    'emphasizeRows' => true,
])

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
                        <th class="px-3 py-2 text-start font-medium">Pos Basik</th>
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
