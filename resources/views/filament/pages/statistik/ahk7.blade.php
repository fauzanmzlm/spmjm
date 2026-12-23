@php
    $result = $statistics->ahk7();
    $columnGroups = \App\Support\ReturnColumns::ahk7($result['specializations']);
    $columnTones = [
        'Jumlah pengisian' => [
            'header' => 'bg-slate-200 text-slate-800 dark:bg-slate-500/30 dark:text-slate-100',
            'headerTotal' => 'bg-slate-300 text-slate-900 dark:bg-slate-500/40 dark:text-white',
            'cell' => 'bg-slate-50 dark:bg-slate-500/10',
            'cellAlt' => 'bg-slate-100 dark:bg-slate-500/15',
            'total' => 'bg-slate-100 font-semibold dark:bg-slate-500/20',
            'border' => 'border-s-2 border-slate-300 dark:border-slate-400/40',
        ],
        'Pengkhususan (Pos Basik)' => [
            'header' => 'bg-teal-100 text-teal-950 dark:bg-teal-500/25 dark:text-teal-50',
            'headerTotal' => 'bg-teal-200 text-teal-950 dark:bg-teal-500/35 dark:text-white',
            'cell' => 'bg-teal-50 dark:bg-teal-500/10',
            'cellAlt' => 'bg-teal-100/70 dark:bg-teal-500/15',
            'total' => 'bg-teal-100 font-semibold dark:bg-teal-500/20',
            'border' => 'border-s-2 border-teal-300 dark:border-teal-400/40',
        ],
    ];
@endphp

<p class="mb-3 text-sm text-gray-500 dark:text-gray-400">BKJ-BOR-AHK 7 · Bilangan jururawat yang memiliki setiap pos basik. Seorang jururawat dengan dua pos basik dikira dalam kedua-dua lajur. Guna tapisan sektor untuk blok JKN / Perubatan / Kesihatan Awam.</p>

@include('filament.pages.statistik._data-warning', [
    'message' => $result['unmatched'] ? $result['unmatched'].' rekod pos basik tidak sepadan dengan senarai Pos Basik (bidang ditaip bebas) dan tidak dikira.' : null,
])

@include('filament.pages.statistik._grade-table', [
    'result' => $result,
    'columnGroups' => $columnGroups,
    'columnTones' => $columnTones,
    'emphasizeRows' => true,
])
