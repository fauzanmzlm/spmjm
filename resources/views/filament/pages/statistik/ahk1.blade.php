@php
    $result = $movements->ahk1();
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

<div class="mt-6">
    @livewire(\App\Livewire\Statistik\Ahk1Table::class, [
        'stateId' => $this->stateId,
        'sector' => $this->sector,
        'facilityId' => $this->facilityId,
        'month' => $this->month,
    ], key('ahk1-table-'.$this->month.'-'.($this->stateId ?? 'all').'-'.($this->sector ?? 'all').'-'.($this->facilityId ?? 'all')))
</div>
