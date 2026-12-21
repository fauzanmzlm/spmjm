@php
    $result = $statistics->ahk13();
    $columnGroups = \App\Support\ReturnColumns::ahk13();
@endphp

<p class="mb-3 text-sm text-gray-500 dark:text-gray-400">BKJ-BOR-AHK 13 · Bilangan jururawat berijazah mengikut gred dan sektor fasiliti. Jumlah turut mengira jururawat di fasiliti tanpa sektor.</p>

@include('filament.pages.statistik._grade-table', ['result' => $result, 'columnGroups' => $columnGroups])
