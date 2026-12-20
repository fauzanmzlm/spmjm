@php
    $result = $establishment->ahk3();
    $categories = [...\App\Models\EstablishmentLine::CATEGORIES, 'jumlah' => 'Jumlah'];
    $columnGroups = collect($categories)
        ->map(fn ($label, $category) => [
            'label' => $label,
            'columns' => ["{$category}_J" => 'J', "{$category}_I" => 'I', "{$category}_K" => 'K'],
        ])
        ->values()
        ->all();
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
