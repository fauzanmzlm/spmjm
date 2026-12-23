@php
    $result = $statistics->ahk13();
    $columnGroups = \App\Support\ReturnColumns::ahk13();
    $columnTones = [
        'Ijazah Sarjana Muda' => [
            'header' => 'bg-sky-100 text-sky-950 dark:bg-sky-500/25 dark:text-sky-50',
            'headerTotal' => 'bg-sky-200 text-sky-950 dark:bg-sky-500/35 dark:text-white',
            'cell' => 'bg-sky-50 dark:bg-sky-500/10',
            'cellAlt' => 'bg-sky-100/70 dark:bg-sky-500/15',
            'total' => 'bg-sky-100 font-semibold dark:bg-sky-500/20',
            'border' => 'border-s-2 border-sky-300 dark:border-sky-400/40',
        ],
        'Sarjana' => [
            'header' => 'bg-violet-100 text-violet-950 dark:bg-violet-500/25 dark:text-violet-50',
            'headerTotal' => 'bg-violet-200 text-violet-950 dark:bg-violet-500/35 dark:text-white',
            'cell' => 'bg-violet-50 dark:bg-violet-500/10',
            'cellAlt' => 'bg-violet-100/70 dark:bg-violet-500/15',
            'total' => 'bg-violet-100 font-semibold dark:bg-violet-500/20',
            'border' => 'border-s-2 border-violet-300 dark:border-violet-400/40',
        ],
        'PhD' => [
            'header' => 'bg-teal-100 text-teal-950 dark:bg-teal-500/25 dark:text-teal-50',
            'headerTotal' => 'bg-teal-200 text-teal-950 dark:bg-teal-500/35 dark:text-white',
            'cell' => 'bg-teal-50 dark:bg-teal-500/10',
            'cellAlt' => 'bg-teal-100/70 dark:bg-teal-500/15',
            'total' => 'bg-teal-100 font-semibold dark:bg-teal-500/20',
            'border' => 'border-s-2 border-teal-300 dark:border-teal-400/40',
        ],
    ];
@endphp

<p class="mb-3 text-sm text-gray-500 dark:text-gray-400">BKJ-BOR-AHK 13 · Bilangan jururawat berijazah mengikut gred dan sektor fasiliti. Jumlah turut mengira jururawat di fasiliti tanpa sektor.</p>

@include('filament.pages.statistik._grade-table', [
    'result' => $result,
    'columnGroups' => $columnGroups,
    'columnTones' => $columnTones,
    'emphasizeRows' => true,
])
