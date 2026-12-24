@php
    $cards = [
        [
            'label' => \App\Support\Labels::titleCase('Jumlah teori'),
            'value' => $transcript['theoryTotal'],
            'unit' => 'J',
        ],
        [
            'label' => \App\Support\Labels::titleCase('Jumlah amali'),
            'value' => $transcript['practicalTotal'],
            'unit' => 'M',
        ],
        [
            'label' => 'Nursing Sciences',
            'value' => $transcript['nursingSciencesTotal'],
            'unit' => 'J',
        ],
    ];
@endphp

<div class="mt-4 grid gap-4 sm:grid-cols-3">
    @foreach ($cards as $card)
        <div class="rounded-xl bg-white p-5 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ $card['label'] }}</div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-gray-950 dark:text-white">
                {{ $card['value'] }}
                <span class="text-base font-medium text-gray-500 dark:text-gray-400">{{ $card['unit'] }}</span>
            </div>
        </div>
    @endforeach
</div>
