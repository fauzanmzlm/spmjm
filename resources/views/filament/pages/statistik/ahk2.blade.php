@php
    $result = $establishment->ahk2();
    $columnGroups = \App\Support\ReturnColumns::ahk2();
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
