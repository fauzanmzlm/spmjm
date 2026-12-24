@php
    $result = $establishment->ahk3();
    $columnGroups = \App\Support\ReturnColumns::ahk3();
    $columnTones = [
        'Jururawat' => [
            'header' => 'bg-sky-100 text-sky-950 dark:bg-sky-500/25 dark:text-sky-50',
            'headerTotal' => 'bg-sky-200 text-sky-950 dark:bg-sky-500/35 dark:text-white',
            'cell' => 'bg-sky-50 dark:bg-sky-500/10',
            'cellAlt' => 'bg-sky-100/70 dark:bg-sky-500/15',
            'total' => 'bg-sky-100 font-semibold dark:bg-sky-500/20',
            'border' => 'border-s-2 border-sky-300 dark:border-sky-400/40',
        ],
        'Jururawat Masyarakat' => [
            'header' => 'bg-teal-100 text-teal-950 dark:bg-teal-500/25 dark:text-teal-50',
            'headerTotal' => 'bg-teal-200 text-teal-950 dark:bg-teal-500/35 dark:text-white',
            'cell' => 'bg-teal-50 dark:bg-teal-500/10',
            'cellAlt' => 'bg-teal-100/70 dark:bg-teal-500/15',
            'total' => 'bg-teal-100 font-semibold dark:bg-teal-500/20',
            'border' => 'border-s-2 border-teal-300 dark:border-teal-400/40',
        ],
        'Penolong Jururawat' => [
            'header' => 'bg-violet-100 text-violet-950 dark:bg-violet-500/25 dark:text-violet-50',
            'headerTotal' => 'bg-violet-200 text-violet-950 dark:bg-violet-500/35 dark:text-white',
            'cell' => 'bg-violet-50 dark:bg-violet-500/10',
            'cellAlt' => 'bg-violet-100/70 dark:bg-violet-500/15',
            'total' => 'bg-violet-100 font-semibold dark:bg-violet-500/20',
            'border' => 'border-s-2 border-violet-300 dark:border-violet-400/40',
        ],
        'Bidan Terlatih' => [
            'header' => 'bg-rose-100 text-rose-950 dark:bg-rose-500/25 dark:text-rose-50',
            'headerTotal' => 'bg-rose-200 text-rose-950 dark:bg-rose-500/35 dark:text-white',
            'cell' => 'bg-rose-50 dark:bg-rose-500/10',
            'cellAlt' => 'bg-rose-100/70 dark:bg-rose-500/15',
            'total' => 'bg-rose-100 font-semibold dark:bg-rose-500/20',
            'border' => 'border-s-2 border-rose-300 dark:border-rose-400/40',
        ],
        'Jururawat Kontrak' => [
            'header' => 'bg-amber-100 text-amber-950 dark:bg-amber-500/25 dark:text-amber-50',
            'headerTotal' => 'bg-amber-200 text-amber-950 dark:bg-amber-500/35 dark:text-white',
            'cell' => 'bg-amber-50 dark:bg-amber-500/10',
            'cellAlt' => 'bg-amber-100/70 dark:bg-amber-500/15',
            'total' => 'bg-amber-100 font-semibold dark:bg-amber-500/20',
            'border' => 'border-s-2 border-amber-300 dark:border-amber-400/40',
        ],
        'Lain-lain' => [
            'header' => 'bg-indigo-100 text-indigo-950 dark:bg-indigo-500/25 dark:text-indigo-50',
            'headerTotal' => 'bg-indigo-200 text-indigo-950 dark:bg-indigo-500/35 dark:text-white',
            'cell' => 'bg-indigo-50 dark:bg-indigo-500/10',
            'cellAlt' => 'bg-indigo-100/70 dark:bg-indigo-500/15',
            'total' => 'bg-indigo-100 font-semibold dark:bg-indigo-500/20',
            'border' => 'border-s-2 border-indigo-300 dark:border-indigo-400/40',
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

@include('filament.pages.statistik._establishment-note', [
    'description' => 'BKJ-BOR-AHK 3 · Perjawatan mengikut fasiliti dan kategori. Klinik dijumlahkan ke dalam PKD masing-masing.',
])

@include('filament.pages.statistik._grade-table', [
    'result' => $result,
    'columnGroups' => $columnGroups,
    'columnTones' => $columnTones,
    'emphasizeRows' => true,
    'rowHeader' => 'Fasiliti',
    'emptyMessage' => 'Tiada jawatan atau isi dalam tapisan ini.',
])
