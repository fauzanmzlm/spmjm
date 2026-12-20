@php
    $result = $statistics->ahk5();
    $races = \App\Support\NursingStatistics::RACE_COLUMNS;
    $bands = array_keys(\App\Support\NursingStatistics::AGE_BANDS);
    $columnGroups = [
        ['label' => null, 'columns' => ['isian' => 'Isian']],
        ['label' => 'Perempuan · bangsa', 'columns' => collect($races)->mapWithKeys(fn ($label, $key) => ["P_{$key}" => $key])->put('P_bangsa', 'Jumlah')->all()],
        ['label' => 'Lelaki · bangsa', 'columns' => collect($races)->mapWithKeys(fn ($label, $key) => ["L_{$key}" => $key])->put('L_bangsa', 'Jumlah')->all()],
        ['label' => 'Perempuan · umur', 'columns' => collect($bands)->mapWithKeys(fn ($band) => ["P_{$band}" => $band])->put('P_umur', 'Jumlah')->all()],
        ['label' => 'Lelaki · umur', 'columns' => collect($bands)->mapWithKeys(fn ($band) => ["L_{$band}" => $band])->put('L_umur', 'Jumlah')->all()],
    ];
    $gaps = array_filter([
        $result['unclassified']['gender'] ? $result['unclassified']['gender'].' tiada jantina' : null,
        $result['unclassified']['race'] ? $result['unclassified']['race'].' tiada bangsa' : null,
        $result['unclassified']['age'] ? $result['unclassified']['age'].' tiada tarikh lahir atau umur di luar 20-60' : null,
    ]);
@endphp

<p class="mb-3 text-sm text-gray-500 dark:text-gray-400">BKJ-BOR-AHK 5 · Kedudukan anggota kejururawatan mengikut jantina, bangsa (M = Melayu, C = Cina, I = India, LL = Lain-lain) dan kumpulan umur.</p>

@include('filament.pages.statistik._data-warning', [
    'message' => $gaps ? 'Tidak dikira dalam pecahan: '.implode(', ', $gaps).'. Jumlah isian tetap mengira mereka.' : null,
])

@include('filament.pages.statistik._grade-table', ['result' => $result, 'columnGroups' => $columnGroups])
