@php
    $result = $statistics->ahk7();
    $columnGroups = [
        ['label' => null, 'columns' => ['isian' => 'Jumlah pengisian']],
        ['label' => 'Pengkhususan (pos basik)', 'columns' => collect($result['specializations'])->mapWithKeys(fn ($name, $id) => ["s{$id}" => $name])->all()],
    ];
@endphp

<p class="mb-3 text-sm text-gray-500 dark:text-gray-400">BKJ-BOR-AHK 7 · Bilangan jururawat yang memiliki setiap pos basik. Seorang jururawat dengan dua pos basik dikira dalam kedua-dua lajur. Guna tapisan sektor untuk blok JKN / Perubatan / Kesihatan Awam.</p>

@include('filament.pages.statistik._data-warning', [
    'message' => $result['unmatched'] ? $result['unmatched'].' rekod pos basik tidak sepadan dengan senarai Pos Basik (bidang ditaip bebas) dan tidak dikira.' : null,
])

@include('filament.pages.statistik._grade-table', ['result' => $result, 'columnGroups' => $columnGroups])
