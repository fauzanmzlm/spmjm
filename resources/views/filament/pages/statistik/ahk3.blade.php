@php
    $result = $establishment->ahk3();
    $columnGroups = \App\Support\ReturnColumns::ahk3();
@endphp

@include('filament.pages.statistik._establishment-note', [
    'description' => 'BKJ-BOR-AHK 3 · Perjawatan mengikut fasiliti dan kategori. Klinik dijumlahkan ke dalam PKD masing-masing.',
])

@include('filament.pages.statistik._grade-table', [
    'result' => $result,
    'columnGroups' => $columnGroups,
    'rowHeader' => 'Fasiliti',
    'emptyMessage' => 'Tiada jawatan atau isi dalam tapisan ini.',
])
