@php
    $result = $establishment->ahk2();
    $columnGroups = \App\Support\ReturnColumns::ahk2();
    $columnTones = [
        'Jawatan (J)' => [
            'header' => 'bg-sky-100 text-sky-950 dark:bg-sky-500/25 dark:text-sky-50',
            'headerTotal' => 'bg-sky-200 text-sky-950 dark:bg-sky-500/35 dark:text-white',
            'cell' => 'bg-sky-50 dark:bg-sky-500/10',
            'cellAlt' => 'bg-sky-100/70 dark:bg-sky-500/15',
            'total' => 'bg-sky-100 font-semibold dark:bg-sky-500/20',
            'border' => 'border-s-2 border-sky-300 dark:border-sky-400/40',
        ],
        'Isi (I)' => [
            'header' => 'bg-teal-100 text-teal-950 dark:bg-teal-500/25 dark:text-teal-50',
            'headerTotal' => 'bg-teal-200 text-teal-950 dark:bg-teal-500/35 dark:text-white',
            'cell' => 'bg-teal-50 dark:bg-teal-500/10',
            'cellAlt' => 'bg-teal-100/70 dark:bg-teal-500/15',
            'total' => 'bg-teal-100 font-semibold dark:bg-teal-500/20',
            'border' => 'border-s-2 border-teal-300 dark:border-teal-400/40',
        ],
        'Kosong (K)' => [
            'header' => 'bg-amber-100 text-amber-950 dark:bg-amber-500/25 dark:text-amber-50',
            'headerTotal' => 'bg-amber-200 text-amber-950 dark:bg-amber-500/35 dark:text-white',
            'cell' => 'bg-amber-50 dark:bg-amber-500/10',
            'cellAlt' => 'bg-amber-100/70 dark:bg-amber-500/15',
            'total' => 'bg-amber-100 font-semibold dark:bg-amber-500/20',
            'border' => 'border-s-2 border-amber-300 dark:border-amber-400/40',
        ],
    ];
@endphp

@include('filament.pages.statistik._establishment-note', [
    'description' => 'BKJ-BOR-AHK 2 · Perjawatan mengikut barisan jawatan dan sektor (U = Pengurusan JKN, P = Perubatan, K = Kesihatan Awam). Baris kecil menunjukkan gred yang mengisi barisan itu.',
])

@include('filament.pages.statistik._grade-table', [
    'result' => $result,
    'columnGroups' => $columnGroups,
    'columnTones' => $columnTones,
    'emphasizeRows' => true,
    'rowHeader' => 'Barisan jawatan / Gred',
    'emptyMessage' => 'Tiada barisan jawatan.',
])
