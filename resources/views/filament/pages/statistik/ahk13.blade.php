@php
    $result = $statistics->ahk13();
    $sectorShort = ['pengurusan' => 'JKN', 'perubatan' => 'Perubatan', 'kesihatan_awam' => 'Kesihatan Awam'];
    $columnGroups = collect(\App\Support\NursingStatistics::DEGREE_LEVELS)
        ->map(fn ($label, $level) => [
            'label' => $label,
            'columns' => collect($sectorShort)->mapWithKeys(fn ($name, $sector) => ["{$level}_{$sector}" => $name])->put("{$level}_jumlah", 'Jumlah')->all(),
        ])
        ->values()
        ->all();
@endphp

<p class="mb-3 text-sm text-gray-500 dark:text-gray-400">BKJ-BOR-AHK 13 · Bilangan jururawat berijazah mengikut gred dan sektor fasiliti. Jumlah turut mengira jururawat di fasiliti tanpa sektor.</p>

@include('filament.pages.statistik._grade-table', ['result' => $result, 'columnGroups' => $columnGroups])
