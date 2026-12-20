@php
    $result = $establishment->ahk4();
    $columnGroups = [
        ['label' => 'Jawatan (J)', 'columns' => ['J_U42' => 'U42', 'J_U41' => 'U41', 'J_jumlah' => 'Jumlah']],
        [
            'label' => 'Isi (I)',
            'columns' => collect(\App\Support\EstablishmentStatistics::AHK4_GRADES)
                ->mapWithKeys(fn ($label, $code) => ["I_{$code}" => $label])
                ->put('I_jumlah', 'Jumlah')
                ->all(),
        ],
        ['label' => 'Kosong (K)', 'columns' => ['K_U42' => 'U42', 'K_U41' => 'U41', 'K_jumlah' => 'Jumlah']],
    ];
@endphp

@include('filament.pages.statistik._establishment-note', [
    'description' => 'BKJ-BOR-AHK 4 · Jawatan U41/U42 mengikut fasiliti. K U42 = J U42 − U9 (U42); K U41 = J U41 − (U10 Fleksi + U9 Post-Reg + U9 Pre-Reg + Kontrak Interim).',
])

@include('filament.pages.statistik._grade-table', [
    'result' => $result,
    'columnGroups' => $columnGroups,
    'rowHeader' => 'Fasiliti',
    'emptyMessage' => 'Tiada jawatan U41/U42 atau isi dalam tapisan ini.',
])
