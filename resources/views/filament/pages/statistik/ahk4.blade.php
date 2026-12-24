@php
    $result = $establishment->ahk4();
    $columnGroups = \App\Support\ReturnColumns::ahk4();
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
    'description' => 'BKJ-BOR-AHK 4 · Jawatan U41/U42 mengikut fasiliti. K U42 = J U42 − U9 (U42); K U41 = J U41 − (U10 Fleksi + U9 Post-Reg + U9 Pre-Reg + Kontrak Interim).',
])

@include('filament.pages.statistik._grade-table', [
    'result' => $result,
    'columnGroups' => $columnGroups,
    'columnTones' => $columnTones,
    'emphasizeRows' => true,
    'rowHeader' => 'Fasiliti',
    'emptyMessage' => 'Tiada jawatan U41/U42 atau isi dalam tapisan ini.',
])
