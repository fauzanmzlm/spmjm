@php
    $result = $establishment->ahk2();
    $sectorShort = ['pengurusan' => 'U', 'perubatan' => 'P', 'kesihatan_awam' => 'K', 'jumlah' => 'Jumlah'];
    $columnGroups = collect(['J' => 'Jawatan (J)', 'I' => 'Isi (I)', 'K' => 'Kosong (K)'])
        ->map(fn ($label, $measure) => [
            'label' => $label,
            'columns' => collect($sectorShort)->mapWithKeys(fn ($name, $sector) => ["{$measure}_{$sector}" => $name])->all(),
        ])
        ->values()
        ->all();
@endphp

@include('filament.pages.statistik._establishment-note', [
    'description' => 'BKJ-BOR-AHK 2 · Perjawatan mengikut barisan jawatan dan sektor (U = Pengurusan JKN, P = Perubatan, K = Kesihatan Awam). Baris kecil menunjukkan gred yang mengisi barisan itu.',
])

@include('filament.pages.statistik._grade-table', [
    'result' => $result,
    'columnGroups' => $columnGroups,
    'rowHeader' => 'Barisan jawatan / Gred',
    'emptyMessage' => 'Tiada barisan jawatan.',
])
