@php
    $result = $statistics->ahk5();
    $columnGroups = \App\Support\ReturnColumns::ahk5();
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
