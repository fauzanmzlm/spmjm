@php
    $result = $establishment->ahk4();
    $columnGroups = \App\Support\ReturnColumns::ahk4();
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
