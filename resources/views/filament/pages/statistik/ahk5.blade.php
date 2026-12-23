@php
    $result = $statistics->ahk5();
    $columnGroups = \App\Support\ReturnColumns::ahk5();
    $gaps = array_filter([
        $result['unclassified']['gender'] ? $result['unclassified']['gender'].' tiada jantina' : null,
        $result['unclassified']['race'] ? $result['unclassified']['race'].' tiada bangsa' : null,
        $result['unclassified']['age'] ? $result['unclassified']['age'].' tiada tarikh lahir atau umur di luar 20-60' : null,
    ]);
    $columnTones = [
        'Isian' => [
            'header' => 'bg-slate-200 text-slate-800 dark:bg-slate-500/30 dark:text-slate-100',
            'headerTotal' => 'bg-slate-300 text-slate-900 dark:bg-slate-500/40 dark:text-white',
            'cell' => 'bg-slate-50 dark:bg-slate-500/10',
            'cellAlt' => 'bg-slate-100 dark:bg-slate-500/15',
            'total' => 'bg-slate-100 font-semibold dark:bg-slate-500/20',
            'border' => 'border-s-2 border-slate-300 dark:border-slate-400/40',
        ],
        'Perempuan · bangsa' => [
            'header' => 'bg-rose-100 text-rose-950 dark:bg-rose-500/25 dark:text-rose-50',
            'headerTotal' => 'bg-rose-200 text-rose-950 dark:bg-rose-500/35 dark:text-white',
            'cell' => 'bg-rose-50 dark:bg-rose-500/10',
            'cellAlt' => 'bg-rose-100/70 dark:bg-rose-500/15',
            'total' => 'bg-rose-100 font-semibold dark:bg-rose-500/20',
            'border' => 'border-s-2 border-rose-300 dark:border-rose-400/40',
        ],
        'Lelaki · bangsa' => [
            'header' => 'bg-sky-100 text-sky-950 dark:bg-sky-500/25 dark:text-sky-50',
            'headerTotal' => 'bg-sky-200 text-sky-950 dark:bg-sky-500/35 dark:text-white',
            'cell' => 'bg-sky-50 dark:bg-sky-500/10',
            'cellAlt' => 'bg-sky-100/70 dark:bg-sky-500/15',
            'total' => 'bg-sky-100 font-semibold dark:bg-sky-500/20',
            'border' => 'border-s-2 border-sky-300 dark:border-sky-400/40',
        ],
        'Perempuan · umur' => [
            'header' => 'bg-violet-100 text-violet-950 dark:bg-violet-500/25 dark:text-violet-50',
            'headerTotal' => 'bg-violet-200 text-violet-950 dark:bg-violet-500/35 dark:text-white',
            'cell' => 'bg-violet-50 dark:bg-violet-500/10',
            'cellAlt' => 'bg-violet-100/70 dark:bg-violet-500/15',
            'total' => 'bg-violet-100 font-semibold dark:bg-violet-500/20',
            'border' => 'border-s-2 border-violet-300 dark:border-violet-400/40',
        ],
        'Lelaki · umur' => [
            'header' => 'bg-teal-100 text-teal-950 dark:bg-teal-500/25 dark:text-teal-50',
            'headerTotal' => 'bg-teal-200 text-teal-950 dark:bg-teal-500/35 dark:text-white',
            'cell' => 'bg-teal-50 dark:bg-teal-500/10',
            'cellAlt' => 'bg-teal-100/70 dark:bg-teal-500/15',
            'total' => 'bg-teal-100 font-semibold dark:bg-teal-500/20',
            'border' => 'border-s-2 border-teal-300 dark:border-teal-400/40',
        ],
    ];
@endphp

<p class="mb-3 text-sm text-gray-500 dark:text-gray-400">BKJ-BOR-AHK 5 · Kedudukan anggota kejururawatan mengikut jantina, bangsa (M = Melayu, C = Cina, I = India, LL = Lain-lain) dan kumpulan umur.</p>

@include('filament.pages.statistik._data-warning', [
    'message' => $gaps ? 'Tidak dikira dalam pecahan: '.implode(', ', $gaps).'. Jumlah isian tetap mengira mereka.' : null,
])

@include('filament.pages.statistik._grade-table', [
    'result' => $result,
    'columnGroups' => $columnGroups,
    'columnTones' => $columnTones,
    'emphasizeRows' => true,
])
